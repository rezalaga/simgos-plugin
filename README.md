# SIMGoS2 Plugin Repository

Kumpulan plugin dan modul ekstensi mandiri (*Zero Core Modification*) untuk Sistem Informasi Manajemen Rumah Sakit Generasi Open Source (SIMGoS2).

Repository ini disinkronkan ke:
- **GitHub**: https://github.com/rezalaga/simgos-plugin.git
- **GitLab**: https://dev.marthafriska.com/simgos/plugin/simgos-plugin

## Daftar Plugin:
1. **audit-rekam-medis**: Modul Audit Kelengkapan & Kualitas Rekam Medis Elektronik (RME) dengan kalkulasi persentase kelengkapan, deteksi data anomali, fast-lane direct editing, serta installer paket RPM (`simpel-audit-rekam-medis-1.0.0-26111800.x86_64.rpm`).
2. **monitoring-order-eresep**: Modul Monitoring Order E-Resep di menu Monitoring (ID modul `900001` beserta hak akses GPAM `90000101`–`90000103`) untuk orderan belum diterima, belum final, dan belum diserahkan (telaah akhir), dilengkapi aksi Final & Batal (terpilih maupun keseluruhan) serta paket RPM (`simgos-plugin-monitoring-order-eresep-1.0.0-1.el9.noarch.rpm`).
3. **tatareka-ai-klaim**: Bundle lengkap plugin Tatareka AI Klaim (`tatareka-ai-klaim`, `tatareka-bpjs-monitoring`, `tatareka-release`) beserta seluruh patch SIMGOS2, `SKILL.md` koding iDRG/INA-CBG, adapter lokal multi-mode (`rule_only` / `gemini` / `openai`), serta skrip `install.sh` dan `rollback.sh` siap pakai untuk server lain.
4. **icliptron**: Paket RPM resmi plugin `icliptron` (`simpel-icliptron-2.0.2-26120600.x86_64.rpm`).
5. **tarif-korporat**: Plugin Grup Tarif Perusahaan & Invoice Korporat untuk pasien non-BPJS/non-Umum (ID modul `905001`–`90500106`, schema terisolasi `tarif_korporat`, serta paket RPM `simgos-plugin-tarif-korporat-1.0.0-1.*.noarch.rpm`).
