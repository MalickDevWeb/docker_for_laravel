#!/usr/bin/env bash
set -euo pipefail


START_PORT=${1:-8080}
MAX_PORT=${2:-8180}


port=$START_PORT
while [ $port -le $MAX_PORT ]; do
if ./docker/scripts/helpers.sh >/dev/null 2>&1; then :; fi
# use helper function is_port_free if available by sourcing helpers
source "$(dirname "$0")/helpers.sh"
if is_port_free "$port"; then
echo $port
exit 0
fi
port=$((port+1))
done


# fallback: random high port
echo $(( (RANDOM % 1000) + 9000 ))