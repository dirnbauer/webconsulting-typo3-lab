# WP4b — A backend admin only for the end-to-end run (2026-12-05)

Decision of the owner (2026-12-05): the temporary admin `webcon-forms-e2e` (be_users 78) is deleted; the
end-to-end journey gets a command that creates such a user with a random password for one run and removes it
again. Everything below is in `packages/webcon_forms` (its own repository), uncommitted.

## 1. The command

`webcon-forms:e2e-user <create|remove>` (`Classes/Command/EndToEndUserCommand.php`, logic in
`Classes/Testing/EndToEndUser.php`, errors as `Classes/Exception/EndToEndUserException.php`).

| Option | Meaning |
|---|---|
| `create --password-file=<path>` | creates the admin; the password goes into `<path>` only. The folder must exist. |
| `remove` | removes the user and what its login left. |
| `--username=<name>` | default `webcon-forms-e2e`; 3–50 characters `a-z 0-9 . _ -`. |
| `--adopt-uid=<uid>` | `remove` only: also remove this *unmarked* user, if it has the given name (used once for be_users 78). |

- **Production:** refused in `Production` and every sub-context (`Production/Staging`, …), for both actions,
  no override. Checked with `ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 webcon-forms:e2e-user remove`
  → exit 1, "The application context is "Production": end-to-end users are never created or removed in
  Production."
- **Marker:** the users it creates have a description that starts with
  `Form Studio end-to-end test admin, created by webcon-forms:e2e-user` followed by the creation time (ISO 8601)
  and "for one test run of Tests/Acceptance/backend.e2e.mjs; "webcon-forms:e2e-user remove" deletes it."
  Both actions refuse a user of that name without the marker ("… was not created by webcon-forms:e2e-user;
  nothing removed.", exit 1) — deleted and disabled rows included.
- **Idempotent:** `create` on an existing marked user gives it a new password (and `deleted=0, disable=0,
  admin=1`); `remove` without a user prints "There is no backend user …; nothing removed." and exits 0.
- **Errors:** every refusal is one sentence through `SymfonyStyle::error()`, exit 1: unknown action, bad user
  name, missing `--password-file`, missing folder, path is a folder, unmarked user, uid to adopt not found under
  that name, hashing or database write failed (the password file is then deleted again).
- The row is written directly (`Connection::insert`, `pid 0, admin 1, lang en`, no group), not through the
  DataHandler, so creating the user leaves no `sys_history`/`sys_log` rows of its own.

## 2. The password

- 33 bytes from `random_bytes`, base64url without padding: 44 characters (`EndToEndUser::password()`).
- Hashed with `PasswordHashFactory::getDefaultHashInstance('BE')` (the lab's default backend hash).
- Written only to the named file: created under a temporary name in the same folder with `fopen(…, 'x')` under
  `umask 077`, `chmod 0600`, then renamed over the target — never readable by others, not even for a moment.
- The console prints only the name and the path: `Created the backend admin "webcon-forms-e2e"; its password is
  in /tmp/webcon-forms-e2e.db9dEJ/password.` Never in an argument, an environment variable of the command, a log
  or the output (the functional test asserts that the output does not contain it; the two run logs contain no
  44-character token).

## 3. Running the journey: `Build/e2e.sh`

From the lab root, on the host, DDEV running:

```bash
packages/webcon_forms/Build/e2e.sh
```

1. `mktemp -d` on the host (`$TMPDIR`, i.e. `/var/folders/…/T/`, mode 0700) and in the container (`/tmp`).
2. `ddev exec vendor/bin/typo3 webcon-forms:e2e-user create --password-file=<container folder>/password`.
3. `ddev exec cat` of that file into `<host folder>/password` under `umask 077` (a pipe; the content never
   reaches the terminal or the process list), then the container folder is deleted at once.
4. `WEBCON_FORMS_E2E_USER=… WEBCON_FORMS_E2E_PASSWORD_FILE=… node --test … backend.e2e.mjs`.
5. An `EXIT` trap (also reached on Ctrl-C/TERM): `webcon-forms:e2e-user remove`, both folders deleted. Exit status
   = the journey's; 1 if the removal failed after a passing journey, with the command line to repeat it.

Why a wrapper and not the test's own `before`/`after`: the journey stays independent of DDEV and of this lab —
it still runs against any backend with any user and password file (another host, a CI job) — while the wrapper
owns the lab-specific part (container vs. host paths). The password has to cross from the container to the host
anyway (the host's temporary folders are not mounted in the container, and the project folder is a repository),
which a shell trap handles in fewer moving parts than Node spawning `ddev`.

## 4. What a run leaves and what `remove` takes

Measured on the lab (user uids 79 and 80, one journey each), and on the legacy user 78:

| Trace naming the user | Run (79, 80) | Legacy 78 | `remove` |
|---|---|---|---|
| `be_users` row (incl. `uc`, `user_settings`) | 1 | 1 | **deleted** (row gone, no `deleted=1`) |
| `be_sessions` | 1 | 0 | **deleted** (session backend + table) |
| `sys_lockedrecords` | 0 (the journey deletes its form, which unlocks it) | 11 (forms 2053–2073, opened in earlier runs) | **deleted** |
| `be_dashboards` (`cruser_id`, created at the first login) | 1 | 1 (uid 16) | **deleted** |
| `sys_be_shortcuts`, `sys_be_shortcuts_group` | 0 | 0 | **deleted** if present |
| `sys_log` | 47 (1 login, 46 record writes) | 578 | kept |
| `sys_history` | 42 | 501 | kept |

Checked and empty for these uids: `pages.perms_userid`, `sys_note`, `tx_abilities_*`, `tx_apicore_token`,
`tx_mcpserver_*`, `tx_impexp_presets`, `tx_multisitebelogin_token`, `tx_workosauth_identity`, `tx_nrllm_*`,
`sys_registry`. The journey has no logout step, so the session stays until `remove`.

## 5. be_users 78 and the old password file

```bash
ddev exec vendor/bin/typo3 webcon-forms:e2e-user remove --adopt-uid=78
# Removed the backend user "webcon-forms-e2e" (uid 78) with 0 be_sessions, 11 sys_lockedrecords,
# 1 be_dashboards, 0 sys_be_shortcuts, 0 sys_be_shortcuts_group.
```

Before, plain `remove` refused it (no marker). Afterwards `be_users` uid 78, its locks and dashboard are gone;
its 578 `sys_log` and 501 `sys_history` rows stay. `~/lab-backups/2026-12-04/form-studio-e2e-password` (0600) is
deleted; its content was not read.

## 6. The two runs

Observed with a poller (`SELECT COUNT(*) FROM be_users WHERE username LIKE 'webcon-forms-e2e%'` every ~2 s):

| | Run 1 | Run 2 |
|---|---|---|
| users before | 0 | 0 |
| users during | 1 (2 s – 11 s) | 1 (3 s – 8 s) |
| journey | pass (10.1 s) | pass (7.0 s) |
| `remove` | uid 79: 1 session, 0 locks, 1 dashboard | uid 80: 1 session, 0 locks, 1 dashboard |
| users after, deleted rows included | **0** | **0** |
| Desiderio forms (pid 712, default language, live) | 11 → 11 | 11 → 11 |
| temporary folders left (host, container) | none | none |

A third run with `BASE_URL=https://127.0.0.1:9` failed on purpose (exit 1, `ERR_UNSAFE_PORT`); the trap removed
its user (uid 81, no traces) and the folders. End state: `SELECT COUNT(*) FROM be_users WHERE username LIKE
'webcon-forms-e2e%'` → **0**.

**Rows flagged `deleted=1` by the two journeys** (not cleaned up, as asked):

| Table | uids |
|---|---|
| `tx_powermail_domain_model_form` | 2135, 2136 |
| `tx_powermail_domain_model_page` | 3791, 3792 |
| `tx_powermail_domain_model_field` | 19590–19607 (18) |
| `tx_powermailcond_domain_model_conditioncontainer` | 186, 187 |
| `tx_powermailcond_domain_model_condition` | 495, 496 |
| `tx_powermailcond_domain_model_rule` | 531, 532 |

(All taken from `sys_history` of users 79 and 80; none of them is live.)

## 7. Tests

| Gate | Before | Now |
|---|---|---|
| Unit (`Build/phpunit/UnitTests.xml`) | 98 | **110**, OK — `Tests/Unit/Testing/EndToEndUserTest.php`: password length/alphabet/uniqueness, description and marker, Production refusal (3 contexts), Development/Testing allowed, user names, password file 0600 (also when replacing a 0644 file, no temporary file left), missing folder, folder as path, empty path |
| Functional (SQLite) | 22 | **29**, OK — `Tests/Functional/Testing/EndToEndUserTest.php`: command creates a marked admin whose hash verifies the file's password and whose output lacks it; create twice → same uid, new password; remove takes session, locks, shortcut and keeps another user's rows and `sys_log`; remove twice; a `deleted=1` marked row is removed; unmarked users are refused by create and remove (also via the command, exit 1); adoption only by uid *and* name; unknown action |
| PHPStan level 8 | no errors | no errors |
| `node --test Tests/JavaScript/` | 40 | 40 pass |
| Journey | — | 2 × pass |

The functional suite reports 5 deprecations; they come from Powermail (`ext_tables.php`) and TYPO3 and are
triggered by the existing tests as well.

## 8. Files changed (`packages/webcon_forms`)

- new: `Classes/Command/EndToEndUserCommand.php`, `Classes/Testing/EndToEndUser.php`,
  `Classes/Exception/EndToEndUserException.php`, `Build/e2e.sh` (executable),
  `Tests/Unit/Testing/EndToEndUserTest.php`, `Tests/Functional/Testing/EndToEndUserTest.php`
- changed: `README.md` (Tests), `CHANGELOG.md` (0.1.0), `Tests/Acceptance/backend.e2e.mjs` (one comment line
  pointing at `Build/e2e.sh`)
- lab: this report. Database: be_users 78 and its locks and dashboard removed; the journeys' rows above.

## 9. Open points

1. The rows of section 6 (and the older ones of previous runs) are for the planning thread's cleanup.
2. `sys_log`/`sys_history` keep naming uids 78–81, which no longer exist (as for any deleted user).
3. The command ships with the extension and is available in every non-Production context of every installation
   that has Form Studio. If that is too broad, it could additionally require `Development` or `Testing`.
4. The marker is in `be_users.description`, which an admin can edit; someone who copies it into another user's
   description makes that user removable by the command.
5. Each run takes a new `be_users` uid (auto increment).
