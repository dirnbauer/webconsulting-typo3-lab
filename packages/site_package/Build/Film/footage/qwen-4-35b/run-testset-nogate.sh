#!/bin/zsh
# The test set without the load gate: ollama serve (context 16,384) only for the runs, stopped afterwards.
here=${0:A:h}
# The raw records are kept outside the public lab (LAB_INTERNAL_DIR, default the lab's sibling folder).
internal=${LAB_INTERNAL_DIR:-${here:h:h:h:h:h:h:h}/webconsulting-typo3-lab-internal}
[[ -d $internal ]] || { print -u2 "The film's raw records and review notes are kept outside the public lab; set LAB_INTERNAL_DIR to that folder (looked for $internal)."; exit 1; }
raw=$internal/film/footage/${here:t}/raw; mkdir -p $raw
log=$raw/30-testset.log
{ print "# $(date '+%F %T') start (no gate); $(uptime)"; } >> $log
OLLAMA_CONTEXT_LENGTH=16384 ollama serve >> $raw/30-testset-serve.log 2>&1 & serve=$!
until curl -s 127.0.0.1:11434/api/version >/dev/null; do sleep 1; done
node $here/run-testset.mjs --runs=3 --gate=false >> $log 2>&1
kill $serve; wait $serve 2>/dev/null
{ print "# $(date '+%F %T') end; $(uptime)"; } >> $log
