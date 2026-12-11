#!/bin/zsh
# llama.cpp v1.1.1 on this machine, each step only at a 1-minute load below 8, with `uptime` logged around it:
#  1. llama-bench -hf unsloth/Qwen4-35B-A3B-GGUF:UD-Q4_K_XL -p 512,4096 -n 128 -r 3 (the command of WP10 section 7, plus 4,096)
#  2. llama-server with the Qwen page's command, -c 16384: time to "model loaded", footprint, then one request; stopped.
here=${0:A:h}
# The raw records are kept outside the public lab (LAB_INTERNAL_DIR, default the lab's sibling folder).
internal=${LAB_INTERNAL_DIR:-${here:h:h:h:h:h:h:h}/webconsulting-typo3-lab-internal}
[[ -d $internal ]] || { print -u2 "The film's raw records and review notes are kept outside the public lab; set LAB_INTERNAL_DIR to that folder (looked for $internal)."; exit 1; }
raw=$internal/film/footage/${here:t}/raw; mkdir -p $raw
out=$raw; HF=unsloth/Qwen4-35B-A3B-GGUF:UD-Q4_K_XL
# Waits up to ten minutes for a 1-minute load below 8, then measures anyway (planning thread, 2026-12-05: a
# number labelled "under load" is better than none); the load is logged around every step.
waitload() { local n=0; until awk "BEGIN{exit !($(sysctl -n vm.loadavg | awk '{print $2}')<8)}" || (( n >= 20 )); do sleep 30; n=$((n+1)); done; }
waitload
{ echo "# $(date '+%F %T') $(uptime)"; echo "\$ llama-bench -hf $HF -p 512,4096 -n 128 -r 3"; } > $out/40-llama-bench.txt
$here/mem-sample.sh 'llama-bench' $out/40-llama-bench-memory.tsv & s=$!
llama-bench -hf $HF -p 512,4096 -n 128 -r 3 >> $out/40-llama-bench.txt 2>$out/40-llama-bench.err
touch $out/40-llama-bench-memory.tsv.stop; wait $s
{ echo "# $(date '+%F %T') $(uptime)"; tail -1 $out/40-llama-bench-memory.tsv; } >> $out/40-llama-bench.txt
waitload
log=$out/41-llama-server.log
{ echo "# $(date '+%F %T') $(uptime)"; echo "\$ llama-server -hf $HF --load-mode mmap --lazy-mode on -ot per_layer_token_embd=CPU --temp 1.0 --top-p 0.95 --top-k 20 --min-p 0.0 -c 16384 --port 8091"; } > $log
t0=$(date +%s.%N)
llama-server -hf $HF --load-mode mmap --lazy-mode on -ot per_layer_token_embd=CPU --temp 1.0 --top-p 0.95 --top-k 20 --min-p 0.0 -c 16384 --port 8091 >> $log 2>&1 & srv=$!
$here/mem-sample.sh 'llama-server' $out/41-llama-server-memory.tsv & s=$!
until grep -q "server is listening\|listening on" $log || ! kill -0 $srv 2>/dev/null; do sleep 0.5; done
t1=$(date +%s.%N); echo "# loaded after $(( t1 - t0 )) s (start to 'listening'), $(uptime)" >> $log
curl -s 127.0.0.1:8091/v1/chat/completions -H 'Content-Type: application/json' \
  -d "{\"messages\":[{\"role\":\"user\",\"content\":$(jq -Rs . < $here/testset-q1-prompt.txt)}],\"max_tokens\":6000}" > $out/41-llama-server-q01.json
echo "# request done $(date '+%T'), $(uptime)" >> $log
touch $out/41-llama-server-memory.tsv.stop; wait $s
kill $srv; wait $srv 2>/dev/null
{ echo "# $(date '+%F %T') stopped; $(uptime)"; tail -1 $out/41-llama-server-memory.tsv; } >> $log
