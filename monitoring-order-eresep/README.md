# Plugin Monitoring Order E-Resep (SIMGoS2 RPM)

## Deskripsi
Plugin independen untuk memantau order e-resep pada menu **Monitoring** tanpa memodifikasi file core SIMGoS2:
- Menampilkan order e-resep dengan 3 status:
  1. **Belum Diterima** (`order_resep.STATUS = 1`, belum ada kunjungan farmasi)
  2. **Belum Final** (`order_resep.STATUS = 2`, `kunjungan.STATUS = 1`)
  3. **Belum Diserahkan** (`kunjungan.STATUS = 2`, belum ada `layanan.telaah_awal_resep` `JENIS = 2`)
- Kolom: Status, Waktu Order, Lama Tunggu, DPJP Order, Asal Order, Depo Tujuan, No. Order/NOPEN, Pasien (RM & Nama), Penjamin, Keterangan/Alergi.
- Aksi **Final Terpilih / Final Semua** (untuk status Belum Diterima & Belum Final) dan **Batal Terpilih / Batal Semua** (dengan wajib alasan pembatalan).

## ID Modul & Hak Akses GPAM (Blok 900 Ribuan)
- `900001`: `MONITORING ORDER E-RESEP` (muncul di bawah node **PLUGINS (90)** pada GPAM dan otomatis masuk menu **Monitoring**)
- `90000101`: `FINALISASI ORDER E-RESEP`
- `90000102`: `PEMBATALAN ORDER E-RESEP`
- `90000103`: `EXPORT MONITORING E-RESEP`

## Cara Install di Server Lain
```bash
sudo dnf install -y ./simgos-plugin-monitoring-order-eresep-1.0.0-1.el9.noarch.rpm
```
*(Atau `sudo rpm -Uvh simgos-plugin-monitoring-order-eresep-1.0.0-1.el9.noarch.rpm`)*

Jika koneksi database otomatis menggunakan kredensial berbeda, jalankan SQL secara manual:
```bash
mysql -u root -p < /var/www/html/production/plugins/monitoring-order-eresep/1/0/0/26120400/01_modul_monitoring_order_eresep.sql
```
