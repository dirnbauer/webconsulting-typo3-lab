async function copy(root, value) {
    const status = root.querySelector('[role="status"]');
    status.textContent = '';
    try {
        await navigator.clipboard.writeText(value);
        status.textContent = root.dataset.copied;
        return true;
    } catch {
        status.textContent = root.dataset.copyFailed;
        return false;
    }
}

function shellQuote(value) {
    return "'" + value.replaceAll("'", "'\\''") + "'";
}

// Send the header on stdin so the token stays out of curl's arguments.
// Run the export in a subshell. Only promote fully downloaded pages to their final names.
function downloadCommand(api, datasets, format, pageSize) {
    return `(
  : "\${OPEN_DATA_TOKEN:?Set OPEN_DATA_TOKEN}"
  dir=$(mktemp -d ./open-data.XXXXXXXX) || exit 1
  printf '%s\\n' "$dir"
  trap 'rm -f "$dir/.headers" "$dir/.part"' 0
  base=${shellQuote(api)}
  for dataset in ${datasets.join(' ')}; do
    offset=0
    while :; do
      printf 'Authorization: Bearer %s\\n' "$OPEN_DATA_TOKEN" |
        curl -q --retry 5 -fsS -H @- -D "$dir/.headers" -o "$dir/.part" \\
          "$base$dataset.${format}?limit=${pageSize}&offset=$offset" || exit 1
      total=$(awk '
        /^HTTP\\// { n = "" }
        tolower($1) == "x-total-count:" { n = $2 }
        END {
          sub(/\\r$/, "", n)
          if (n ~ /^[0-9]+$/) print n
          else exit 1
        }
      ' "$dir/.headers") || { echo "Invalid X-Total-Count" >&2; exit 1; }
      page=$(printf '%04d' "$((offset / ${pageSize} + 1))")
      mv "$dir/.part" "$dir/$dataset-$page.${format}" || exit 1
      printf '%s\\n' "$dir/$dataset-$page.${format}"
      offset=$((offset + ${pageSize}))
      [ "$offset" -lt "$total" ] || break
    done
  done
)`;
}

function catalogue(root) {
    const form = root.querySelector('form');
    const command = root.querySelector('[data-command]');
    const copyUrl = form.querySelector('[data-od-action="url"]');
    const download = form.querySelector('[data-od-action="download"]');
    const run = form.querySelector('[data-run]');
    const summary = form.querySelector('[data-summary]');
    const files = form.querySelector('[data-files]');
    const names = Array.from(form.querySelectorAll('input[name="dataset"]'), input => input.value);
    const api = new URL(root.dataset.api, location.origin).href;
    const pageSize = Number(root.dataset.pageSize);
    let url;
    let filename;

    function update() {
        const { dataset, format, scope } = form.elements;
        const all = scope.value === 'all';
        const bulk = all || form.elements.mode.value === 'script';
        form.querySelector('[data-examples]').hidden = all;
        form.querySelector('[data-single]').hidden = all;
        form.querySelector('[data-archive]').hidden = !all;
        if (form.querySelector('[data-direct]')) {
            form.querySelector('[data-od-action="file"]').hidden = all;
            form.querySelector('[data-od-action="zip"]').hidden = !all;
        }
        const datasets = all ? names : [dataset.value];
        url = api + dataset.value + '.' + format.value + '?limit=10';
        command.textContent = bulk
            ? downloadCommand(api, datasets, format.value, pageSize)
            : `printf 'Authorization: Bearer %s\\n' "$OPEN_DATA_TOKEN" |
  curl -q -fsS -H @- ${shellQuote(url)}`;
        command.parentElement.scrollTop = 0;
        command.parentElement.tabIndex = bulk ? 0 : -1;
        copyUrl.hidden = bulk;
        download.hidden = run.hidden = !bulk;
        form.querySelector('[data-sample-hint]').hidden = bulk;
        form.querySelector('[data-bulk-hint]').hidden = !bulk;
        form.querySelector('[data-inspect]').hidden = !all;
        files.hidden = !bulk;
        if (bulk) {
            filename = `open-data-${all ? 'all' : dataset.value}-${format.value}.sh`;
            run.querySelector('code').textContent = 'sh ' + filename;
            const first = `${datasets[0]}-0001.${format.value}`;
            const next = datasets.length > 1 ? `${datasets[1]}-0001` : `${datasets[0]}-0002`;
            files.querySelector('code').textContent = `${first}, ${next}.${format.value}`;
        }
        const scopeLabel = form.querySelector('input[name="scope"]:checked').labels[0].querySelector('span').textContent;
        const label = form.querySelector('input[name="dataset"]:checked').labels[0].querySelector('strong').textContent;
        summary.textContent = [all ? '' : label, scopeLabel, format.value.toUpperCase()].filter(Boolean).join(' · ');
        form.querySelectorAll('[data-fields]').forEach(fields => {
            fields.hidden = fields.dataset.fields !== dataset.value;
        });
        root.querySelector('[role="status"]').textContent = '';
    }

    form.addEventListener('change', update);
    form.addEventListener('submit', event => event.preventDefault());
    copyUrl.addEventListener('click', () => copy(root, url));
    form.querySelector('[data-od-action="request"]').addEventListener('click', () => copy(root, command.textContent));
    download.addEventListener('click', () => {
        const script = new Blob(['#!/bin/sh\n', command.textContent, '\n'], {type: 'application/x-sh'});
        save(script, filename);
    });
    form.querySelector('[data-scopes]').hidden = false;
    update();
    directDownloads(root, api);
    summary.hidden = false;
    root.querySelector('[data-copy-controls]').hidden = false;
}

// The session can select its own active token. A bearer secret never enters the catalogue.
function directDownloads(root, api) {
    const direct = root.querySelector('[data-direct]');
    if (!direct) return;
    const form = root.querySelector('form');
    const select = direct.querySelector('select');
    const setup = root.querySelector('[data-create]');
    const status = root.querySelector('[role="status"]');
    const buttons = direct.querySelectorAll('button');
    let csrf;
    let pending;
    let expiry;

    function clear() {
        clearTimeout(expiry);
        pending?.abort();
        pending = csrf = undefined;
        select.replaceChildren();
        direct.hidden = true;
        if (setup) setup.hidden = true;
        status.textContent = '';
    }

    async function load() {
        clear();
        const controller = new AbortController();
        pending = controller;
        try {
            const response = await fetch(api + 'tokens', {
                signal: controller.signal, mode: 'same-origin', cache: 'no-store', redirect: 'error',
            });
            if (!response.ok) {
                status.textContent = response.status === 429 ? root.dataset.rateLimit : root.dataset.error;
                return;
            }
            const result = await response.json();
            if (controller.signal.aborted) return;
            csrf = result.requestToken;
            for (const token of result.tokens) {
                select.add(new Option(token.label + ' · …' + token.token_id.slice(-6), token.token_id));
            }
            direct.hidden = select.length === 0;
            if (setup) setup.hidden = !direct.hidden;
            if (select.length) {
                const remaining = Math.min(...result.tokens.map(token => token.expires_at)) * 1000 - Date.now();
                expiry = setTimeout(load, Math.max(10000, Math.min(remaining + 1000, 3600000)));
            }
        } catch {
            if (!controller.signal.aborted) status.textContent = root.dataset.error;
        } finally {
            if (pending === controller) pending = undefined;
        }
    }

    async function download() {
        if (pending || !select.value || !csrf) return;
        const {dataset, format, scope} = form.elements;
        const all = scope.value === 'all';
        const filename = all ? 'open-data-' + format.value + '.zip' : dataset.value + '.' + format.value;
        const path = all ? 'all.' + format.value + '.zip' : filename;
        const controller = new AbortController();
        pending = controller;
        status.textContent = root.dataset.wait;
        for (const button of buttons) button.disabled = true;
        try {
            const response = await fetch(api + 'download/' + path, {
                signal: controller.signal, mode: 'same-origin', cache: 'no-store', redirect: 'error',
                method: 'POST', headers: {'X-TYPO3-RequestToken': csrf},
                body: new URLSearchParams({id: select.value}),
            });
            if (response.status === 401 || response.status === 403) {
                await load();
                return;
            }
            if (!response.ok || !response.headers.get('Content-Disposition')?.startsWith('attachment;')) {
                status.textContent = response.status === 429 ? root.dataset.rateLimit : root.dataset.failed;
                return;
            }
            const file = await response.blob();
            if (controller.signal.aborted) return;
            save(file, filename);
            status.textContent = root.dataset.done;
        } catch {
            if (!controller.signal.aborted) status.textContent = root.dataset.failed;
        } finally {
            if (pending === controller) pending = undefined;
            for (const button of buttons) button.disabled = false;
        }
    }

    for (const button of buttons) button.addEventListener('click', download);
    window.addEventListener('pagehide', clear);
    window.addEventListener('pageshow', event => { if (event.persisted) load(); });
    load();
}

function save(blob, filename) {
    const link = document.createElement('a');
    link.download = filename;
    link.href = URL.createObjectURL(blob);
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 30000);
}

function tokens(root) {
    const form = root.querySelector('form');
    const list = root.querySelector('[data-list]');
    const active = root.querySelector('[data-active]');
    const loading = root.querySelector('[data-loading]');
    const status = root.querySelector('[role="status"]');
    const notice = root.querySelector('[data-issued]');
    const copySecret = root.querySelector('[data-od-action="secret"]');
    const formatter = new Intl.DateTimeFormat(document.documentElement.lang || 'en', {
        dateStyle: 'medium', timeStyle: 'short',
    });
    let csrf;
    let issued;
    let activeRequest;
    let expiry;
    const next = root.querySelector('[data-next]');
    const firstField = form.querySelector('input[type="text"], button[type="submit"]');

    function clearIssued() {
        issued = undefined;
        notice.hidden = true;
        copySecret.disabled = true;
    }

    function displayDate(time, value) {
        const date = new Date(Number(value) * 1000);
        time.dateTime = date.toISOString();
        time.textContent = formatter.format(date);
    }

    function render(records) {
        clearTimeout(expiry);
        if (records.length) {
            const remaining = Math.min(...records.map(record => record.expires_at)) * 1000 - Date.now();
            expiry = setTimeout(() => send(), Math.max(10000, Math.min(remaining + 1000, 3600000)));
        }
        if (issued && !records.some(record => record.token_id === issued.id)) clearIssued();
        if (next) next.hidden = records.length === 0;
        active.textContent = String(records.length);
        list.replaceChildren();
        for (const record of records) {
            const row = root.querySelector('template').content.cloneNode(true);
            row.querySelector('[data-label]').textContent = record.label;
            row.querySelector('[data-id]').textContent = record.token_id;
            displayDate(row.querySelector('[data-expires]'), record.expires_at);
            const lastUsed = row.querySelector('[data-last-used]');
            if (Number(record.last_used_at)) {
                displayDate(lastUsed, record.last_used_at);
                lastUsed.hidden = false;
                row.querySelector('[data-unused]').hidden = true;
            }
            row.querySelector('[data-od-action="identifier"]').addEventListener('click', () => copy(root, record.token_id));
            row.querySelector('[data-od-action="delete"]').addEventListener('click', () => {
                if (!activeRequest && window.confirm(root.dataset.confirm + ' “' + record.label + '”')) {
                    send({action: 'delete', id: record.token_id});
                }
            });
            list.append(row);
        }
        root.querySelector('[data-empty]').hidden = records.length !== 0;
        root.querySelector('[data-maxed]').hidden = records.length < Number(root.dataset.max) || root.dataset.max === '1';
        form.hidden = Boolean(issued) || records.length >= Number(root.dataset.max);
    }

    async function send(fields) {
        if (activeRequest) return;
        const controller = new AbortController();
        activeRequest = controller;
        root.setAttribute('aria-busy', 'true');
        loading.hidden = Boolean(fields);
        status.textContent = '';
        try {
            const response = await fetch(root.dataset.endpoint, {
                signal: controller.signal,
                cache: 'no-store',
                mode: 'same-origin',
                redirect: 'error',
                method: fields ? 'POST' : 'GET',
                headers: fields ? {'X-TYPO3-RequestToken': csrf} : {},
                body: fields ? new URLSearchParams(fields) : undefined,
            });
            if (!response.ok) {
                status.textContent = response.status === 429 ? root.dataset.rateLimit : root.dataset.error;
                return;
            }
            const result = await response.json();
            if (controller.signal.aborted) return;
            if (result.requestToken) csrf = result.requestToken;
            if (fields?.action === 'delete') {
                if (fields.id === issued?.id) clearIssued();
                status.textContent = root.dataset.deleted;
            }
            if (result.secret) {
                // Keep the secret only in this closure. It never becomes a DOM attribute, form value or URL.
                issued = {id: result.id, secret: result.secret};
                form.reset();
                notice.hidden = false;
                copySecret.disabled = false;
                notice.querySelector('h3').focus();
            }
            render(result.tokens);
            if (fields?.action === 'delete') {
                (form.hidden ? root.querySelector('[data-od-action="identifier"]') : firstField)?.focus();
            }
        } catch {
            if (!controller.signal.aborted) status.textContent = root.dataset.error;
        } finally {
            if (activeRequest === controller) {
                loading.hidden = true;
                activeRequest = undefined;
                root.removeAttribute('aria-busy');
            }
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (issued || activeRequest) return;
        send({action: 'create', label: form.elements.label.value, days: form.elements.days.value});
    });

    function dismiss() {
        clearIssued();
        form.hidden = list.childElementCount >= Number(root.dataset.max);
        (form.hidden ? root.querySelector('[data-od-action="identifier"]') : firstField)?.focus();
    }
    copySecret.addEventListener('click', async () => {
        if (!issued || copySecret.disabled) return;
        copySecret.disabled = true;
        if (await copy(root, issued.secret)) {
            dismiss();
        } else {
            copySecret.disabled = false;
        }
    });
    root.querySelector('[data-od-action="dismiss"]').addEventListener('click', dismiss);
    // A previous member's profile may survive a logout in the browser's back/forward cache.
    window.addEventListener('pagehide', () => {
        clearTimeout(expiry);
        if (next) next.hidden = true;
        activeRequest?.abort();
        activeRequest = csrf = undefined;
        root.removeAttribute('aria-busy');
        clearIssued();
        form.reset();
        form.hidden = true;
        list.replaceChildren();
        active.textContent = '–';
        loading.hidden = true;
        status.textContent = '';
        root.querySelector('[data-empty]').hidden = true;
        root.querySelector('[data-maxed]').hidden = true;
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) send();
    });
    send();
}

document.querySelectorAll('[data-od-catalog]').forEach(catalogue);
document.querySelectorAll('[data-od-tokens]').forEach(tokens);
