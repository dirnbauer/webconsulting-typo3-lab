"""Synchronise only the TYPO3 Lab after its production rollout has passed."""
import base64
import http.client
import json
import os
import re
import subprocess
import sys
import time

PROJECT = 'extensions/webconsulting-typo3-lab'
GITLAB = 'gitlab.webconsulting.at'
LIVE = 'typo3-lab.webconsulting.at'
STAGING = 'staging.' + LIVE
TITLE = 'Sync Lab staging from live '
SHA = r'[0-9a-f]{40}'


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def git(*args):
    return subprocess.check_output(['git', *args], text=True).strip()


def request(host, path, auth=None, body=None, method='GET'):
    # No redirect following. Never print tokens, response bodies or deployment logs.
    headers = {'Accept': 'application/json', 'DNT': '1'}
    if method == 'HEAD':
        headers['Accept'] = ('application/vnd.docker.distribution.manifest.v2+json, '
                             'application/vnd.oci.image.manifest.v1+json')
    if auth:
        headers['Authorization'] = auth
    if body is not None:
        headers['Content-Type'] = 'application/json'
        body = json.dumps(body)
        method = 'POST'
    conn = http.client.HTTPSConnection(host, timeout=30)
    try:
        conn.request(method, path, body=body, headers=headers)
        response = conn.getresponse()
        return response.status, response.headers, response.read()
    finally:
        conn.close()


def payload(result):
    status, _, data = result
    require(200 <= status < 300, f'API returned HTTP {status}')
    return json.loads(data)


def still_live(sha):
    status, headers, _ = request(LIVE, '/')
    release = headers.get('X-Lab-Release', '')
    require(status == 200 and re.fullmatch(r'[1-9][0-9]*-' + SHA, release),
            'Cannot confirm the active Lab release')
    return release.endswith('-' + sha)


def check_staging(tree):
    compose = git('show', tree + ':docker-compose.coolify.staging.yml')
    apache = git('show', tree + ':docker/coolify/apache-vhost.conf')
    for setting in ('Production/Staging', STAGING, 'TYPO3_MAIL_TRANSPORT: mbox',
                    'typo3_staging_database_maria118:/var/lib/mysql',
                    'typo3_staging_fileadmin:/var/www/html/public/fileadmin',
                    '"LAB_STAGING"'):
        require(setting in compose, 'Missing staging setting: ' + setting)
    for setting in ('<IfDefine LAB_STAGING>', 'Require valid-user', 'noindex'):
        require(setting in apache, 'Missing staging protection: ' + setting)


def merge(develop, live):
    # No checkout, reset, forced update or automatic conflict resolution.
    base = git('merge-base', develop, live)
    if base == live:
        print('Already integrated', live)
        return None
    result = subprocess.run(['git', 'merge-tree', '--write-tree', develop, live],
                            text=True, stdout=subprocess.PIPE)
    if result.returncode:
        print(result.stdout)
        raise RuntimeError('Merge failed. Resolve on develop before retrying.')
    tree = result.stdout.strip()
    check_staging(tree)
    return git('-c', 'user.name=Lab staging sync', '-c', 'user.email=lab-staging@noreply.' + GITLAB,
               'commit-tree', tree, '-p', develop, '-p', live, '-m', TITLE + live)


def sync(sha):
    git('fetch', '--depth=256', 'origin', 'refs/heads/develop')
    commit = merge(git('rev-parse', 'FETCH_HEAD'), sha)
    if commit and still_live(sha):
        require(os.environ.get('LAB_SYNC_TOKEN'), 'Missing project bot credential')
        helper = '!f() { if test "$1" = get; then echo "password=$LAB_SYNC_TOKEN"; fi; }; f'
        git('-c', 'credential.helper=', '-c', 'credential.helper=' + helper,
            'push', f'https://lab-sync@{GITLAB}/{PROJECT}.git', commit + ':refs/heads/develop')
        print('Pushed staging merge', commit)
    elif commit:
        print('Superseded by another live release')


def verify_image(sha):
    repo = PROJECT + '/web'
    basic = base64.b64encode(('gitlab-ci-token:' + os.environ['CI_JOB_TOKEN']).encode()).decode()
    token = payload(request(GITLAB, '/jwt/auth?service=container_registry&scope=repository:'
                            + repo + ':pull', 'Basic ' + basic))['token']

    def digest(tag):
        code, headers, _ = request(GITLAB + ':5050', f'/v2/{repo}/manifests/{tag}',
                                   'Bearer ' + token, method='HEAD')
        value = headers.get('Docker-Content-Digest', '')
        require(code == 200 and re.fullmatch(r'sha256:[a-f0-9]{64}', value),
                f'Cannot verify registry digest for {tag} (HTTP {code})')
        return value

    require(digest(sha) == digest('develop'), 'The staging image has changed')


def api(path, body=None):
    token = base64.b64decode(os.environ['LAB_STAGING_TOKEN_B64']).decode()
    return payload(request('coolify.webconsulting.at', '/api/v1/' + path, 'Bearer ' + token, body))


def protected():
    code, headers, _ = request(STAGING, '/')
    return (code == 401 and 'TYPO3 Lab Staging' in headers.get('WWW-Authenticate', '')
            and 'noindex' in headers.get('X-Robots-Tag', ''))


def deploy(sha):
    live = git('rev-parse', sha + '^2')
    require(git('show', '-s', '--format=%s', sha) == TITLE + live, 'Unexpected merge')
    check_staging(sha)
    uuid = os.environ['LAB_STAGING_UUID']
    app_path = 'applications/' + uuid
    app = api(app_path)
    expected = dict(name='typo3-lab-staging', git_branch='develop', build_pack='dockercompose',
                    git_repository=f'git@{GITLAB}:{PROJECT}.git', git_commit_sha='HEAD',
                    docker_compose_location='/docker-compose.coolify.staging.yml')
    require(all(app.get(k) == v for k, v in expected.items()), 'Unexpected Coolify target')
    if not still_live(live) or git('ls-remote', 'origin', 'refs/heads/develop').split()[0] != sha:
        print('Superseded staging release. Skipping.')
        return
    verify_image(sha)
    deployment = api('deploy', {'uuid': uuid})['deployments'][0]['deployment_uuid']
    require(deployment, 'Coolify declined the deployment')
    print('Waiting for Coolify deployment', deployment)
    for _ in range(90):
        time.sleep(10)
        state = api('deployments/' + deployment)
        if state['status'] == 'finished':
            require(state['commit'] == sha, 'Coolify deployed a different revision')
            if api(app_path)['status'] == 'running:healthy' and protected():
                print('Healthy, password protected and excluded from indexing:', sha)
                return
        else:
            require(state['status'] in ('queued', 'in_progress'), 'Deployment ' + state['status'])
    raise RuntimeError('Staging did not become healthy and protected within 15 minutes')


if __name__ == '__main__':
    env = os.environ
    action, branch = {'sync': (sync, 'main'), 'deploy': (deploy, 'develop')}[sys.argv[1]]
    require(env['CI_PROJECT_PATH'] == PROJECT and env['CI_SERVER_HOST'] == GITLAB
            and env['CI_COMMIT_REF_PROTECTED'] == 'true' and env['CI_PIPELINE_SOURCE'] == 'push'
            and env['CI_COMMIT_BRANCH'] == branch and re.fullmatch(SHA, env['CI_COMMIT_SHA']),
            'Only protected Lab push pipelines may run this job')
    action(env['CI_COMMIT_SHA'])
