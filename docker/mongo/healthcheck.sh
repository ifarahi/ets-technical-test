#!/bin/bash
# Initiates the replica set on first run, then reports healthy only once this
# node is a writable primary, so dependent services start against a usable DB.
set -euo pipefail

mongosh --quiet \
    --username "$MONGO_INITDB_ROOT_USERNAME" \
    --password "$MONGO_INITDB_ROOT_PASSWORD" \
    --authenticationDatabase admin \
    --eval "
        try {
            rs.status();
        } catch (e) {
            rs.initiate({ _id: '${MONGO_REPLICA_SET}', members: [{ _id: 0, host: '${MONGO_ADVERTISED_HOST}' }] });
        }
        quit(db.hello().isWritablePrimary ? 0 : 1);
    "
