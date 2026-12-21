#!/usr/bin/env bash
# Read-only production smoke test. Run after changing mail settings or DNS.
set -euo pipefail

domain=curt.at
selector=${1:-default2309}
if [[ ! "$selector" =~ ^[A-Za-z0-9_][A-Za-z0-9_.-]*$ ]]; then
    echo "Expected a DKIM selector" >&2
    exit 1
fi
nameservers=$(dig +short NS "$domain")
if [[ -z "$nameservers" ]]; then
    echo "No nameservers found for $domain" >&2
    exit 1
fi

check_record() {
    local name=$1 prefix=$2 pattern=$3 ns records match expected=''
    for ns in $nameservers; do
        # A long TXT record (especially DKIM) may contain multiple strings.
        records=$(dig +time=5 +tries=2 +norecurse +short "@$ns" TXT "$name" |
            sed 's/" "//g; s/^"//; s/"$//')
        match=$(grep -Ei "$prefix" <<< "$records" || true)
        if [[ -z "$match" || "$match" == *$'\n'* || ! "$match" =~ $pattern ]]; then
            echo "$ns expected one matching TXT record for $name" >&2
            exit 1
        fi
        if [[ -n "$expected" && "$match" != "$expected" ]]; then
            echo "$ns returned a different TXT record for $name" >&2
            exit 1
        fi
        expected=$match
    done
    echo "OK $name on all authoritative servers"
}

check_record "$domain" '^v=spf1( |$)' '^v=spf1 .+'
check_record "$selector._domainkey.$domain" '^v=DKIM1;' ';[[:space:]]*p=[A-Za-z0-9+/]+'
check_record "_dmarc.$domain" '^v=DMARC1;' ';[[:space:]]*p=(none|quarantine|reject)(;|$)'
