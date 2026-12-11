#!/bin/zsh
# Terminal transcripts for the films (film worker F7, 2026-12-05), each run as the Qwen page documents it,
# with `uptime` before and after. ollama serve (context 16,384, 127.0.0.1) runs only for these captures.
#   1. ollama run qwen4 --verbose with the page's first TYPO3 question (thinking hidden in the output)
#   2. ollama launch claude --model qwen4 in a scratch folder, with a scratch HOME so nothing of this Mac's own
#      Claude Code configuration is read or changed; one question in print mode (-p)
# Raw terminal output: raw/5x-*.typescript (script(1)); readable text without escape codes: raw/5x-*.txt
here=${0:A:h}
# The raw records are kept outside the public lab (LAB_INTERNAL_DIR, default the lab's sibling folder).
internal=${LAB_INTERNAL_DIR:-${here:h:h:h:h:h:h:h}/webconsulting-typo3-lab-internal}
[[ -d $internal ]] || { print -u2 "The film's raw records and review notes are kept outside the public lab; set LAB_INTERNAL_DIR to that folder (looked for $internal)."; exit 1; }
raw=$internal/film/footage/${here:t}/raw; mkdir -p $raw
strip() { perl -pe 's/\e\[[0-9;?]*[ -\/]*[@-~]//g; s/\e\][^\a]*\a//g; s/\r(?!\n)/\n/g; s/\r//g' "$1" | perl -ne 'print unless /^\s*$/ && $p++ > 0; $p = 0 unless /^\s*$/' > "$2"; }
OLLAMA_CONTEXT_LENGTH=16384 ollama serve >> $raw/50-serve.log 2>&1 & serve=$!
until curl -s 127.0.0.1:11434/api/version >/dev/null; do sleep 1; done

Q='Write a TCA column of type select with renderType selectSingle for TYPO3 14.'
{ print "# $(date '+%F %T') MacBook Pro M1 Max 64 GB, Ollama $(ollama --version 2>/dev/null | awk '{print $NF}'); $(uptime)"; print "\$ ollama run qwen4 --verbose --hidethinking \"$Q\""; } > $raw/50-ollama-run-tca.txt
script -q $raw/50-ollama-run-tca.typescript ollama run qwen4 --verbose --hidethinking "$Q" </dev/null
strip $raw/50-ollama-run-tca.typescript $raw/50-tmp.txt; cat $raw/50-tmp.txt >> $raw/50-ollama-run-tca.txt; rm $raw/50-tmp.txt
{ print '$ ollama ps'; ollama ps; print "# $(date '+%F %T') $(uptime)"; } >> $raw/50-ollama-run-tca.txt

S=$HOME/projects/film-runs/dev-tools-local-models/claude-scratch; mkdir -p $S/home $S/project
Q2='Which TYPO3 14 TypoScript content object renders a page from Fluid templates? Answer in one sentence.'
cd $S/project
{ print "# $(date '+%F %T') in an empty scratch folder, HOME=$S/home (not the real one); $(uptime)"; print "\$ ollama launch claude --model qwen4 -y -- -p \"$Q2\""; } > $raw/51-ollama-launch-claude.txt
HOME=$S/home script -q $raw/51-ollama-launch-claude.typescript ollama launch claude --model qwen4 -y -- -p "$Q2" </dev/null
strip $raw/51-ollama-launch-claude.typescript $raw/51-tmp.txt; cat $raw/51-tmp.txt >> $raw/51-ollama-launch-claude.txt; rm $raw/51-tmp.txt
{ print "# exit $?; $(date '+%F %T') $(uptime)"; print '# files the launch wrote into the scratch HOME:'; (cd $S/home && find . -type f | head -20); } >> $raw/51-ollama-launch-claude.txt

kill $serve; wait $serve 2>/dev/null
