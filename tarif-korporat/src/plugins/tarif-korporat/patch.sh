#!/usr/bin/sh
set -e

PLUGIN_DIR="$(cd "$(dirname "$0")" && pwd)"
SQL_SCHEMA="$PLUGIN_DIR/1/0/0/26121000/01_schema_tarif_korporat.sql"
SQL_MODUL="$PLUGIN_DIR/1/0/0/26121000/02_modul_tarif_korporat.sql"

PASS="S!MRSGos2"
if [ -f /var/tmp/simgos2/db/pass.new ]; then
    PASS=$(cat /var/tmp/simgos2/db/pass.new)
fi

MY_ROOT_CNF="/var/tmp/my_tk_root.cnf"
MY_SIMGOS_CNF="/var/tmp/my_tk_simgos.cnf"
trap 'rm -f "$MY_ROOT_CNF" "$MY_SIMGOS_CNF"' EXIT

cat > "$MY_ROOT_CNF" <<-EOF
[client]
host=127.0.0.1
port=3306
user=root
password=$PASS
EOF

cat > "$MY_SIMGOS_CNF" <<-EOF
[client]
host=127.0.0.1
port=3306
user=simgos
password=S!MGos2@kemkes.go.id
EOF

if mysql --no-defaults -u root -e "SELECT 1;" >/dev/null 2>&1; then
    echo "Menjalankan migrasi schema & modul plugin tarif-korporat (root socket)..."
    mysql --no-defaults -u root < "$SQL_SCHEMA"
    mysql --no-defaults -u root < "$SQL_MODUL"
elif mysql --defaults-file="$MY_ROOT_CNF" -e "SELECT 1;" >/dev/null 2>&1; then
    echo "Menjalankan migrasi schema & modul plugin tarif-korporat (root TCP)..."
    mysql --defaults-file="$MY_ROOT_CNF" < "$SQL_SCHEMA"
    mysql --defaults-file="$MY_ROOT_CNF" < "$SQL_MODUL"
else
    echo "[INFO] Koneksi root otomatis tidak tersedia; mendaftarkan modul via user simgos..."
    if mysql --defaults-file="$MY_SIMGOS_CNF" < "$SQL_MODUL" 2>/dev/null; then
        echo "[OK] Modul 905001-90500106 berhasil didaftarkan."
    fi
    if ! mysql --defaults-file="$MY_SIMGOS_CNF" -e "SHOW TABLES FROM tarif_korporat;" >/dev/null 2>&1; then
        echo "[WARNING] Schema database tarif_korporat belum dibuat. Jalankan manual sebagai root DB:"
        echo "  mysql -u root -p < $SQL_SCHEMA"
    fi
fi
