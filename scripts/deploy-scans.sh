#!/usr/bin/env bash
# ./scripts/deploy-scans.sh
# Uploads the scans in ~/Nextcloud/oldnews-photos to oldnews-photos.vjbe.net.
# rsync without --delete: new and changed files are uploaded, nothing on the server is removed.

set -euo pipefail

cd ~/Nextcloud
deploy oldnews-photos oldnews-photos
