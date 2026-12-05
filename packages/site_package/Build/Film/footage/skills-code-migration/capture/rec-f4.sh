#!/bin/bash
# rec-f4.sh <transcript> <dir> <command string>: F4's recorder (2026-12-05). Prints "$ <command string>" exactly
# as given, runs that same string with bash in <dir>, then its output (stdout and stderr) and "exit=<code>".
# The home path is written as ~ (as F2's recorders did). Appends, so one transcript can hold several commands.
out="$1"; dir="$2"; cmd="$3"
{ echo "\$ $cmd"; (cd "$dir" && bash -c "$cmd") 2>&1; echo "exit=$?"; } | sed "s#$HOME#~#g" >> "$out"
