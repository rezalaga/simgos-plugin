# Changelog Bundle Tatareka AI Klaim

## [1.1.0-26120104+bundle.1] - 2026-12-05
### Penyesuaian Sebelum Integrasi Adapter
- Menambahkan paket dependensi wajib `tatareka-bpjs-monitoring-1.0.0-26112801.noarch.rpm` bersama `tatareka-ai-klaim-1.1.0-26120104.noarch.rpm` dan `tatareka-release-1.0-2.noarch.rpm`.
- Menambahkan patch `01_enable_hook_properti_config.sql` untuk mengaktifkan `aplikasi.properti_config` ID `700001` (`enabled: true`).
- Menambahkan template `02_restrict_access_pilot_user.sql.tmpl` untuk isolasi uji coba hak akses (`909801`, `909803`, `909804`) per user pilot.
- Menambahkan deteksi otomatis `eklaim_region` & `eklaim_kode_tarif` dari `inacbg.tipe_inacbg` di `install.sh` untuk mengatasi kegagalan `rsdetect.py` akibat entri `[KODE TARIF RS]` pada `local.php`.

### Penyesuaian Sesudah Integrasi Adapter Mandiri
- Menambahkan adapter loopback (`http://127.0.0.1:8787`) dengan 3 mode: `rule_only` (tanpa LLM), `gemini` (Gemini REST v1beta), dan `openai` (OpenAI-compatible `/v1/chat/completions`).
- Menambahkan `skill/SKILL.md` untuk kaidah koding JKN (PMK 26/2021, ICS iDRG, BA Kesepakatan Kemenkes–BPJS).
- Menambahkan normalisasi `view.v = 1`, penggabungan `grouper = "both"`, validasi nilai `change` (`tetap`/`baru`/`hapus`), dan filter duplikasi tabel *Bisa naik* di `common.py` & `rules_engine.py`.
