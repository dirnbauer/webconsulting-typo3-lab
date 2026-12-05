#!/bin/zsh
# Waits for a 1-minute load below 8, starts `ollama serve` (context 16,384, bound to 127.0.0.1), runs the given
# node script with the footprint sampler on the Ollama processes, stops both. Every step logs `uptime`.
#   measure-ollama.sh <log-name> node <script> [args…]
here=${0:A:h}; name=$1; shift
log=$here/raw/$name.log; mem=$here/raw/$name-memory.tsv
until awk "BEGIN{exit !($(sysctl -n vm.loadavg | awk '{print $2}')<8)}"; do sleep 30; done
{ print "# $(date '+%F %T') start; $(uptime)"; } >> $log
OLLAMA_CONTEXT_LENGTH=16384 ollama serve >> $here/raw/$name-serve.log 2>&1 &
serve=$!
until curl -s 127.0.0.1:11434/api/version >/dev/null; do sleep 1; done
$here/mem-sample.sh 'ollama' $mem &
sampler=$!
"$@" >> $log 2>&1
code=$?
touch $mem.stop; wait $sampler
kill $serve; wait $serve 2>/dev/null
{ print "# $(date '+%F %T') end, exit $code; $(uptime)"; tail -1 $mem; } >> $log
