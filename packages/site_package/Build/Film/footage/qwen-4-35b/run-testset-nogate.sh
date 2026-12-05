#!/bin/zsh
# The test set without the load gate: ollama serve (context 16,384) only for the runs, stopped afterwards.
here=${0:A:h}; log=$here/raw/30-testset.log
{ print "# $(date '+%F %T') start (no gate); $(uptime)"; } >> $log
OLLAMA_CONTEXT_LENGTH=16384 ollama serve >> $here/raw/30-testset-serve.log 2>&1 & serve=$!
until curl -s 127.0.0.1:11434/api/version >/dev/null; do sleep 1; done
node $here/run-testset.mjs --runs=3 --gate=false >> $log 2>&1
kill $serve; wait $serve 2>/dev/null
{ print "# $(date '+%F %T') end; $(uptime)"; } >> $log
