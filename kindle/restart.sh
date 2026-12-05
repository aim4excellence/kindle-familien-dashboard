#!/bin/sh
# Beendet alle laufenden kindle-dash-Schleifen und startet genau eine neu.
for d in /proc/[0-9]*; do
  p=${d#/proc/}
  [ "$p" = "$$" ] && continue
  grep -q "dash\.sh" "$d/cmdline" 2>/dev/null && kill "$p" 2>/dev/null
done
sleep 1
exec /mnt/us/dashboard/start.sh
