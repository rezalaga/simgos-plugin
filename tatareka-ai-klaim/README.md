# Bundle Plugin Tatareka AI Klaim + Adapter AI Mandiri (SIMGoS2)

Bundle ini mengumpulkan paket RPM resmi **Tatareka AI Klaim** beserta seluruh patch dan penyesuaian yang telah diuji di server produksi agar mudah dipasang ulang di server SIMGoS2 lainnya.

---

## 1. Struktur Bundle

```text
tatareka-ai-klaim/
├── rpm/
│   ├── tatareka-release-1.0-2.noarch.rpm                 # Repo & GPG key Tatareka
│   ├── tatareka-bpjs-monitoring-1.0.0-26112801.noarch.rpm # Dependensi wajib (scheduler status BPJS 01.00 WIB)
│   └── tatareka-ai-klaim-1.1.0-26120104.noarch.rpm       # Konektor UI/API/Worker/Sandbox SIMGOS2
├── patches/
│   ├── 01_enable_hook_properti_config.sql                # Mengaktifkan hook properti_config ID 700001
│   ├── 02_restrict_access_pilot_user.sql.tmpl            # Opsional: batasi hak akses 909801/909803/909804 ke 1 user pilot
│   ├── connector.ini.example                             # Template connector.ini (endpoint lokal + override region/kode tarif)
│   └── monitoring.ini.example                            # Template monitoring.ini (refresh = on/off)
├── adapter/
│   ├── config.py, common.py, server.py                   # Adapter HTTP loopback (:8787) kompatibel protokol connector.py
│   ├── rules_engine.py                                   # Mode tanpa LLM (validasi mrconso + berkas + sandbox E-Klaim)
│   ├── gemini_engine.py                                  # Mode Gemini REST API v1beta (thoughtSignature & role:user safe)
│   ├── openai_engine.py                                  # Mode OpenAI-compatible (/v1/chat/completions)
│   ├── adapter.env.example                               # Template API key & model (bebas secret)
│   └── company-ai-adapter.service                        # Unit systemd adapter
├── skill/
│   ├── SKILL.md                                          # Prompt & aturan koding JKN (PMK 26/2021, ICS iDRG, BA Kesepakatan)
│   └── references/README.md                              # Panduan pengisian knowledge base RS
├── install.sh                                            # Installer idempotent (backup otomatis + deteksi region/tarif)
├── rollback.sh                                           # Pemulihan dari backup
└── CHANGELOG.md                                          # Rangkuman penyesuaian sebelum & sesudah
```

---

## 2. Rangkuman Penyesuaian (Sebelum & Sesudah)

1. **Sebelum Adapter Mandiri (Penyesuaian Hook, Hak Akses, & Deteksi Tarif):**
   - **Aktivasi Hook (`aplikasi.properti_config` ID `700001`):** diubah dari `enabled: false` menjadi `{"enabled": true, "package": "AiCoding"}` agar `AiCoding.js` termuat saat login dan layar **Master > AI Klaim** (`SimgosAi.Settings`) tidak menampilkan pesan *"sedang dalam pengembangan atau belum terpasang"*.
   - **Pembatasan Pilot User (`909801`, `909803`, `909804`):** saat upgrade dari rilis lama, SIMGOS memberi hak `909801` ke seluruh pemegang `GROUPING` dan `909803` ke grup admin. Disediakan opsi `--pilot-user <LOGIN>` untuk membatasi hak aktif sementara selama uji coba.
   - **Fix Auto-Detect Region & Kode Tarif:** pada `local.php` SIMGOS yang masih menyimpan entri placeholder `non spesifik => [KODE TARIF RS]`, `rsdetect.py` gagal mendeteksi kode tarif. Installer otomatis membaca `inacbg.tipe_inacbg` aktif dan mengisinya eksplisit di `[rs]` (`eklaim_region` & `eklaim_kode_tarif`).

2. **Sesudah Integrasi Adapter AI Mandiri (Tanpa Ubah Core SIMGOS):**
   - **Adapter Multi-Mode Loopback (`127.0.0.1:8787`):** menggantikan ketergantungan ke endpoint Tatareka/indoRouter dengan tetap memakai mekanisme de-identifikator (`Deid`), 5 tool lokal (`tools.py`), sandbox E-Klaim (`sandbox.py`), dan `apply.py` bawaan RPM.
   - **Skill & Normalisasi UI v2:** `SKILL.md` + `common.py` menjamin `view.v = 1`, penggabungan `grouper: "both"` jika iDRG/INA-CBG identik, label `change` (`tetap`/`baru`/`hapus`), dan pencegahan duplikasi tarif *Setelah Terapkan* ke tabel *Bisa naik*.

---

## 3. Cara Instalasi di Server SIMGoS2 Lain

### Mode A — Dengan Adapter AI Mandiri (Default)
```bash
cd tatareka-ai-klaim
sudo bash install.sh --pilot-user laga --enable-monitoring-refresh
```
Lalu atur mode LLM pada `/etc/company-ai-coding/adapter.env` (`rule_only` berjalan langsung tanpa API key; isi `OPENAI_API_KEY`/`OPENAI_BASE_URL` atau `GEMINI_API_KEY` untuk mengaktifkan LLM):
```bash
sudo nano /etc/company-ai-coding/adapter.env
sudo systemctl restart company-ai-adapter.service
sudo /opt/simgos-ai-coding/setup.sh status
```

### Mode B — Menggunakan Layanan Resmi Tatareka / indoRouter
```bash
cd tatareka-ai-klaim
sudo bash install.sh --mode tatareka
sudo /opt/simgos-ai-coding/setup.sh key
```

### Rollback
```bash
sudo bash rollback.sh
```
