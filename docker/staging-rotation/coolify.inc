use App\Helpers\SshMultiplexingHelper;
use App\Models\Application;
use App\Models\ApplicationDeploymentQueue;
use App\Models\PersonalAccessToken;
use App\Models\Server;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function guardLab($condition, $reason) {
    if (!$condition) {
        throw new RuntimeException($reason);
    }
}

$step = 'checking staging identity and permissions';
try {
    $mode = getenv('LAB_MODE');
    $uuid = getenv('LAB_UUID');
    $name = 'TYPO3 Lab staging CI';
    $lab = Application::where('uuid', $uuid)->sole();
    guardLab($lab->name === 'typo3-lab-staging' && $lab->git_branch === 'develop'
        && $lab->git_repository === 'git@gitlab.webconsulting.at:extensions/webconsulting-typo3-lab.git'
        && $lab->docker_compose_location === '/docker-compose.coolify.staging.yml', 'target');
    $levels = ['read', 'deploy'];
    $scope = [['scope'=>'resource', 'uuid'=>$uuid, 'levels'=>$levels]];
    $tokens = PersonalAccessToken::where('name', $name)->orderBy('id')->get();
    guardLab(in_array($tokens->count(), [1, 2], true), 'token count');
    $old = $tokens->first();
    foreach ($tokens as $token) {
        guardLab($token->abilities === $levels && $token->scopes == $scope
            && $token->tokenable_id === $old->tokenable_id && $token->tokenable_type === $old->tokenable_type
            && (int)$token->team_id === $lab->team()->id && !$token->isPaused() && $token->expires_at, 'scope');
    }
    $latest = $tokens->last();
    echo 'Coolify staging token expires '.$latest->expires_at->toDateString().PHP_EOL;
    $deployment = ApplicationDeploymentQueue::where('application_id', $lab->id)->latest('id')->firstOrFail();
    $server = Server::where('ip', getenv('LAB_GITLAB_HOST'))->sole();
    $container = getenv('LAB_GITLAB_CONTAINER');
    guardLab($server->name === 'coolify-03' && preg_match('/^gitlab-[a-z0-9]+$/D', $container)
        && filled($server->settings->ssh_host_key), 'GitLab host');
    $command = SshMultiplexingHelper::generateSshStdinCommand($server,
        "docker exec -i $container gitlab-rails runner -", true, 240);
    // Require the saved host key even when the general Coolify setting is warn.
    guardLab(str_contains($command, 'HostKeyAlias=') && str_contains($command, 'StrictHostKeyChecking='), 'SSH pin');
    $command = str_replace('StrictHostKeyChecking=no', 'StrictHostKeyChecking=yes', $command);

    if ($latest->expires_at->lte(now()->addDays(30))) {
        echo "WARNING: staging credential expires within 30 days.\n";
    }
    $secret = null;
    if ($tokens->count() === 1 && $mode !== 'check' &&
        ($mode === 'rotate' || $old->created_at->lte(now()->subDays(90)) || $old->expires_at->lte(now()->addDays(30)))) {
        $step = 'issuing staging-only Coolify credential';
        guardLab($lab->status === 'running:healthy' && $deployment->status === 'finished', 'health');
        $issued = DB::transaction(function () use ($old, $levels, $scope, $name) {
            $pair = $old->tokenable->createToken($name, $levels, now()->addDays(360), (int)$old->team_id);
            $pair->accessToken->forceFill(['scopes'=>$scope])->save();
            return $pair;
        });
        $latest = $issued->accessToken;
        $step = 'testing new Coolify credential';
        $response = Http::withoutRedirecting()->timeout(20)->acceptJson()->withToken($issued->plainTextToken)
            ->get("https://coolify.webconsulting.at/api/v1/applications/$uuid");
        guardLab($response->ok() && $response->json('uuid') === $uuid
            && $response->json('name') === $lab->name, 'authentication');
        $secret = base64_encode($issued->plainTextToken);
    }
    $step = 'running GitLab rotation checks';
    $input = [
        'mode'=>$mode, 'maintainer'=>(int)getenv('LAB_MAINTAINER'), 'uuid'=>$uuid,
        'old'=>$old->id, 'latest'=>$latest->id, 'secret'=>$secret,
        'healthy'=>$lab->status === 'running:healthy' && $deployment->is_api && $deployment->status === 'finished',
        'deployment'=>$deployment->deployment_uuid, 'sha'=>$deployment->commit, 'started'=>$deployment->created_at->timestamp,
        'used'=>$latest->last_used_at?->timestamp ?? 0,
    ];
    // Only the encrypted connection's stdin carries the candidate. Never log the input or raw errors.
    $source = "lab_input = JSON.parse(Base64.strict_decode64('".base64_encode(json_encode($input, JSON_THROW_ON_ERROR))."'))\n".$ruby;
    $result = runSshProcess($command, 260, $source);
    foreach (explode("\n", $result->output()) as $line) {
        if (preg_match('/^LAB: [a-z0-9 ._-]{1,120}$/Di', $line)) {
            echo $line.PHP_EOL;
        }
    }
    guardLab($result->successful() && preg_match('/^RESULT (checked|switched|waiting|verified|unused)$/m', $result->output(), $match), 'remote');
    echo 'Lab staging rotation status: '.$match[1].PHP_EOL;
    if ($mode !== 'check' && $old->id !== $latest->id) {
        if ($match[1] === 'verified') {
            $step = 'retiring previous Coolify credential';
            $old->delete();
            echo "Previous Coolify token retired. Rotation complete.\n";
        } elseif ($match[1] === 'unused') {
            $latest->delete();
            $step = 'recovering an uninstalled candidate. Retry required';
            throw new RuntimeException('retry');
        }
    }
} catch (Throwable $e) {
    echo 'Lab rotation failed while '.$step.' ('.get_class($e)."). Check both credentials before retrying.\n";
    exit(1);
}
