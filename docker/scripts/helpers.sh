#!/usr/bin/env bash
set -euo pipefail


log() { echo -e "\033[1;34m[INFO]\033[0m $*"; }
warn() { echo -e "\033[1;33m[WARN]\033[0m $*"; }
error() { echo -e "\033[1;31m[ERROR]\033[0m $*"; exit 1; }


# detect command availability
require_cmd() {
command -v "$1" >/dev/null 2>&1 || error "'$1' requis mais introuvable. Installez-le et réessayez.";
}


# fallback netstat/ss
is_port_free() {
local port=$1
if command -v ss >/dev/null 2>&1; then
! ss -ltn "sport = :$port" | grep -q LISTEN
elif command -v netstat >/dev/null 2>&1; then
! netstat -tuln | grep -q ":$port[ \$]"
else
# si on n'a ni ss ni netstat, assume libre (risky)
return 0
fi
}


# safe write to .env (replace or append)
env_put() {
local key=$1
local val=$2
if grep -q "^$key=" .env 2>/dev/null; then
sed -i"" -e "s#^$key=.*#$key=$val#" .env 2>/dev/null || sed -i -e "s#^$key=.*#$key=$val#" .env
else
echo "$key=$val" >> .env
fi
}