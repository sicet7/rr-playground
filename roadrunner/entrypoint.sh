#!/bin/bash
set -e

exec /usr/local/bin/rr serve \
    -w "/var/www/app" \
    -c "/var/www/app/.rr.yaml"