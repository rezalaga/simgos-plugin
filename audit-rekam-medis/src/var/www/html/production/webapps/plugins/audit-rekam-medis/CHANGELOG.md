# Changelog Plugin Audit Rekam Medis Elektronik (RME) SIMGoS2

## [1.0.0-27010208] - 2027-01-02
### Changed
- Mengecualikan kunjungan hasil konsul (`pendaftaran.konsul`) dari daftar pasien audit di semua filter pelayanan tanpa memengaruhi kunjungan mutasi Rawat Inap.

## [1.0.0-27010207] - 2027-01-02
### Fixed
- Resume Medis kini langsung berstatus Lengkap apabila sudah di-TTE oleh DPJP di `laporan.request_report` (`C_RESUME_TTE_DPJP > 0`), meskipun form `medicalrecord.resume` belum tersimpan terpisah.

## [1.0.0-27010206] - 2027-01-02
### Changed
- Resume Medis kini berstatus Lengkap hanya jika sudah dibuat (`medicalrecord.resume`) dan sudah di-TTE oleh DPJP kunjungan di `laporan.request_report` (`DOCUMENT_DIRECTORY_ID = 2`, `STATUS = 2`, `TTD_OLEH` sesuai NIP DPJP). Jika sudah dibuat tetapi belum di-TTE DPJP, status menjadi Perlu Ditinjau dan mencatat anomali.

## [1.0.0-27010205] - 2027-01-02
### Fixed
- Mewajibkan seluruh catatan CPPT aktif (`STATUS = 1`) pada kunjungan memiliki `VERIFIKASI != 0` agar berstatus Lengkap (menghapus pengecualian `TENAGA_MEDIS = DPJP` dan mencegah CPPT yang belum diverifikasi lolos menjadi Lengkap).

## [1.0.0-27010204] - 2027-01-02
### Changed
- Menghilangkan badge status SLA dan `IHS OK` pada kolom `Pasien` di tabel Daftar Pasien Audit sebelah kiri agar tampilan baris lebih ringkas (status SLA dan IHS tetap ditampilkan di header detail kanan, KPI card atas, dan filter).

## [1.0.0-27010203] - 2027-01-02
### Added
- Menambahkan komponen audit wajib `Rencana Tindakan` (`RENCANA_TERAPI` dari `medicalrecord.rencana_terapi`) sehingga 5 komponen wajib DPJP (Anamnesis, Hasil Pemeriksaan, Diagnosis, Rencana Tindakan, Resume Medis) tercakup penuh.
### Changed
- Evaluasi `PATUH` SLA kini memisahkan kelengkapan 5 komponen inti DPJP dari komponen non-DPJP, memvalidasi ketepatan waktu `enc.sendDate` terhadap `k.KELUAR` (`Kirim Lewat (+Xj)` jika melewati `24j`/`48j`), serta menampilkan penyebab spesifik pada badge lewat SLA (`RME & IHS`, `RME DPJP`, atau `Belum IHS`).

## [1.0.0-27010202] - 2027-01-02
### Changed
- Menampilkan badge keterangan SLA SATUSEHAT (`Patuh SLA`, `Sisa Xj`, `Lewat SLA (+Xj)`, `Belum Pulang`) dan penanda `IHS OK` di bawah informasi RM tiap pasien pada tabel Daftar Pasien Audit kiri.

## [1.0.0-27010201] - 2027-01-02
### Added
- Monitoring SLA Pengiriman RME SATUSEHAT (`1x24 jam` setelah pulang untuk Rawat Jalan/IGD/HD, `2x24 jam` setelah pulang untuk Rawat Inap) yang mensyaratkan kelengkapan RME `100%` (0 anomali) dan Encounter ID SATUSEHAT (`kemkes-ihs.encounter`).
- KPI Card ke-5 `LEWAT SLA SATUSEHAT` pada dashboard atas beserta jumlah Patuh SLA dan Belum Terkirim IHS.
- Filter baru `Lewat SLA SATUSEHAT` (`LEWAT_SLA`) dan `Belum Terkirim IHS` (`BELUM_IHS`) pada dropdown Status Audit.
- Indikator badge status IHS & SLA pada header detail pasien serta penanda `SLA!` di daftar pasien kiri untuk kasus lewat batas waktu.

## [1.0.0-26123102] - 2026-12-31
### Added
- Mengaktifkan evaluasi CPPT untuk IGD (`CPPT IGD`) dan Rawat Jalan (`CPPT Rajal`) selain Rawat Inap.
- Menambahkan checklist `ASKEP` (Asuhan Keperawatan) beserta deteksi status menunggu verifikasi (`STATUS = 1`).
- Memperluas checklist `EDUKASI` untuk semua jenis pelayanan (`edukasi_pasien_keluarga`, `edukasi_emergency`, `edukasi_end_of_life`).
- Menambahkan checklist kondisional `PENUNJANG` (order Lab/Rad hingga final hasil), `RESEP` (order e-resep hingga telaah akhir diserahkan), `INFORMED_CONSENT` (persetujuan tindakan dokter / transfusi), dan `OKSIGEN` (pemakaian O2 dari `layanan.o2`).

## [1.0.0-26123101] - 2026-12-31
### Changed
- Mengecilkan ukuran font input & label toolbar filter ke `11.5px` (tombol `12px`), tinggi `32px`, padding `4px 8px`, serta lebar trigger `24px` agar teks tanggal, dropdown, dan pencarian terbaca utuh tanpa terpotong.

## [1.0.0-26123011] - 2026-12-30
### Fixed
- Memperbaiki warna baris terpilih pada grid Daftar Pasien Audit dengan latar biru lembut (`#dbeafe`) beserta garis aksen kiri biru (`#2563eb`) agar kontras dan tidak tertimpa aturan `.arm-workspace .x-grid-item`.

## [1.0.0-26123010] - 2026-12-30
### Changed
- Menggabungkan Kartu Ringkasan Pasien dan Strip Status Verifikasi menjadi 1 blok ringkas pada panel detail kanan (`audit-detail-compact-card`) serta meringkas kotak anomali agar hemat ruang vertikal.
- Memisahkan panel detail menjadi header freeze (`#detail-header-fixed`) dan daftar checklist dokumen scrollable (`#detail-scroll-container`) sehingga profil pasien dan tombol aksi verifikasi tetap terlihat saat men-scroll daftar dokumen.

## [1.0.0-26123009] - 2026-12-30
### Removed
- Menghilangkan ribbon hero (`sgherobar` / `.arm-hero`) pada bagian atas workspace Audit Rekam Medis untuk memperluas area kerja vertikal, dengan tetap mempertahankan tema baru `arm-workspace`, tombol pill, input membulat, `sgikon`, dan `sgk-chipst`.

## [1.0.0-26123008] - 2026-12-30
### Fixed
- Melengkapi struktur `REFERENSI.PENDAFTARAN.REFERENSI.PASIEN` (`NORM`, `NAMA`, `UMUR`, `JENIS_KELAMIN`), `TUJUAN`, dan `JENIS_KUNJUNGAN` pada model `data.model.Kunjungan` di `openFastLaneEdit` untuk mencegah `TypeError: Cannot read properties of undefined (reading 'PASIEN')` saat membuka form Penilaian.

## [1.0.0-26123007] - 2026-12-30
### Removed
- Menghilangkan badge `VRM` dan `Klaim` pada kolom `Kunjungan & Ruang` di tabel Daftar Pasien Audit kiri agar baris lebih ringkas dan tidak melebar/boros (status tetap tampil lengkap pada strip detail di panel kanan).

## [1.0.0-26123006] - 2026-12-30
### Fixed
- Memperbaiki double border pada input form dengan memindahkan border membulat (`border-radius: 10px`) ke `.x-form-trigger-wrap-default` dan menghilangkan border dalam `.x-form-text-wrap-default` agar persis seperti SIMGoS tema baru.
- Menyeragamkan tombol pill putih bersih dengan teks gelap dan ikon SVG `sgikon` berwarna aksen, serta merapikan lebar toolbar agar seluruh filter muat dalam 1 baris tanpa overflow.

## [1.0.0-26123005] - 2026-12-30
### Fixed
- Penyeragaman gaya input form (`datefield`, `combobox`, `textfield`) pada toolbar dengan sudut membulat (`border-radius: 8px`), tinggi `34px`, dan focus ring biru sesuai model SIMGoS baru.
- Perbaikan simetri teks & ikon tombol pill dengan meniadakan pembatasan `max-width: calc(100% - 16px)` bawaan tema Triton dan meratakan container tombol secara flex.

## [1.0.0-26123004] - 2026-12-30
### Changed
- Desain ulang seluruh tombol toolbar (`Tampilkan`, `Reset`, `Export CSV`) serta tombol aksi detail (`Tandai Selesai & Lengkap`, `Ubah Status`, `Buka Dokumen`, `Koreksi Form`, `Lengkapi Form`) menjadi gaya pill membulat (`border-radius: 9999px`) dengan warna lembut dan ikon SVG `sgikon` sesuai tampilan SIMGoS baru.
- Penyesuaian lebar filter toolbar dan aktivasi `enableOverflow: true` agar tombol `Export CSV` tidak terpotong di sisi kanan.

## [1.0.0-26123003] - 2026-12-30
### Added
- Menambahkan checklist `PENILAIAN` ("Penilaian") pada Audit Rekam Medis mengikuti pola `ANAMNESIS` (`JENIS_KUNJUNGAN = ALL`, bobot 10, target Fast-Lane `rekammedis-penilaian-workspace`).
- Pengecekan `C_PENILAIAN` di `Service.php` membaca keberadaan data aktif (`STATUS != 0`) pada seluruh tabel `medicalrecord.penilaian_*` berdasarkan `KUNJUNGAN`.

## [1.0.0-26123002] - 2026-12-30
### Fixed
- Mengganti sumber pengecekan dokumen Triase (`C_TRIAGE`) di `Service.php` (`loadAuditData` dan `getDetail`) dari `medicalrecord.triage_ats` (`STATUS = 1`) menjadi `medicalrecord.triage` (`STATUS != 0`) sesuai tabel aktif SIMGoS2.

## [1.0.0-26123001] - 2026-12-30
### Added
- Menambahkan 2 opsi filter baru pada dropdown Jenis Pelayanan: `IGD (Rawat Jalan)` (`2_RAJAL`) dan `IGD (Lanjut Rawat Inap)` (`2_RANAP`), serta memperjelas label `Gawat Darurat (IGD - Semua)` (`2`).
- Deteksi `IGD (Lanjut Rawat Inap)` di backend menggunakan kombinasi `layanan.pasien_pulang.CARA = 8`, pendaftaran lanjutan ke rawat inap (`pendaftaran.tujuan_pasien.PENDAFTARAN_MASUK_NOMOR`), dan mutasi rawat inap. Pasien IGD yang belum dipulangkan otomatis masuk ke `IGD (Rawat Jalan)`.

## [1.0.0-26111822] - 2026-12-10
### Added
- Penerapan dual-mode `sgkit` (`HeroBar`, `Aksi`) dan `sgikon` SVG (`auditrekammedis.Sgkit`) seperti pada plugin `tarif-korporat` dan `monitoring-order-eresep`, tanpa `sgchipstatus` badge pada header hero.
- Penyematan CSS token Tema Baru (`arm-workspace`) untuk konsistensi tampilan toolbar, tombol, header panel, dan tabel.
- Integrasi `Sgkit.badge()` dan `Sgkit.ikon()` pada badge status Verifikasi RM, Kelengkapan Berkas Klaim, serta peringatan anomali di grid pasien dan strip status detail.

## [1.0.0-26111821] - 2026-11-20
### Changed
- Merapikan tata letak informasi profil pasien pada kartu ringkasan detail menjadi format Grid Simetris 2 Baris × 3 Kolom yang seimbang dan proporsional.
- Menata metadata pasien dengan susunan terstruktur:
  - Baris 1: No. RM, No. Registrasi, Ruangan.
  - Baris 2: No. Kunjungan, DPJP, Tanggal Masuk/Keluar.
- Memberikan ruang horizontal yang cukup lebar pada kolom Kunjungan dan DPJP sehingga nomor kunjungan 17 digit dan nama DPJP beserta gelar tidak terpotong atau wrap sembarangan.
- Mempercantik badge identitas jenis kelamin, umur, dan jenis layanan dengan model rounded pill halus (`border-radius: 9999px`).

## [1.0.0-26111820] - 2026-11-20
### Fixed
- Menghilangkan pemaksaan ukuran kotak 32px dan background transparan pada tombol kontrol window header (x-tool maximize dan close) di jendela modal Fast-Lane RME untuk mencegah tabrakan/tumpang tindih (overlap), serta mengembalikan jarak dan tampilan bersih standar SIMGoS.

## [1.0.0-26111819] - 2026-11-20
### Removed
- Menghilangkan kolom Kepatuhan pada tabel Daftar Pasien Audit di jendela kiri untuk mencegah redundansi informasi dengan kartu detail kanan.
### Changed
- Mengalokasikan sisa ruang tabel kiri sepenuhnya ke kolom DPJP (flex: 1) sehingga nama lengkap dokter dan gelar spesialis tidak terpotong.
- Menambahkan badge peringatan anomali ringkas di samping nama pasien apabila ditemukan catatan ketidaksesuaian rekam medis.

## [1.0.0-26111818] - 2026-11-20
### Removed
- Menghilangkan bilah toolbar atas (tbar) pada panel detail yang memuat teks nama/RM pasien dan tombol duplikat (Tandai Selesai, Update Status, Anomali) untuk mengeliminasi dobel menu dan memperluas area kerja vertikal dokumen RME.

## [1.0.0-26111817] - 2026-11-20
### Added
- Tata letak 2 jendela (Master-Detail Split View) dengan pembagian layar:
  - Panel Kiri (Master): Daftar pasien audit ringkas (Pasien, Kunjungan & Ruang, DPJP, Progress Bar Kepatuhan & Badge Anomali) dengan splitter yang dapat di-resize dan dilipat (collapsible).
  - Panel Kanan (Detail): Penampil detail komprehensif pasien terpilih berisi:
    1. Kartu Ringkasan Pasien (Identitas, RM, Reg, Kunjungan, Ruangan, DPJP, Tanggal, dan Skor Kepatuhan RME).
    2. Bilah Interaktif Status & Aksi Verifikasi Cepat (Status Verifikasi RM, Kelengkapan Berkas, tombol "Tandai Selesai & Lengkap", dan "Ubah Status").
    3. Kotak Peringatan Anomali Klinis (menampilkan rincian anomali dan panduan tindak lanjut jika terdeteksi anomali pada pasien).
    4. Checklist Dokumen Rekam Medis Elektronik Vertikal: Rincian status per dokumen (Resume Medis, Diagnosa ICD-10, Anamnesis, TTV, CPPT, Triase, Operasi, SSC, General Consent, Edukasi) lengkap dengan tombol langsung "Buka Dokumen / Koreksi / Lengkapi Form" (Fast-Lane Editor).
- Fitur auto-select baris pertama pada saat data selesai dimuat dan re-selection otomatis pasien aktif setelah jendela editor ditutup.

## [1.0.0-26111816] - 2026-11-18
### Removed
- Menghilangkan banner header statis pada bagian atas modul Audit Rekam Medis untuk memberikan ruang vertikal yang lebih luas bagi tabel data pasien dan metrik KPI.

## [1.0.0-26111815] - 2026-11-18
### Added
- Integrasi pembaruan status Verifikasi RM (inacbg.grouping) dan Kelengkapan Berkas (berkas_klaim.kelengkapan) langsung dari modul Audit Rekam Medis.
- Tampilan badge indikator Verifikasi RM dan Kelengkapan Berkas di kolom Kunjungan & Ruangan pada grid audit.
- Dialog aksi cepat 'Update Status Verifikasi & Berkas Klaim' dari tombol baris grid maupun saat mengklik badge.
- Bilah aksi verifikasi dan tombol cepat 'Tandai Selesai & Lengkap' pada bottom toolbar modal editor berkas RME.
- Endpoint REST API PUT/POST pada webservice Audit Kelengkapan untuk sinkronisasi otomatis status verifikasi dan berkas ke tabel inacbg dan berkas_klaim.

## [1.0.0-26111814] - 2026-11-18
### Changed
- Menghilangkan tombol ekstra 'Tutup' pada bilah header jendela modal Deteksi Anomali Rekam Medis, menyisakan tombol kontrol standar window (close) di header dan tombol navigasi di footer.

## [1.0.0-26111813] - 2026-11-18
### Changed
- Menghilangkan tombol ekstra 'Tutup Form' pada bilah header modal editor berkas RME, menyisakan tombol kontrol standar window (maximize & close).

## [1.0.0-26111812] - 2026-11-18
### Changed
- Penyesuaian ukuran icon tab header audit RME menjadi 20px (proporsional dan berwarna biru rekam medis) yang terisolasi khusus pada elemen `.x-tab-icon-el.fa-clipboard-check` tanpa mengganggu struktur/layout ukuran tab ExtJS.

## [1.0.0-26111811] - 2026-11-18
### Changed & Fixed
- Mengembalikan ukuran tab header Audit RME ke ukuran standar bawaan ExtJS/SIMpel (menghapus CSS paksaan tab yang menyebabkan tab melebar hingga 100%).
- Menghilangkan keterangan teks jenis kunjungan `(Hemodialisa)` pada kolom grid Kunjungan & Ruangan untuk pasien Hemodialisis sehingga hanya menampilkan nama ruangan secara bersih.

## [1.0.0-26111810] - 2026-11-18
### Changed & Fixed
- Penyesuaian jenis kunjungan Hemodialisa: label kunjungan diset secara khusus menjadi 'Hemodialisa' (bukan 'Penunjang' dan bukan 'Rawat Jalan') dengan tetap mempertahankan dropdown filter Hemodialisa (HD).
- Penataan posisi tombol close tab (tanda silang `×`) pada sudut kanan atas header tab (`position: absolute; top: 2px; right: 3px;`) agar rapi, sejajar, dan tidak turun ke bawah judul/icon tab.

## [1.0.0-26111809] - 2026-11-18
### Fixed
- Menghilangkan teks "Tutup tab" yang bocor/tampil pada tab header modul Audit Rekam Medis melalui sanitasi text node DOM, `closeText: ""`, dan isolasi styling font/pseudo-elemen ikon FontAwesome.

## [1.0.0-26111808] - 2026-11-18
### Fixed
- Perbaikan filter status kunjungan & pendaftaran (`k.STATUS != 0` dan `p.STATUS != 0`) agar mencakup pasien aktif maupun yang sudah selesai diperiksa dokter (`STATUS = 2`), mencegah data kosong saat memfilter poli atau tanggal lampau.
- Penambahan kapabilitas *dual-matching* pada filter ruangan (ID dan Deskripsi nama ruangan) untuk menjamin akurasi pemilihan poli dan bangsal ranap.

## [1.0.0-26111807] - 2026-11-18
### Changed & Fixed
- Peningkatan tampilan tab header: pembesaran icon tab audit RME menjadi 21px, opacity penuh, warna biru tegas, dan tombol close tab proporsional.
- Perubahan label dokumen 'Triase (ATS)' menjadi 'Triase' pada seluruh rules klinis, indikator chip, dan deteksi anomali IGD.
- Penambahan filter dinamis Poliklinik (Rawat Jalan) dan Ruangan Rawat Inap (Ranap) yang adaptif terhadap pilihan Jenis Pelayanan.
- Pembersihan teks 'Fast-Lane Edit' pada header kolom dan judul modal editor berkas RME.
- Perbaikan payload referensi Kunjungan pada modal editor untuk mencegah error 414 Request-URI Too Large pada riwayat catatan medis.
- Filter default eksklusi kunjungan penunjang (Farmasi, Lab, Radiologi) dari dashboard audit RME.

## [1.0.0-26111800] - 2026-11-18
### Added
- Inisiasi awal plugin Audit Kelengkapan & Kualitas Rekam Medis Elektronik (RME).
- Backend REST Service `/auditrekammedis/kelengkapan` untuk audit kunjungan real-time.
- Perhitungan dinamis persentase kelengkapan rekam medis per pasien.
- Engine deteksi anomali klinis & administratif (resume belum terisi pada pasien final, koding ICD-10 kosong, ketiadaan CPPT DPJP pada rawat inap > 24 jam, tindakan operasi tanpa laporan/safety checklist).
- Frontend ExtJS SIMpel package `audit-rekam-medis.js` dengan grid interaktif, filter multi-dimensi, ringkasan metrik statistik, dan Fast-Lane Modal Direct Edit.
- Skrip migrasi database dan registrasi modul `9035` di menu aplikasi SIMGoS.
