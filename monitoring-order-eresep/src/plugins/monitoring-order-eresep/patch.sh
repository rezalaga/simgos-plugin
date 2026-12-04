#!/usr/bin/sh
set -e

PLUGIN_DIR="$(cd "$(dirname "$0")" && pwd)"
SQL_FILE="$PLUGIN_DIR/1/0/0/26120400/01_modul_monitoring_order_eresep.sql"

PASS="S!MRSGos2"
if [ -f /var/tmp/simgos2/db/pass.new ]; then
    PASS=$(cat /var/tmp/simgos2/db/pass.new)
fi

MY_CNF="/var/tmp/my_moe_plugin.cnf"
trap 'rm -f "$MY_CNF"' EXIT

cat > "$MY_CNF" <<-EOF
[client]
host=127.0.0.1
port=3306
user=simgos
password=S!MGos2@kemkes.go.id
EOF

if ! mysql --defaults-extra-file="$MY_CNF" < "$PLUGIN_DIR/test.sql" 2>/dev/null | grep -q "OK"; then
    cat > "$MY_CNF" <<-EOF
[client]
host=127.0.0.1
port=3306
user=root
password=$PASS
EOF
    if ! mysql --defaults-extra-file="$MY_CNF" < "$PLUGIN_DIR/test.sql" 2>/dev/null | grep -q "OK"; then
        echo "[WARNING] Koneksi database otomatis gagal. Jalankan manual: mysql -u root -p < $SQL_FILE"
        exit 0
    fi
fi

echo "Menjalankan migrasi SQL plugin monitoring-order-eresep..."
mysql --defaults-extra-file="$MY_CNF" < "$SQL_FILE"
echo "Migrasi SQL selesai."
