#!/bin/zsh
# Samples the memory footprint (the value Activity Monitor shows as "Memory": phys_footprint, includes Metal
# buffers) of every process whose command line matches a pattern, every 2 s, until the file STOP exists.
#   mem-sample.sh '<pattern>' <out.tsv>
# Output: time, pid, footprint in MB, command; the last line "peak <MB>" is the largest sum over the matched
# processes at one sample.
pattern=$1; out=$2; stop="${out}.stop"; rm -f "$stop"; peak=0
print -r -- "# footprint sampler, pattern: $pattern, started $(date '+%F %T')" > "$out"
while [[ ! -e $stop ]]; do
  sum=0
  for pid in $(pgrep -f -- "$pattern"); do
    line=$(footprint -p $pid 2>/dev/null | sed -n 2p)
    [[ -z $line ]] && continue
    val=$(print -r -- "$line" | sed -E 's/.*Footprint: ([0-9.]+) (KB|MB|GB).*/\1 \2/')
    num=${val% *}; unit=${val#* }
    case $unit in KB) mb=$(( num / 1024.0 ));; GB) mb=$(( num * 1024.0 ));; *) mb=$num;; esac
    sum=$(( sum + mb ))
    print -r -- "$(date '+%T')	$pid	$(printf '%.0f' $mb)	$(ps -o comm= -p $pid)" >> "$out"
  done
  (( sum > peak )) && peak=$sum
  sleep 2
done
print -r -- "peak	$(printf '%.0f' $peak) MB" >> "$out"
