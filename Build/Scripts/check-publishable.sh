#!/usr/bin/env bash
# Does anything in the files Git would commit not belong in a public repository?
#
#   Build/Scripts/check-publishable.sh
#
# The repository is public (GitLab mirrors main and develop to GitHub). This
# checks every tracked file and every untracked file that .gitignore does not
# exclude, as they are in the working tree, for two kinds of trouble:
#
#   files    Playwright traces and their viewer, HAR files, database dumps,
#            *.pyc and __pycache__, .DS_Store, and archives (zip, tar, gz, ...)
#   text     a home folder (/Users/<name>/), a backup or purge folder name,
#            an IPv4 address outside the private, loopback and documentation
#            ranges, root@<host>, a token= value in a TYPO3 backend URL, and
#            a path under docs/reports/ (internal records live elsewhere)
#
# Exceptions live in Build/publishable-allowlist.tsv, one per line with a
# reason. Prints rule and file (and line), never the matched text. Exit 0 when
# clean, 1 on a finding, 2 when the allow list is malformed.
#
# check-secrets.sh looks for secret values with gitleaks; this looks for what
# is no secret but must not be published either. Neither scans history.
set -euo pipefail
# Byte semantics: awk must not stop at a byte sequence that is no valid UTF-8.
export LC_ALL=C

cd "$(dirname "$0")/../.."
ALLOWLIST="Build/publishable-allowlist.tsv"

WORK="$(mktemp -d "${TMPDIR:-/tmp}/check-publishable.XXXXXX")"
trap 'rm -rf "${WORK}"' EXIT
FINDINGS="${WORK}/findings.tsv"
: > "${FINDINGS}"

# --- the allow list -----------------------------------------------------------
# RULE <TAB> PATH (ERE over the repository path) <TAB> MATCH (ERE over the
# matched text, or *) <TAB> REASON. RULE is a rule name below or * for all.
if [ -f "${ALLOWLIST}" ]; then
    if ! awk -F'\t' '
        /^[[:space:]]*(#|$)/ { next }
        NF != 4 || $1 == "" || $2 == "" || $3 == "" || $4 ~ /^[[:space:]]*$/ {
            printf "%s:%d: needs four tab-separated fields: rule, path, match, reason\n", FILENAME, FNR > "/dev/stderr"; bad = 1
        }
        END { exit bad }' "${ALLOWLIST}"; then
        exit 2
    fi
fi

# --- file kinds -----------------------------------------------------------------
git ls-files -z --cached --others --exclude-standard \
    | tr '\0' '\n' \
    | awk '
        { rule = "" }
        tolower($0) ~ /torlander|bocki/ { rule = "private-campaign" }
        /\.(zip|tar|tgz|gz|bz2|xz|7z|rar|zst)$/ { rule = "archive" }
        /(^|\/)\.DS_Store$/ { rule = "ds-store" }
        /\.pyc$|(^|\/)__pycache__\// { rule = "python-bytecode" }
        /\.(sql|dump|sqlite|sqlite3|db)$|\.sql\.(gz|bz2|xz|zst|zip)$/ { rule = "database-dump" }
        /(^|\/)ext_tables(_static\+adt)?\.sql$/ { rule = "" }
        /\.har$/ { rule = "har" }
        /(^|\/)trace\.zip$|\.trace$|\.network$|(^|\/)trace\/(index\.html|uiMode\.html|snapshot\.html|sw\.bundle\.js)$|(^|\/)(playwright-report|test-results|blob-report)\// { rule = "playwright-trace" }
        rule != "" { printf "%s\t%s\t\t%s\n", rule, $0, $0 }
    ' >> "${FINDINGS}"

# --- text -----------------------------------------------------------------------
# $1 rule, $2 extended regular expression. One line per hit: rule, file, line, match.
text_rule() {
    git grep --untracked -I -n -o -E -e "$2" 2>/dev/null \
        | awk -v rule="$1" '{
            file = $0; sub(/:.*/, "", file)
            rest = substr($0, length(file) + 2)
            line = rest; sub(/:.*/, "", line)
            match_text = substr(rest, length(line) + 2)
            printf "%s\t%s\t%s\t%s\n", rule, file, line, match_text
        }' >> "${FINDINGS}" || true
}

text_rule home-path '/Users/[A-Za-z0-9._-]+/'
text_rule backup-folder 'lab-backups|history-purge'
text_rule root-at 'root@[A-Za-z0-9][A-Za-z0-9.-]*'
text_rule backend-token '/typo3/[^[:space:]"'"'"'<>]*[?&]token=[0-9A-Fa-f]{8,}'
text_rule reports-path 'docs/reports/'

# Shared translations and film scripts may include private copy even when the
# original media are ignored. The access rules and negative URL tests live outside packages/.
git grep --untracked -I -i -n -o -E 'torlander|bocki|torland[.]eco' -- packages/site_package/ \
    | awk -F: '{ printf "private-campaign\t%s\t%s\t%s\n", $1, $2, $3 }' >> "${FINDINGS}" || true

# IPv4: four numbers with their neighbours, so that version numbers (~2.3.0.4,
# /14.2.0.0/), SVG coordinates (1.3,61.24) and ranges (-1.3.7.2-) can be told
# apart from an address. Kept: public addresses only.
git grep --untracked -I -n -o -E -e '(^|[^0-9.])([0-9]{1,3}\.){3}[0-9]{1,3}([^0-9.]|$)' 2>/dev/null \
    | awk '
        {
            file = $0; sub(/:.*/, "", file)
            rest = substr($0, length(file) + 2)
            line = rest; sub(/:.*/, "", line)
            m = substr(rest, length(line) + 2)
            before = ""; after = ""
            if (m ~ /^[^0-9]/) { before = substr(m, 1, 1); m = substr(m, 2) }
            if (m ~ /[^0-9]$/) { after = substr(m, length(m)); m = substr(m, 1, length(m) - 1) }
            if (before ~ /[,~^\/_A-Za-z-]/ || after ~ /[,\/_A-Za-z-]/) next
            n = split(m, o, ".")
            if (n != 4) next
            bad = 0
            for (i = 1; i <= 4; i++) if (o[i] + 0 > 255 || (length(o[i]) > 1 && o[i] ~ /^0/)) bad = 1
            if (bad) next
            a = o[1] + 0; b = o[2] + 0; c = o[3] + 0
            if (a == 0 || a == 10 || a == 127 || a >= 224) next                    # this network, private, loopback, multicast and reserved
            if (a == 172 && b >= 16 && b <= 31) next                               # private
            if (a == 192 && b == 168) next                                         # private
            if (a == 169 && b == 254) next                                         # link-local
            if (a == 192 && b == 0 && c == 2) next                                 # TEST-NET-1
            if (a == 198 && b == 51 && c == 100) next                              # TEST-NET-2
            if (a == 203 && b == 0 && c == 113) next                               # TEST-NET-3
            printf "ipv4\t%s\t%s\t%s\n", file, line, m
        }' >> "${FINDINGS}" || true

# --- apply the allow list and report ----------------------------------------------
if [ -f "${ALLOWLIST}" ]; then
    allow="${ALLOWLIST}"
else
    allow=/dev/null
fi
awk -F'\t' '
    FILENAME == ARGV[1] {
        if ($0 ~ /^[[:space:]]*(#|$)/) next
        n++; rule[n] = $1; path[n] = $2; value[n] = $3
        next
    }
    {
        for (i = 1; i <= n; i++) {
            if ((rule[i] == "*" || rule[i] == $1) && $2 ~ ("^(" path[i] ")$") && (value[i] == "*" || $4 ~ ("^(" value[i] ")$"))) next
        }
        if ($3 == "") printf "%s\t%s\n", $1, $2
        else printf "%s\t%s:%s\n", $1, $2, $3
        found++
    }
    END {
        if (found) {
            printf "check-publishable: %d finding(s). Remove or reword them, or add a narrow entry with its reason to Build/publishable-allowlist.tsv.\n", found > "/dev/stderr"
            exit 1
        }
        print "check-publishable: no findings."
    }
' "${allow}" "${FINDINGS}"
