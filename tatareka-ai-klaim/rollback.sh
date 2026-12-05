#!/bin/bash
# Rollback penyesuaian adapter lokal & patch DB dari backup terbaru.
set -euo pipefail

BACKUP_ROOT="/root/backup_patches/tatareka-ai-klaim"
WS_CACHE="/var/www/html/production/webapps/webservice/data/cache"
TARGET_OPT="/opt/company-ai-coding"

LATEST_BK="${1:-$(ls -1dt "$BACKUP_ROOT"/* 2>/dev/null | head -1 || true)}"
if [ -z "$LATEST_BK" ] || [ ! -d "$LATEST_BK" ]; then
    echo "ERROR: folder backup di $BACKUP_ROOT tidak ditemukan. Berikan path backup sebagai argumen." >&2
    exit 1
fi

echo "Menggunakan backup: $LATEST_BK"

systemctl disable --now company-ai-adapter.service >/dev/null 2>&1 || true
rm -f /etc/systemd/system/company-ai-adapter.service
systemctl daemon-reload

[ -f "$LATEST_BK/connector.ini.orig" ] && cp -a "$LATEST_BK/connector.ini.orig" /etc/tatareka-ai-klaim/connector.ini && chmod 600 /etc/tatareka-ai-klaim/connector.ini
[ -f "$LATEST_BK/monitoring.ini.orig" ] && cp -a "$LATEST_BK/monitoring.ini.orig" /etc/tatareka-bpjs-monitoring/monitoring.ini
[ -f "$LATEST_BK/properti_config_700001_before.sql" ] && mysql aplikasi < "$LATEST_BK/properti_config_700001_before.sql"
[ -f "$LATEST_BK/restore_pengguna_akses_before.sql" ] && mysql < "$LATEST_BK/restore_pengguna_akses_before.sql"

rm -rf "$TARGET_OPT"
[ -d "$WS_CACHE" ] && rm -rf "${WS_CACHE:?}"/*
rm -f /var/lib/simgos-ai-coding/rs-auto.json
/opt/simgos-ai-coding/setup.sh status >/dev/null 2>&1 || true

echo "OK: rollback selesai."
