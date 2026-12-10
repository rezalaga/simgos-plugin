# Plugin Grup Tarif Perusahaan (`tarif-korporat`)

Plugin independen SIMGoS2 (*Zero Core Modification*) untuk pengelolaan grup tarif perusahaan dan asuransi non-BPJS/non-Umum.

## Fitur Utama
- **Master Grup Tarif & Kontrak PKS**: Mapping penjamin non-BPJS/non-Umum, periode PKS, jatuh tempo, NPWP, pembulatan, biaya admin, dan materai otomatis.
- **Master Tindakan, Diskon, Margin & Paket**: Aturan diskon/margin per kategori atau override per tindakan & kelas, pemisahan beban komponen (Sarana/Pelayanan/Proporsional), serta approval berjenjang untuk diskon > 20%.
- **Verifikasi Berkas & Guarantee Letter (GL)**: Checklist kelengkapan berkas penagihan serta pengaturan plafon dan persentase tanggungan (split billing ekses pasien).
- **Invoice, Nota Kredit & Pelunasan**: Generate batch invoice dari `pembayaran.tagihan`, status workflow (`DRAFT`, `TERBIT`, `SEBAGIAN`, `LUNAS`, `DISPUTE`, `BATAL`), nota kredit koreksi, pelunasan piutang, dan cetak invoice.
- **Laporan & Export CSV**: Aging piutang perusahaan (0-30, 31-60, 61-90, >90 hari) dan analisa selisih tarif RS vs Korporat.

## ID Modul (`aplikasi.modules`)
- `905001` : GRUP TARIF PERUSAHAAN (Menu Home)
- `90500101` : MASTER GRUP TARIF & PKS (Menu Master)
- `90500102` : MASTER TINDAKAN, PAKET & MARGIN
- `90500103` : APPROVAL TARIF & DISKON KHUSUS
- `90500104` : INVOICE & PENAGIHAN PERUSAHAAN
- `90500105` : VERIFIKASI BERKAS, GL & PELUNASAN
- `90500106` : LAPORAN PIUTANG, AGING & ANALISA TARIF

## Build & Instalasi RPM
```bash
bash build_rpm.sh
rpm -Uvh --replacepkgs dist/simgos-plugin-tarif-korporat-1.0.0-1.*.noarch.rpm
```
