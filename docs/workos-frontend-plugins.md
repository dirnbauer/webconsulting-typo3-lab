# WorkOS frontend plugins

The Desiderio lab exposes all three frontend plugins from
`webconsulting/workos-auth` and keeps the upstream authentication behavior
intact. Login and registration are two states of the same Login plugin; Account
and Team are separate plugins.

## Page tree

| Page | URL / role | Plugin CType |
|---|---|---|
| WorkOS Auth | `/extensions/workos/` | parent feature page |
| WorkOS frontend plugins | `/extensions/workos/frontend-plugins/` | overview |
| Login and registration | `/extensions/workos/frontend-plugins/login/` | `workosauth_login` |
| Account center | `/extensions/workos/frontend-plugins/account-center/` | `workosauth_account` |
| Team administration | `/extensions/workos/frontend-plugins/team-administration/` | `workosauth_team` |
| WorkOS frontend users | sysfolder below the root page | frontend users and their default group |

Recreate or refresh these records idempotently through TYPO3 DataHandler:

```bash
ddev typo3 sitepackage:seed-workos-frontend
```

The command updates existing matching records, creates missing records, orders
the page/content trees, and prints the resulting UIDs plus the two environment
variables needed for frontend-user provisioning. UIDs depend on the imported
database state; the command does not use raw SQL for writes.

## Extension configuration

The committed defaults in `config/system/settings.php.example` use:

| Setting | Value / source |
|---|---|
| `apiKey` | `TYPO3_WORKOS_API_KEY` environment variable |
| `clientId` | `TYPO3_WORKOS_CLIENT_ID` environment variable |
| `cookiePassword` | `TYPO3_WORKOS_COOKIE_PASSWORD` environment variable |
| `frontendStoragePid` | `TYPO3_WORKOS_FRONTEND_STORAGE_PID` environment variable (printed by the seeder) |
| `frontendDefaultGroupUids` | `TYPO3_WORKOS_FRONTEND_DEFAULT_GROUP_UIDS` environment variable (printed by the seeder) |
| `frontendSuccessRedirect` | `/extensions/workos/frontend-plugins/account-center` |
| `frontendCallbackPath` | `/workos-auth/frontend/callback` |
| `frontendLoginPath` | `/workos-auth/frontend/login` |
| `frontendLogoutPath` | `/workos-auth/frontend/logout` |

The three secrets live in Coolify. `config/system/secrets-from-environment.php`
reads them from the environment on production and in DDEV, and the local lab
gets them from production:

```bash
Build/Scripts/pull-secrets-from-production.sh   # writes .ddev/config.secrets.local.yaml (0600, git-ignored)
ddev restart
Build/Scripts/pull-secrets-from-production.sh --check
```

See [Coolify deployment](coolify-deployment.md#secrets-where-they-live) for the
inventory and how to rotate them. The two seeder values are not secret; put them
in the ignored `.ddev/config.local.yaml`:

```yaml
web_environment:
  - TYPO3_WORKOS_FRONTEND_STORAGE_PID=replace_with_the_seeded_storage_uid
  - TYPO3_WORKOS_FRONTEND_DEFAULT_GROUP_UIDS=replace_with_the_seeded_group_uid
```

Run the seeder first, copy its two numeric values into the local environment,
and restart DDEV after changing environment variables. Never commit these
values.

## Backend email login

The lab sets `EXTENSIONS.workos_auth.backendRequireMfa = false` in production
so a successful WorkOS email-code login opens the backend without an additional
TYPO3 authenticator enrollment or challenge. The global `BE.requireMfa` is `0`
for now, so classic password logins do not require MFA either; `3` requires it
for administrators again. WorkOS keeps its own authentication policy, and
existing authenticators are preserved.

The WorkOS login tab presents an email field and send-code button first.
Password login expands separately and has its own email field. Start a fresh
WorkOS login after deploying this change; an old MFA setup URL belongs to the
previous session and does not restart authentication.

## Redirect URIs

WorkOS rejects any authorization request whose `redirect_uri` is not
registered, so all four callbacks below must exist in the dashboard. The
extension builds each one as request origin + site base path + the configured
callback path, and the backend callback additionally carries the `/typo3`
entry point. Only the `desiderio` site loads the WorkOS Site Set, and its base
is the site root, so no site-path segment appears.

```text
https://webconsulting-typo3-lab.ddev.site/workos-auth/frontend/callback
https://webconsulting-typo3-lab.ddev.site/typo3/workos-auth/backend/callback
https://typo3-lab.webconsulting.at/workos-auth/frontend/callback
https://typo3-lab.webconsulting.at/typo3/workos-auth/backend/callback
```

Register them under *Applications* -> the application whose client ID matches
`clientId` -> *Redirects*. The list belongs to the application, not to the
environment, so a wrong application there produces "This is not a valid
redirect URI" even when every URL is spelled correctly. Mark
`https://typo3-lab.webconsulting.at/workos-auth/frontend/callback` as the
default redirect URI; WorkOS-sent invitation and verification emails carry no
`redirect_uri` of their own and land on the default.

`WorkOS` -> `Setup Assistant` (`/typo3/module/workos/setup`) prints the live
list with a copy button, but only for the environment it runs in: the
production pair comes from the `baseVariants` in
`config/sites/desiderio/config.yaml` and resolves only in Production context.

Sign-out needs no entry. The frontend logout destroys the TYPO3 session
locally and never calls the WorkOS logout endpoint.

Verify what TYPO3 actually sends without signing in anywhere:

```bash
curl -sSk -D - -o /dev/null \
  https://webconsulting-typo3-lab.ddev.site/workos-auth/frontend/login \
  | grep -i '^location'
```

The `Location` header is the WorkOS authorization URL; its `redirect_uri`
parameter must match a registered entry character for character. See the
WorkOS [application configuration](https://workos.com/docs/authkit/applications),
[redirect URIs](https://workos.com/docs/sso/redirect-uris) and
[authorization URL reference](https://workos.com/docs/reference/authkit/authentication/get-authorization-url).

## Rendering architecture

`webconsulting/workos-auth` remains responsible for controllers, request
tokens, WorkOS API calls, provisioning, authorization, and routing. The lab
adds presentation in `webconsulting/site-package-workos`:

| Path | Responsibility |
|---|---|
| `Configuration/Sets/Workos/config.yaml` | Hidden lab Site Set and dependencies |
| `Configuration/Sets/Workos/setup.typoscript` | WorkOS template paths, direct CType-to-Extbase bridge, CSS include |
| `Resources/Private/ClassicContent/Templates/WorkosAuthPlugin.fluid.html` | Desiderio content-element wrapper |
| `Resources/Private/Extensions/WorkosAuth/Templates/` | Lab-owned Login, Account, and Team templates |
| `Resources/Private/Extensions/WorkosAuth/Partials/` | Social sign-in partial |
| `Resources/Public/Css/workos-shadcn.css` | Semantic component styling |

No vendor template is edited. The Site Set is enabled only on
`config/sites/desiderio/config.yaml`.

## shadcn style contract

The Desiderio site currently selects:

```yaml
desiderio.shadcn.style: radix-rhea
desiderio.shadcn.iconLibrary: lucide
desiderio.shadcn.preset: lagoon
```

The WorkOS stylesheet consumes semantic variables such as `--background`,
`--foreground`, `--card`, `--border`, `--primary`, `--muted`, and `--ring`.
It does not duplicate palette values, so WorkOS surfaces follow Desiderio's
light/dark and preset tokens. The implementation follows the CSS-variable model
used by shadcn's current CLI and preset workflow; see the official
[shadcn CLI documentation](https://ui.shadcn.com/docs/cli) and
[preset commands](https://ui.shadcn.com/docs/changelog/2026-04-preset-commands).

Inspect the currently installed Desiderio shadcn configuration with:

```bash
npx shadcn@latest info --json -c vendor/webconsulting/desiderio
```

## Expected states

- Login shows email/password, passwordless email code, supported social
  providers, and a sign-up link. Sign-up and verification remain within the
  same plugin.
- Account shows a clear sign-in requirement when logged out. Once linked, it
  provides profile, password, MFA, sessions, and organization membership tools.
- Team shows a clear sign-in requirement when logged out. Authorized members
  can manage invitations and open signed Admin Portal sessions.
- The layout supports keyboard focus, reduced motion, narrow viewports, and the
  active Desiderio token theme.

## Verification

```bash
ddev typo3 sitepackage:seed-workos-frontend
ddev typo3 cache:flush

for url in \
  /extensions/workos/frontend-plugins/ \
  /extensions/workos/frontend-plugins/login/ \
  /extensions/workos/frontend-plugins/account-center/ \
  /extensions/workos/frontend-plugins/team-administration/; do
  ddev exec curl -k -s -o /dev/null -w "$url %{http_code}\\n" \
    "https://webconsulting-typo3-lab.ddev.site$url"
done
```

Useful logged-out smoke expectations:

- Overview returns three subpage links.
- Login contains the `WorkOS Login` region and no horizontal overflow at 390px.
- Account says `Please sign in to manage your WorkOS account.`
- Team says `Please sign in to access the team workspace.`
- Browser console and page error collections are empty.
