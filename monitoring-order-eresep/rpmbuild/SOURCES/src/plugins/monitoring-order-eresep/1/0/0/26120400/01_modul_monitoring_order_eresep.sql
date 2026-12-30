-- Registrasi Modul Monitoring Order E-Resep (ID 900 ribuan) & Hak Akses GPAM
-- Idempotent: aman dijalankan berulang kali

INSERT INTO aplikasi.modules
    (ID, NAMA, LEVEL, DESKRIPSI, STATUS, CLASS, CONFIG, ICON_CLS, HAVE_CHILD, MENU_HOME, MENU_MASTER, PACKAGE_NAME, INTERNAL_PACKAGE, CRUD, C, R, U, D, IDX)
VALUES
    ('900001', 'MONITORING ORDER E-RESEP', 2, 'Order E-Resep', 1, 'monitoring.ordereresep.Workspace', '{"isMonitoring": true}', 'fas fa-prescription-bottle-alt', 1, 0, 0, 'monitoring-order-eresep', 1, 0, 0, 0, 0, 0, 99),
    ('90000101', 'FINALISASI ORDER E-RESEP', 3, 'Finalisasi Order E-Resep (Terpilih & Semua)', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 0, 0, 0, 0, 0, 1),
    ('90000102', 'PEMBATALAN ORDER E-RESEP', 3, 'Pembatalan Order E-Resep (Terpilih & Semua)', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 0, 0, 0, 0, 0, 2),
    ('90000103', 'EXPORT MONITORING E-RESEP', 3, 'Export CSV Monitoring Order E-Resep', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 0, 0, 0, 0, 0, 3)
ON DUPLICATE KEY UPDATE
    NAMA = VALUES(NAMA),
    LEVEL = VALUES(LEVEL),
    DESKRIPSI = VALUES(DESKRIPSI),
    STATUS = VALUES(STATUS),
    CLASS = VALUES(CLASS),
    CONFIG = VALUES(CONFIG),
    ICON_CLS = VALUES(ICON_CLS),
    HAVE_CHILD = VALUES(HAVE_CHILD),
    PACKAGE_NAME = VALUES(PACKAGE_NAME);

-- Pastikan group Administrator (ID = 1) otomatis mendapat akses awal jika belum ada
INSERT INTO aplikasi.group_pengguna_akses_module (GROUP_PENGGUNA, MODUL, STATUS)
SELECT 1, m.ID, 1
FROM aplikasi.modules m
WHERE m.ID IN ('900001', '90000101', '90000102', '90000103')
  AND NOT EXISTS (
      SELECT 1 FROM aplikasi.group_pengguna_akses_module g
      WHERE g.GROUP_PENGGUNA = 1 AND g.MODUL = m.ID
  );

-- Sinkronkan ke aplikasi.pengguna_akses untuk seluruh user Admin SIMRS (GROUP_PENGGUNA = 1) yang aktif
INSERT INTO aplikasi.pengguna_akses (PENGGUNA, GROUP_PENGGUNA_AKSES_MODULE, STATUS)
SELECT DISTINCT u.PENGGUNA, gpam.ID, 1
FROM (
    SELECT DISTINCT pa.PENGGUNA
    FROM aplikasi.pengguna_akses pa
    INNER JOIN aplikasi.group_pengguna_akses_module g0 ON g0.ID = pa.GROUP_PENGGUNA_AKSES_MODULE
    WHERE g0.GROUP_PENGGUNA = 1 AND pa.STATUS = 1 AND g0.STATUS = 1
) u
INNER JOIN aplikasi.group_pengguna_akses_module gpam
    ON gpam.GROUP_PENGGUNA = 1
   AND gpam.MODUL IN ('900001', '90000101', '90000102', '90000103')
   AND gpam.STATUS = 1
WHERE NOT EXISTS (
    SELECT 1 FROM aplikasi.pengguna_akses pa2
    WHERE pa2.PENGGUNA = u.PENGGUNA AND pa2.GROUP_PENGGUNA_AKSES_MODULE = gpam.ID
);
