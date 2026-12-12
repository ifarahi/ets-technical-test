#!/bin/bash
# Wraps the official MongoDB entrypoint.
#
# A replica set with authentication requires a keyfile shared by its members.
# We run a single member, so the keyfile is generated on first boot and kept
# in the data volume. Any 6-1024 base64 characters work; mongod requires the
# file to be readable by its owner only.
set -euo pipefail

KEYFILE=/data/db/.keyfile

if [ ! -f "$KEYFILE" ]; then
    head -c 756 /dev/urandom | base64 | tr -d '\n' > "$KEYFILE"
fi
chmod 400 "$KEYFILE"
chown mongodb:mongodb "$KEYFILE"

exec docker-entrypoint.sh "$@" --keyFile "$KEYFILE"
