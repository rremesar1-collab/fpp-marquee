#!/bin/sh
# FPP is stopping: stop the names script. Returns right away; the stop finishes in the background.
setsid nohup "$(dirname "$0")/marquee.sh" stop </dev/null >/dev/null 2>&1 &
exit 0
