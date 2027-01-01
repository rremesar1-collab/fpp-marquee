#!/bin/sh
# FPP started: start the names script in the background. Returns right away (FPP doesn't wait for it).
setsid nohup "$(dirname "$0")/marquee.sh" start </dev/null >/dev/null 2>&1 &
exit 0
