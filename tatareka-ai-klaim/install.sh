#!/bin/bash
# Installer terpadu bundle Tatareka AI Klaim + Adapter Lokal & Patch SIMGOS2.
# Idempotent dan otomatis membuat backup sebelum mengubah konfigurasi/DB.
set -euo pipefail

BUNDLE_DIR="$(cd "$(dirname "$0")" && pwd)"
MODE="local-adapter"   # local-adapter | tatareka
PILOT_USER=""
REGION=""
KODE_TARIF=""
ENABLE_MONITORING="no"
TARGET_OPT="/opt/company-ai-coding"
WS_CACHE="/var/www/html/production/webapps/webservice/data/cache"
TS="$(date +%Y%m%d_%H%M%S)"
BACKUP_DIR="/root/backup_patches/tatareka-ai-klaim/${TS}"

usage() {
    cat <<'EOF'
Pemakaian: bash install.sh [opsi]
  --mode <local-adapter|tatareka>   Default: local-adapter (pakai adapter mandiri)
  --pilot-user <LOGIN>              Opsional: batasi hak 909801/909803/909804 ke 1 user pilot
  --region <reg1..reg5>             Opsional: override eklaim_region (auto-read dari inacbg.tipe_inacbg)
  --kode-tarif <CS|CP|...>          Opsional: override eklaim_kode_tarif (auto-read dari inacbg.tipe_inacbg)
  --enable-monitoring-refresh       Aktifkan refresh=on di /etc/tatareka-bpjs-monitoring/monitoring.ini
  -h, --help                        Tampilkan bantuan ini
EOF
}

while [ $# -gt 0 ]; do
    case "$1" in
        --mode) MODE="${2:?}"; shift 2 ;;
        --pilot-user) PILOT_USER="${2:?}"; shift 2 ;;
        --region) REGION="${2:?}"; shift 2 ;;
        --kode-tarif) KODE_TARIF="${2:?}"; shift 2 ;;
        --enable-monitoring-refresh) ENABLE_MONITORING="yes"; shift ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Opsi tidak dikenal: $1" >&2; usage; exit 1 ;;
    esac
done

mkdir -p "$BACKUP_DIR"

echo "== [1/6] Instalasi paket RPM offline =="
dnf install -y \
    "$BUNDLE_DIR/rpm/tatareka-release-1.0-2.noarch.rpm" \
    "$BUNDLE_DIR/rpm/tatareka-bpjs-monitoring-1.0.0-26112801.noarch.rpm" \
    "$BUNDLE_DIR/rpm/tatareka-ai-klaim-1.1.0-26120104.noarch.rpm"

echo "== [2/6] Backup konfigurasi & state DB sebelum patch =="
[ -f /etc/tatareka-ai-klaim/connector.ini ] && cp -a /etc/tatareka-ai-klaim/connector.ini "$BACKUP_DIR/connector.ini.orig"
[ -f /etc/tatareka-bpjs-monitoring/monitoring.ini ] && cp -a /etc/tatareka-bpjs-monitoring/monitoring.ini "$BACKUP_DIR/monitoring.ini.orig"
mysqldump --no-tablespaces --single-transaction --skip-triggers --where="ID=700001" \
    aplikasi properti_config > "$BACKUP_DIR/properti_config_700001_before.sql" 2>/dev/null || true

if [ -n "$PILOT_USER" ]; then
    mysql -N -B -e "
        SELECT CONCAT('UPDATE aplikasi.pengguna_akses SET STATUS=', pa.STATUS, ' WHERE ID=', pa.ID, ';')
        FROM aplikasi.pengguna_akses pa
        JOIN aplikasi.group_pengguna_akses_module g ON g.ID = pa.GROUP_PENGGUNA_AKSES_MODULE
        WHERE g.MODUL IN ('909801','909803','909804');
    " > "$BACKUP_DIR/restore_pengguna_akses_before.sql" 2>/dev/null || true
fi

# Auto-detect region & kode_tarif dari inacbg.tipe_inacbg bila tidak diberikan via flag
if [ -z "$REGION" ] || [ -z "$KODE_TARIF" ]; then
    read -r DET_REG DET_KODE < <(python3 - <<'PY'
import json, subprocess
r = subprocess.run(
    ["mysql", "-N", "-B", "-e",
     "SELECT CONFIG FROM inacbg.tipe_inacbg WHERE STATUS=1 AND CONFIG LIKE '%regional%' ORDER BY BERLAKU_TANGGAL DESC LIMIT 1"],
    capture_output=True, text=True
)
reg, kode = "", ""
if r.returncode == 0 and r.stdout.strip():
    try:
        c = json.loads(r.stdout.strip())
        reg = (c.get("regional") or {}).get("kode") or ""
        kode = (c.get("tarif") or {}).get("kode") or ""
    except Exception:
        pass
print(reg, kode)
PY
)
    REGION="${REGION:-$DET_REG}"
    KODE_TARIF="${KODE_TARIF:-$DET_KODE}"
fi

echo "== [3/6] Pemasangan Adapter Lokal & Skill Koding =="
if [ "$MODE" = "local-adapter" ]; then
    install -d -m 755 "$TARGET_OPT/adapter" "$TARGET_OPT/skill/references" /etc/company-ai-coding
    cp "$BUNDLE_DIR/adapter/"*.py "$TARGET_OPT/adapter/"
    chmod +x "$TARGET_OPT/adapter/server.py"
    cp "$BUNDLE_DIR/skill/SKILL.md" "$TARGET_OPT/skill/"
    cp "$BUNDLE_DIR/skill/references/"*.md "$TARGET_OPT/skill/references/"

    if [ ! -f /etc/company-ai-coding/adapter.env ]; then
        cp "$BUNDLE_DIR/adapter/adapter.env.example" /etc/company-ai-coding/adapter.env
        chmod 600 /etc/company-ai-coding/adapter.env
        echo "  -> Dibuat template /etc/company-ai-coding/adapter.env (mode default rule_only sampai API key diisi)."
    fi

    TOKEN=$(python3 -c "import sys; sys.path.insert(0, '$TARGET_OPT/adapter'); import config; print(config.load_or_create_token())")
    cp "$BUNDLE_DIR/adapter/company-ai-adapter.service" /etc/systemd/system/company-ai-adapter.service
    chmod 644 /etc/systemd/system/company-ai-adapter.service
    systemctl daemon-reload
    systemctl enable --now company-ai-adapter.service
    systemctl restart company-ai-adapter.service

    python3 - /etc/tatareka-ai-klaim/connector.ini "$TOKEN" "$REGION" "$KODE_TARIF" <<'PY'
import configparser, os, sys
conf_path, tok, reg, kode = sys.argv[1:5]
cp = configparser.ConfigParser(inline_comment_prefixes=(";",))
cp.read(conf_path, encoding="utf-8")
if not cp.has_section("service"):
    cp.add_section("service")
cp.set("service", "url", "http://127.0.0.1:8787")
cp.set("service", "api_key", tok)
cp.set("service", "extra_headers", "")
if reg or kode:
    if not cp.has_section("rs"):
        cp.add_section("rs")
    if reg:
        cp.set("rs", "eklaim_region", reg)
    if kode:
        cp.set("rs", "eklaim_kode_tarif", kode)
tmp = conf_path + ".tmp"
with open(tmp, "w", encoding="utf-8") as f:
    cp.write(f)
os.chmod(tmp, 0o600)
os.replace(tmp, conf_path)
PY
else
    echo "  -> Mode tatareka: connector.ini dibiarkan memakai endpoint resmi Tatareka."
fi

echo "== [4/6] Konfigurasi tatareka-bpjs-monitoring =="
if [ "$ENABLE_MONITORING" = "yes" ] && [ -f /etc/tatareka-bpjs-monitoring/monitoring.ini ]; then
    sed -i 's/^\s*refresh\s*=.*/refresh = on/' /etc/tatareka-bpjs-monitoring/monitoring.ini
fi

echo "== [5/6] Patch Database SIMGOS2 (properti_config 700001 & hak akses) =="
mysql < "$BUNDLE_DIR/patches/01_enable_hook_properti_config.sql"
if [ -n "$PILOT_USER" ]; then
    sed "s/__PILOT_LOGIN__/$PILOT_USER/g" "$BUNDLE_DIR/patches/02_restrict_access_pilot_user.sql.tmpl" | mysql
    echo "  -> Hak akses 909801/909803/909804 dibatasi hanya untuk user pilot: $PILOT_USER"
fi

[ -d "$WS_CACHE" ] && rm -rf "${WS_CACHE:?}"/*
rm -f /var/lib/simgos-ai-coding/rs-auto.json

echo "== [6/6] Verifikasi akhir =="
/opt/simgos-ai-coding/setup.sh status || true
echo "Backup tersimpan di: $BACKUP_DIR"
echo "Selesai. Silakan logout dan login ulang di SIMGOS untuk memuat AiCoding.js."
