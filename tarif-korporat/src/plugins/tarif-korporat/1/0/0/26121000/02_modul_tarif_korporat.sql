-- Registrasi Modul Plugin Grup Tarif Perusahaan (ID 905001 - 90500106) & Hak Akses GPAM
-- Idempotent: aman dijalankan berulang kali

INSERT INTO aplikasi.modules
    (ID, NAMA, LEVEL, DESKRIPSI, STATUS, CLASS, CONFIG, ICON_CLS, HAVE_CHILD, MENU_HOME, MENU_MASTER, PACKAGE_NAME, INTERNAL_PACKAGE, CRUD, C, R, U, D, IDX)
VALUES
    ('905001',   'GRUP TARIF PERUSAHAAN',                 2, 'Grup Tarif Perusahaan & Invoice Korporat', 1, 'tarif.korporat.Workspace', '{}', 'fas fa-building', 1, 1, 0, 'tarif-korporat', 1, 0, 0, 0, 0, 0, 95),
    ('90500101', 'MASTER GRUP TARIF & PKS',               3, 'Master Grup Tarif, Mapping Penjamin & Kontrak PKS', 1, 'tarif.korporat.Workspace', '{"activeTab": 0}', 'fas fa-file-contract', 0, 0, 1, 'tarif-korporat', 1, 1, 1, 1, 1, 1, 1),
    ('90500102', 'MASTER TINDAKAN, PAKET & MARGIN',       3, 'Aturan Diskon, Margin & Override Tindakan per Grup', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 1, 1, 1, 1, 1, 2),
    ('90500103', 'APPROVAL TARIF & DISKON KHUSUS',        3, 'Approval Perubahan Tarif & Diskon Khusus Korporat', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 0, 0, 0, 0, 0, 3),
    ('90500104', 'INVOICE & PENAGIHAN PERUSAHAAN',        3, 'Pembuatan, Penerbitan & Nota Kredit Invoice Perusahaan', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 1, 1, 1, 1, 0, 4),
    ('90500105', 'VERIFIKASI BERKAS, GL & PELUNASAN',     3, 'Checklist Berkas GL & Pelunasan Piutang Perusahaan', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 1, 1, 1, 1, 0, 5),
    ('90500106', 'LAPORAN PIUTANG, AGING & ANALISA TARIF',3, 'Laporan Rekap Invoice, Aging Piutang & Analisa Selisih Tarif', 1, NULL, NULL, NULL, 0, 0, 0, NULL, 1, 0, 0, 1, 0, 0, 6)
ON DUPLICATE KEY UPDATE
    NAMA = VALUES(NAMA),
    LEVEL = VALUES(LEVEL),
    DESKRIPSI = VALUES(DESKRIPSI),
    STATUS = VALUES(STATUS),
    CLASS = VALUES(CLASS),
    CONFIG = VALUES(CONFIG),
    ICON_CLS = VALUES(ICON_CLS),
    HAVE_CHILD = VALUES(HAVE_CHILD),
    MENU_HOME = VALUES(MENU_HOME),
    MENU_MASTER = VALUES(MENU_MASTER),
    PACKAGE_NAME = VALUES(PACKAGE_NAME);

INSERT INTO aplikasi.group_pengguna_akses_module (GROUP_PENGGUNA, MODUL, STATUS)
SELECT 1, m.ID, 1
FROM aplikasi.modules m
WHERE m.ID IN ('905001', '90500101', '90500102', '90500103', '90500104', '90500105', '90500106')
  AND NOT EXISTS (
      SELECT 1 FROM aplikasi.group_pengguna_akses_module g
      WHERE g.GROUP_PENGGUNA = 1 AND g.MODUL = m.ID
  );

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
   AND gpam.MODUL IN ('905001', '90500101', '90500102', '90500103', '90500104', '90500105', '90500106')
   AND gpam.STATUS = 1
WHERE NOT EXISTS (
    SELECT 1 FROM aplikasi.pengguna_akses pa2
    WHERE pa2.PENGGUNA = u.PENGGUNA AND pa2.GROUP_PENGGUNA_AKSES_MODULE = gpam.ID
);
