<?php
namespace AuditRekamMedis\V1\Rest\AuditKelengkapan;

use DBService\DatabaseService;
use Laminas\Db\Sql\TableIdentifier;
use DBService\Service as DBService;
use PDO;

class Service extends DBService
{
    private $adapter;

    public function __construct()
    {
        $this->adapter = DatabaseService::get('SIMpel')->getAdapter();
    }

    /**
     * Memuat daftar aturan checklist audit dari tabel konfigurasi
     */
    public function getAuditRules()
    {
        $sql = "SELECT * FROM `medicalrecord`.`audit_rme_rule` WHERE `STATUS` = 1 ORDER BY `BOBOT` DESC";
        try {
            $stmt = $this->adapter->query($sql);
            $results = $stmt->execute();
            $rules = [];
            foreach ($results as $row) {
                $rules[$row['ID']] = $row;
            }
            if (!empty($rules)) {
                return $rules;
            }
        } catch (\Exception $e) {
            // Fallback default rules jika tabel belum tersedia
        }

        return [
            'RESUME' => ['ID' => 'RESUME', 'NAMA' => 'Resume Medis', 'BOBOT' => 20, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-resume-workspace'],
            'DIAGNOSA' => ['ID' => 'DIAGNOSA', 'NAMA' => 'Diagnosa ICD-10', 'BOBOT' => 15, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'diagnosa-workspace'],
            'ANAMNESIS' => ['ID' => 'ANAMNESIS', 'NAMA' => 'Anamnesis', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-anamnesis-workspace'],
            'TTV' => ['ID' => 'TTV', 'NAMA' => 'Tanda Vital', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-pemerikasaan-umum-tandavital-workspace'],
            'PENILAIAN' => ['ID' => 'PENILAIAN', 'NAMA' => 'Penilaian', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-penilaian-workspace'],
            'CPPT' => ['ID' => 'CPPT', 'NAMA' => 'CPPT DPJP', 'BOBOT' => 15, 'JENIS_KUNJUNGAN' => '1,2,3', 'TARGET_XTYPE' => 'rekammedis-cppt-workspace'],
            'ASKEP' => ['ID' => 'ASKEP', 'NAMA' => 'Asuhan Keperawatan', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-keperawatan-asuhan-workspace'],
            'TRIAGE' => ['ID' => 'TRIAGE', 'NAMA' => 'Triase', 'BOBOT' => 15, 'JENIS_KUNJUNGAN' => '2', 'TARGET_XTYPE' => 'rekammedis-triage-workspace'],
            'PENUNJANG' => ['ID' => 'PENUNJANG', 'NAMA' => 'Penunjang (Lab/Rad)', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_ORDER_PENUNJANG', 'TARGET_XTYPE' => 'order-lab-workspace'],
            'RESEP' => ['ID' => 'RESEP', 'NAMA' => 'Resep (Order & Serah)', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_ORDER_RESEP', 'TARGET_XTYPE' => 'order-resep-workspace'],
            'OPERASI' => ['ID' => 'OPERASI', 'NAMA' => 'Laporan Operasi', 'BOBOT' => 15, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_SURGERY', 'TARGET_XTYPE' => 'laporan-operasi-workspace'],
            'SSC' => ['ID' => 'SSC', 'NAMA' => 'Surgical Safety Checklist', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_SURGERY', 'TARGET_XTYPE' => 'laporan-operasi-workspace'],
            'GENERAL_CONSENT' => ['ID' => 'GENERAL_CONSENT', 'NAMA' => 'General Consent', 'BOBOT' => 5, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-uploaddocument-workspace'],
            'INFORMED_CONSENT' => ['ID' => 'INFORMED_CONSENT', 'NAMA' => 'Informed Consent', 'BOBOT' => 10, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_SURGERY', 'TARGET_XTYPE' => 'rekammedis-perencanaan-persetujuandokter-workspace'],
            'EDUKASI' => ['ID' => 'EDUKASI', 'NAMA' => 'Edukasi Pasien', 'BOBOT' => 5, 'JENIS_KUNJUNGAN' => 'ALL', 'TARGET_XTYPE' => 'rekammedis-anamnesis-edukasi-workspace'],
            'OKSIGEN' => ['ID' => 'OKSIGEN', 'NAMA' => 'Pemakaian Oksigen', 'BOBOT' => 5, 'JENIS_KUNJUNGAN' => 'ALL', 'TRIGGER_CONDITION' => 'HAS_O2', 'TARGET_XTYPE' => 'pemakaian-o2-workspace'],
            'REKONSILIASI_OBAT' => ['ID' => 'REKONSILIASI_OBAT', 'NAMA' => 'Rekonsiliasi Obat', 'BOBOT' => 5, 'JENIS_KUNJUNGAN' => '3', 'TRIGGER_CONDITION' => 'IS_FINAL', 'TARGET_XTYPE' => 'rekammedis-rekonsiliasiobat-admisi-form'],
        ];
    }

    /**
     * Memuat data audit seluruh kunjungan pasien berdasarkan filter
     */
    public function loadAuditData($params = [])
    {
        $tglAwal = isset($params['tanggal_awal']) && !empty($params['tanggal_awal']) ? $params['tanggal_awal'] : date('Y-m-d 00:00:00');
        $tglAkhir = isset($params['tanggal_akhir']) && !empty($params['tanggal_akhir']) ? $params['tanggal_akhir'] : date('Y-m-d 23:59:59');
        $jenisKunjungan = isset($params['jenis_kunjungan']) ? $params['jenis_kunjungan'] : 'ALL';
        $ruangan = isset($params['ruangan']) ? $params['ruangan'] : '';
        $statusFilter = isset($params['status_filter']) ? $params['status_filter'] : 'ALL';
        $dpjp = isset($params['dpjp']) ? trim($params['dpjp']) : '';
        $querySearch = isset($params['query']) ? trim($params['query']) : '';
        
        $start = isset($params['start']) ? (int) $params['start'] : 0;
        $limit = isset($params['limit']) ? (int) $params['limit'] : 25;
        if ($limit <= 0) $limit = 25;

        // Normalisasi format datetime
        if (strlen($tglAwal) == 10) $tglAwal .= ' 00:00:00';
        if (strlen($tglAkhir) == 10) $tglAkhir .= ' 23:59:59';

        $whereClauses = [
            "k.STATUS != 0",
            "k.MASUK >= '$tglAwal'",
            "k.MASUK <= '$tglAkhir'",
            "(k.REF IS NULL OR NOT EXISTS (SELECT 1 FROM `pendaftaran`.`konsul` kon WHERE kon.NOMOR = k.REF))"
        ];

        $igdLanjutRanapExpr = "(
            EXISTS (SELECT 1 FROM `layanan`.`pasien_pulang` pp WHERE pp.KUNJUNGAN = k.NOMOR AND pp.STATUS != 0 AND pp.CARA = 8)
            OR EXISTS (SELECT 1 FROM `pendaftaran`.`tujuan_pasien` tp2 JOIN `master`.`ruangan` r2 ON r2.ID = tp2.RUANGAN WHERE tp2.PENDAFTARAN_MASUK_NOMOR = k.NOPEN AND tp2.STATUS != 0 AND r2.JENIS_KUNJUNGAN = 3)
            OR EXISTS (SELECT 1 FROM `pendaftaran`.`mutasi` m2 JOIN `master`.`ruangan` r3 ON r3.ID = m2.TUJUAN WHERE m2.KUNJUNGAN = k.NOMOR AND m2.STATUS != 0 AND r3.JENIS_KUNJUNGAN = 3)
        )";

        if ($jenisKunjungan === '2_RAJAL') {
            $whereClauses[] = "r.JENIS_KUNJUNGAN = 2";
            $whereClauses[] = "NOT $igdLanjutRanapExpr";
        } elseif ($jenisKunjungan === '2_RANAP') {
            $whereClauses[] = "r.JENIS_KUNJUNGAN = 2";
            $whereClauses[] = $igdLanjutRanapExpr;
        } elseif ($jenisKunjungan !== 'ALL' && $jenisKunjungan !== '') {
            $jkVal = (int) $jenisKunjungan;
            $whereClauses[] = "r.JENIS_KUNJUNGAN = $jkVal";
        } else {
            // Batasi hanya pelayanan klinis utama (Rawat Jalan, IGD, Ranap, HD)
            // Mengecualikan kunjungan order penunjang (Farmasi, Lab, Radiologi, PA, dll)
            $whereClauses[] = "r.JENIS_KUNJUNGAN IN (1, 2, 3, 7)";
        }

        $targetRuangan = null;
        if (!empty($ruangan) && $ruangan !== 'ALL') {
            $targetRuangan = $ruangan;
        } elseif (!empty($params['poli']) && $params['poli'] !== 'ALL') {
            $targetRuangan = $params['poli'];
        } elseif (!empty($params['ruangan_ranap']) && $params['ruangan_ranap'] !== 'ALL') {
            $targetRuangan = $params['ruangan_ranap'];
        }

        if (!empty($targetRuangan)) {
            $cleanRuangan = addslashes($targetRuangan);
            if (is_numeric($cleanRuangan)) {
                $whereClauses[] = "k.RUANGAN = '$cleanRuangan'";
            } else {
                $whereClauses[] = "(k.RUANGAN = '$cleanRuangan' OR r.DESKRIPSI LIKE '%$cleanRuangan%')";
            }
        }

        if (!empty($dpjp) && $dpjp !== 'ALL' && $dpjp !== '0') {
            if (is_numeric($dpjp)) {
                $cleanDpjp = (int) $dpjp;
                $whereClauses[] = "(COALESCE(NULLIF(k.DPJP, 0), tp.DOKTER) = $cleanDpjp)";
            } else {
                $cleanDpjp = addslashes($dpjp);
                $whereClauses[] = "peg.NAMA LIKE '%$cleanDpjp%'";
            }
        }

        if (!empty($querySearch)) {
            $cleanQ = addslashes($querySearch);
            $whereClauses[] = "(p.NORM LIKE '%$cleanQ%' OR pas.NAMA LIKE '%$cleanQ%' OR k.NOPEN LIKE '%$cleanQ%' OR peg.NAMA LIKE '%$cleanQ%')";
        }

        $whereSql = implode(' AND ', $whereClauses);

        // Kueri utama menghitung status keberadaan berkas RME
        $sql = "
            SELECT 
                k.NOMOR AS KUNJUNGAN,
                k.NOPEN,
                p.NORM,
                pas.NAMA AS NAMA_PASIEN,
                pas.TANGGAL_LAHIR,
                pas.JENIS_KELAMIN,
                TIMESTAMPDIFF(YEAR, pas.TANGGAL_LAHIR, CURDATE()) AS UMUR,
                k.RUANGAN,
                IFNULL(r.DESKRIPSI, '-') AS NAMA_RUANGAN,
                r.JENIS_KUNJUNGAN,
                k.MASUK,
                k.KELUAR,
                k.STATUS AS STATUS_KUNJUNGAN,
                k.FINAL_HASIL,
                COALESCE(NULLIF(k.DPJP, 0), tp.DOKTER) AS DPJP,
                IFNULL(NULLIF(TRIM(CONCAT_WS(' ', NULLIF(TRIM(peg.GELAR_DEPAN), ''), peg.NAMA, NULLIF(TRIM(peg.GELAR_BELAKANG), ''))), ''), '-') AS NAMA_DPJP,
                TIMESTAMPDIFF(HOUR, k.MASUK, IFNULL(k.KELUAR, NOW())) AS DURASI_RAWAT_JAM,
                IFNULL(bk.STATUS, 1) AS STATUS_KELENGKAPAN_BERKAS,
                IFNULL(CAST(JSON_UNQUOTE(JSON_EXTRACT(grp.DATA, '$.verifikasiRM')) AS UNSIGNED), 0) AS STATUS_VERIFIKASI_RM,
                enc.id AS IHS_ENCOUNTER_ID,
                enc.sendDate AS IHS_SEND_DATE,
                TIMESTAMPDIFF(HOUR, k.KELUAR, NOW()) AS JAM_SEJAK_KELUAR,
                TIMESTAMPDIFF(HOUR, k.KELUAR, enc.sendDate) AS JAM_KIRIM_IHS,
                -- Pengecekan Dokumen
                (SELECT COUNT(*) FROM `medicalrecord`.`resume` res WHERE res.NOPEN = k.NOPEN AND res.STATUS = 1) AS C_RESUME,
                (SELECT COUNT(*) FROM `laporan`.`request_report` rr JOIN `aplikasi`.`pengguna` pg ON pg.ID = rr.TTD_OLEH WHERE rr.DOCUMENT_DIRECTORY_ID = 2 AND rr.REF_ID = k.NOPEN AND rr.STATUS = 2 AND rr.TTD_OLEH IS NOT NULL AND rr.TTD_OLEH != 0 AND pg.NIP = dok.NIP) AS C_RESUME_TTE_DPJP,
                (SELECT COUNT(*) FROM `medicalrecord`.`diagnosa` diag WHERE diag.NOPEN = k.NOPEN AND diag.STATUS = 1) AS C_DIAGNOSA,
                (SELECT COUNT(*) FROM `medicalrecord`.`diagnosa` diag WHERE diag.NOPEN = k.NOPEN AND diag.STATUS = 1 AND diag.KODE != '-' AND diag.KODE != '') AS C_DIAGNOSA_ICD,
                (SELECT COUNT(*) FROM `medicalrecord`.`anamnesis` anam WHERE anam.KUNJUNGAN = k.NOMOR AND anam.STATUS = 1) AS C_ANAMNESIS,
                (SELECT COUNT(*) FROM `medicalrecord`.`tanda_vital` ttv WHERE ttv.KUNJUNGAN = k.NOMOR AND ttv.STATUS = 1) AS C_TTV,
                (SELECT COUNT(*) FROM `medicalrecord`.`rencana_terapi` rt WHERE rt.KUNJUNGAN = k.NOMOR AND rt.STATUS != 0) AS C_RENCANA_TERAPI,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_fisik` pf WHERE pf.KUNJUNGAN = k.NOMOR AND pf.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_nyeri` pn WHERE pn.KUNJUNGAN = k.NOMOR AND pn.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_morse` psm WHERE psm.KUNJUNGAN = k.NOMOR AND psm.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_humpty_dumpty` pshd WHERE pshd.KUNJUNGAN = k.NOMOR AND pshd.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_getup_and_go` pgug WHERE pgug.KUNJUNGAN = k.NOMOR AND pgug.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_epfra` pep WHERE pep.KUNJUNGAN = k.NOMOR AND pep.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_dekubitus` pdek WHERE pdek.KUNJUNGAN = k.NOMOR AND pdek.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_barthel_index` pbi WHERE pbi.KUNJUNGAN = k.NOMOR AND pbi.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_barthel_index_modifikasi` pbim WHERE pbim.KUNJUNGAN = k.NOMOR AND pbim.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_ballance_cairan` pbc WHERE pbc.KUNJUNGAN = k.NOMOR AND pbc.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_munro` psmu WHERE psmu.KUNJUNGAN = k.NOMOR AND psmu.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_grace_risk_skor` pgrs WHERE pgrs.KUNJUNGAN = k.NOMOR AND pgrs.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_killip_class` pkc WHERE pkc.KUNJUNGAN = k.NOMOR AND pkc.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_tumor` ptum WHERE ptum.KUNJUNGAN = k.NOMOR AND ptum.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_PENILAIAN,
                (SELECT COUNT(*) FROM `medicalrecord`.`cppt` cppt WHERE cppt.KUNJUNGAN = k.NOMOR AND cppt.STATUS = 1) AS C_CPPT,
                (SELECT COUNT(*) FROM `medicalrecord`.`cppt` cppt WHERE cppt.KUNJUNGAN = k.NOMOR AND cppt.STATUS = 1 AND (cppt.VERIFIKASI IS NULL OR cppt.VERIFIKASI = 0)) AS C_CPPT_UNVERIF,
                (SELECT COUNT(*) FROM `medicalrecord`.`triage` tri WHERE (tri.KUNJUNGAN = k.NOMOR OR tri.NOPEN = k.NOPEN) AND tri.STATUS != 0) AS C_TRIAGE,
                (SELECT COUNT(*) FROM `medicalrecord`.`operasi` op WHERE op.KUNJUNGAN = k.NOMOR AND op.STATUS = 1) AS C_OPERASI,
                (SELECT COUNT(*) FROM `medicalrecord`.`surgical_safety_checklist_signin` ssc WHERE ssc.KUNJUNGAN = k.NOMOR AND ssc.STATUS = 1) AS C_SSC,
                (SELECT COUNT(*) FROM `medicalrecord`.`general_consent` gc WHERE (gc.NOPEN = k.NOPEN OR gc.NORM = p.NORM) AND gc.STATUS = 1) AS C_GC,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`persetujuan_tindakan_dokter` ptd WHERE ptd.KUNJUNGAN = k.NOMOR AND ptd.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`persetujuan_pemberian_transfusi_darah` ptd2 WHERE ptd2.KUNJUNGAN = k.NOMOR AND ptd2.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_PTD,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_pasien_keluarga` edu WHERE edu.KUNJUNGAN = k.NOMOR AND edu.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_emergency` edue WHERE edue.KUNJUNGAN = k.NOMOR AND edue.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_end_of_life` edul WHERE edul.KUNJUNGAN = k.NOMOR AND edul.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_EDUKASI,
                (SELECT COUNT(*) FROM `medicalrecord`.`asuhan_keperawatan` ak WHERE ak.KUNJUNGAN = k.NOMOR AND ak.STATUS = 2) AS C_ASKEP_VERIF,
                (SELECT COUNT(*) FROM `medicalrecord`.`asuhan_keperawatan` ak WHERE ak.KUNJUNGAN = k.NOMOR AND ak.STATUS = 1) AS C_ASKEP_WAIT,
                ((SELECT COUNT(*) FROM `layanan`.`order_lab` ol WHERE ol.KUNJUNGAN = k.NOMOR AND ol.STATUS != 0) + (SELECT COUNT(*) FROM `layanan`.`order_rad` orad WHERE orad.KUNJUNGAN = k.NOMOR AND orad.STATUS != 0)) AS C_PENUNJANG_TOTAL,
                ((SELECT COUNT(*) FROM `layanan`.`order_lab` ol LEFT JOIN `pendaftaran`.`kunjungan` kl ON kl.REF = ol.NOMOR AND kl.STATUS != 0 WHERE ol.KUNJUNGAN = k.NOMOR AND ol.STATUS != 0 AND (ol.STATUS = 1 OR kl.NOMOR IS NULL OR kl.STATUS = 1)) + (SELECT COUNT(*) FROM `layanan`.`order_rad` orad LEFT JOIN `pendaftaran`.`kunjungan` kr ON kr.REF = orad.NOMOR AND kr.STATUS != 0 WHERE orad.KUNJUNGAN = k.NOMOR AND orad.STATUS != 0 AND (orad.STATUS = 1 OR kr.NOMOR IS NULL OR kr.STATUS = 1))) AS C_PENUNJANG_PENDING,
                (SELECT COUNT(*) FROM `layanan`.`order_resep` ores WHERE ores.KUNJUNGAN = k.NOMOR AND ores.STATUS NOT IN (0, 3)) AS C_RESEP_TOTAL,
                (SELECT COUNT(*) FROM `layanan`.`order_resep` ores LEFT JOIN `pendaftaran`.`kunjungan` kf ON kf.REF = ores.NOMOR AND kf.STATUS != 0 LEFT JOIN `layanan`.`telaah_awal_resep` ta ON ta.RESEP = kf.NOMOR AND ta.JENIS = 2 AND ta.STATUS = 1 WHERE ores.KUNJUNGAN = k.NOMOR AND ores.STATUS NOT IN (0, 3) AND (ores.STATUS = 1 OR kf.NOMOR IS NULL OR kf.STATUS = 1 OR ta.RESEP IS NULL)) AS C_RESEP_PENDING,
                (SELECT COUNT(*) FROM `layanan`.`o2` o2 WHERE o2.KUNJUNGAN = k.NOMOR AND o2.STATUS != 0) AS C_O2_TOTAL,
                (SELECT COUNT(*) FROM `layanan`.`o2` o2 WHERE o2.KUNJUNGAN = k.NOMOR AND o2.STATUS != 0 AND o2.LEPAS IS NULL) AS C_O2_OPEN,
                (SELECT COUNT(*) FROM `medicalrecord`.`rekonsiliasi_discharge` rk WHERE (rk.PENDAFTARAN = k.NOPEN OR rk.KUNJUNGAN = k.NOMOR) AND rk.STATUS = 1) AS C_REKONSILIASI
            FROM `pendaftaran`.`kunjungan` k
            JOIN `pendaftaran`.`pendaftaran` p ON p.NOMOR = k.NOPEN AND p.STATUS != 0
            JOIN `master`.`pasien` pas ON pas.NORM = p.NORM
            LEFT JOIN `pendaftaran`.`tujuan_pasien` tp ON tp.NOPEN = k.NOPEN AND tp.STATUS != 0
            LEFT JOIN `master`.`ruangan` r ON r.ID = k.RUANGAN
            LEFT JOIN `master`.`dokter` dok ON dok.ID = COALESCE(NULLIF(k.DPJP, 0), tp.DOKTER)
            LEFT JOIN `master`.`pegawai` peg ON peg.NIP = dok.NIP
            LEFT JOIN `berkas_klaim`.`kelengkapan` bk ON bk.NOPEN = k.NOPEN
            LEFT JOIN `inacbg`.`grouping` grp ON grp.NOPEN = k.NOPEN
            LEFT JOIN `kemkes-ihs`.`encounter` enc ON enc.refId = k.NOPEN
            WHERE $whereSql
            ORDER BY k.MASUK DESC
        ";

        $stmt = $this->adapter->query($sql);
        $rawRecords = $stmt->execute();

        $rules = $this->getAuditRules();
        $processedList = [];

        $totalPasien = 0;
        $totalPersentase = 0;
        $countLengkap = 0;
        $countAnomali = 0;
        $countLewatSla = 0;
        $countPatuhSla = 0;
        $countBelumIhs = 0;

        foreach ($rawRecords as $row) {
            $evaluated = $this->evaluatePatientAudit($row, $rules);

            // Filter status jika dipilih di frontend
            if ($statusFilter === 'LENGKAP' && ($evaluated['PERSENTASE'] < 100 || $evaluated['JUMLAH_ANOMALI'] > 0)) {
                continue;
            }
            if ($statusFilter === 'BELUM_LENGKAP' && $evaluated['PERSENTASE'] >= 100) {
                continue;
            }
            if ($statusFilter === 'ANOMALI' && $evaluated['JUMLAH_ANOMALI'] == 0) {
                continue;
            }
            if ($statusFilter === 'LEWAT_SLA' && $evaluated['SLA_STATUS'] !== 'LEWAT_SLA') {
                continue;
            }
            if ($statusFilter === 'BELUM_IHS' && $evaluated['IHS_TERKIRIM'] == 1) {
                continue;
            }

            $totalPasien++;
            $totalPersentase += $evaluated['PERSENTASE'];
            if ($evaluated['PERSENTASE'] >= 100 && $evaluated['JUMLAH_ANOMALI'] == 0) {
                $countLengkap++;
            }
            if ($evaluated['JUMLAH_ANOMALI'] > 0) {
                $countAnomali++;
            }
            if ($evaluated['SLA_STATUS'] === 'LEWAT_SLA') {
                $countLewatSla++;
            } elseif ($evaluated['SLA_STATUS'] === 'PATUH') {
                $countPatuhSla++;
            }
            if ($evaluated['IHS_TERKIRIM'] == 0) {
                $countBelumIhs++;
            }

            $processedList[] = $evaluated;
        }

        // Paging manual atas filtered collection
        $pagedData = array_slice($processedList, $start, $limit);
        $avgPersentase = $totalPasien > 0 ? round($totalPersentase / $totalPasien, 1) : 0;

        return [
            'total' => $totalPasien,
            'data' => $pagedData,
            'summary' => [
                'total_pasien' => $totalPasien,
                'rata_persentase' => $avgPersentase,
                'jumlah_lengkap' => $countLengkap,
                'jumlah_anomali' => $countAnomali,
                'jumlah_belum_lengkap' => ($totalPasien - $countLengkap),
                'jumlah_lewat_sla' => $countLewatSla,
                'jumlah_patuh_sla' => $countPatuhSla,
                'jumlah_belum_ihs' => $countBelumIhs
            ]
        ];
    }

    /**
     * Evaluasi kelengkapan berkas dan deteksi anomali untuk 1 baris kunjungan
     */
    private function evaluatePatientAudit($row, $rules)
    {
        $jk = (int) $row['JENIS_KUNJUNGAN']; // 1=Rajal, 2=IGD, 3=Ranap
        $isFinal = (int) $row['FINAL_HASIL'] === 1 || !empty($row['KELUAR']);
        $durasiJam = (int) $row['DURASI_RAWAT_JAM'];
        $hasSurgery = (int) $row['C_OPERASI'] > 0 || (int) $row['C_SSC'] > 0;

        $totalBobotWajib = 0;
        $totalBobotTerisi = 0;
        $docsStatus = [];
        $anomaliList = [];

        // 1. RESUME MEDIS (Lengkap apabila sudah di-TTE oleh DPJP)
        $resumeTerisi = (int) $row['C_RESUME'] > 0;
        $resumeTteDpjp = isset($row['C_RESUME_TTE_DPJP']) && (int) $row['C_RESUME_TTE_DPJP'] > 0;
        $resumeLengkap = $resumeTteDpjp;
        $docsStatus['RESUME'] = [
            'kode' => 'RESUME',
            'nama' => 'Resume Medis',
            'status' => $resumeLengkap ? 1 : ($resumeTerisi ? 2 : 0),
            'xtype' => 'rekammedis-resume-workspace'
        ];
        $totalBobotWajib += 20;
        if ($resumeLengkap) {
            $totalBobotTerisi += 20;
        } elseif ($resumeTerisi) {
            $totalBobotTerisi += 10;
            $anomaliList[] = 'Resume Medis sudah dibuat tetapi belum di-TTE oleh DPJP.';
        } else {
            if ($isFinal) {
                $anomaliList[] = 'Pasien sudah dinyatakan Keluar/Final, tetapi Resume Medis Pulang belum dibuat.';
            }
        }

        // 2. DIAGNOSA ICD-10
        $diagTerisi = (int) $row['C_DIAGNOSA'] > 0;
        $diagIcdTerisi = (int) $row['C_DIAGNOSA_ICD'] > 0;
        $docsStatus['DIAGNOSA'] = [
            'kode' => 'DIAGNOSA',
            'nama' => 'Diagnosa ICD-10',
            'status' => $diagIcdTerisi ? 1 : ($diagTerisi ? 2 : 0), // 2 = ada teks tapi belum ICD
            'xtype' => 'diagnosa-workspace'
        ];
        $totalBobotWajib += 15;
        if ($diagIcdTerisi) {
            $totalBobotTerisi += 15;
        } elseif ($diagTerisi) {
            $totalBobotTerisi += 5;
            $anomaliList[] = 'Diagnosa dokter sudah diisi namun belum di-mapping ke kode ICD-10 resmi.';
        } else {
            if ($isFinal) {
                $anomaliList[] = 'Diagnosa utama pasien masih kosong.';
            }
        }

        // 3. ANAMNESIS
        $anamTerisi = (int) $row['C_ANAMNESIS'] > 0;
        $docsStatus['ANAMNESIS'] = [
            'kode' => 'ANAMNESIS',
            'nama' => 'Anamnesis',
            'status' => $anamTerisi ? 1 : 0,
            'xtype' => 'rekammedis-anamnesis-workspace'
        ];
        $totalBobotWajib += 10;
        if ($anamTerisi) $totalBobotTerisi += 10;

        // 4. TANDA VITAL
        $ttvTerisi = (int) $row['C_TTV'] > 0;
        $docsStatus['TTV'] = [
            'kode' => 'TTV',
            'nama' => 'Tanda Vital',
            'status' => $ttvTerisi ? 1 : 0,
            'xtype' => 'rekammedis-pemerikasaan-umum-tandavital-workspace'
        ];
        $totalBobotWajib += 10;
        if ($ttvTerisi) $totalBobotTerisi += 10;

        // 4b. PENILAIAN (mengikuti pola Anamnesis)
        $penilaianTerisi = (int) $row['C_PENILAIAN'] > 0;
        $docsStatus['PENILAIAN'] = [
            'kode' => 'PENILAIAN',
            'nama' => 'Penilaian',
            'status' => $penilaianTerisi ? 1 : 0,
            'xtype' => 'rekammedis-penilaian-workspace'
        ];
        $totalBobotWajib += 10;
        if ($penilaianTerisi) $totalBobotTerisi += 10;

        // 4c. RENCANA TINDAKAN / TERAPI (Komponen Wajib DPJP)
        $rencanaTerisi = isset($row['C_RENCANA_TERAPI']) && (int) $row['C_RENCANA_TERAPI'] > 0;
        $docsStatus['RENCANA_TERAPI'] = [
            'kode' => 'RENCANA_TERAPI',
            'nama' => 'Rencana Tindakan',
            'status' => $rencanaTerisi ? 1 : 0,
            'xtype' => 'rekammedis-perencanaan-rencanaterapi-workspace'
        ];
        $totalBobotWajib += 10;
        if ($rencanaTerisi) $totalBobotTerisi += 10;

        // 5. CPPT & VERIFIKASI (Rajal, IGD, dan Rawat Inap)
        if ($jk === 1 || $jk === 2 || $jk === 3) {
            $cpptTerisi = (int) $row['C_CPPT'] > 0;
            $cpptUnverif = isset($row['C_CPPT_UNVERIF']) ? (int) $row['C_CPPT_UNVERIF'] : 0;
            $cpptAllVerified = $cpptTerisi && $cpptUnverif === 0;
            $cpptNama = $jk === 1 ? 'CPPT Rajal' : ($jk === 2 ? 'CPPT IGD' : 'CPPT');
            $docsStatus['CPPT'] = [
                'kode' => 'CPPT',
                'nama' => $cpptNama,
                'status' => $cpptAllVerified ? 1 : ($cpptTerisi ? 2 : 0),
                'xtype' => 'rekammedis-cppt-workspace'
            ];
            $totalBobotWajib += 15;
            if ($cpptAllVerified) {
                $totalBobotTerisi += 15;
            } elseif ($cpptTerisi) {
                $totalBobotTerisi += 8;
                $anomaliList[] = 'Terdapat ' . $cpptUnverif . ' ' . $cpptNama . ' yang belum diverifikasi.';
            } else {
                if ($jk === 3 && $durasiJam >= 24) {
                    $anomaliList[] = 'Pasien dirawat inap lebih dari 24 jam tanpa ada CPPT harian DPJP.';
                }
            }
        }

        // 5b. ASUHAN KEPERAWATAN (ASKEP) & STATUS VERIFIKASI
        $askepVerif = isset($row['C_ASKEP_VERIF']) ? (int) $row['C_ASKEP_VERIF'] : 0;
        $askepWait = isset($row['C_ASKEP_WAIT']) ? (int) $row['C_ASKEP_WAIT'] : 0;
        $docsStatus['ASKEP'] = [
            'kode' => 'ASKEP',
            'nama' => $askepWait > 0 && $askepVerif === 0 ? 'Askep (Tunggu Verifikasi)' : 'Asuhan Keperawatan',
            'status' => $askepVerif > 0 ? 1 : ($askepWait > 0 ? 2 : 0),
            'xtype' => 'rekammedis-keperawatan-asuhan-workspace'
        ];
        $totalBobotWajib += 10;
        if ($askepVerif > 0) {
            $totalBobotTerisi += 10;
        } elseif ($askepWait > 0) {
            $totalBobotTerisi += 5;
            $anomaliList[] = 'Terdapat ' . $askepWait . ' Asuhan Keperawatan menunggu verifikasi.';
        }

        // 6. TRIASE (Khusus IGD)
        if ($jk === 2) {
            $triageTerisi = (int) $row['C_TRIAGE'] > 0;
            $docsStatus['TRIAGE'] = [
                'kode' => 'TRIAGE',
                'nama' => 'Triase',
                'status' => $triageTerisi ? 1 : 0,
                'xtype' => 'rekammedis-triage-workspace'
            ];
            $totalBobotWajib += 15;
            if ($triageTerisi) {
                $totalBobotTerisi += 15;
            } else {
                $anomaliList[] = 'Kunjungan Gawat Darurat (IGD) tanpa formulir Triase.';
            }
        }

        // 7. OPERASI & SURGICAL SAFETY CHECKLIST (Jika ada tindakan bedah)
        if ($hasSurgery) {
            $opTerisi = (int) $row['C_OPERASI'] > 0;
            $sscTerisi = (int) $row['C_SSC'] > 0;

            $docsStatus['OPERASI'] = [
                'kode' => 'OPERASI',
                'nama' => 'Lap. Operasi',
                'status' => $opTerisi ? 1 : 0,
                'xtype' => 'laporan-operasi-workspace'
            ];
            $docsStatus['SSC'] = [
                'kode' => 'SSC',
                'nama' => 'Safety Checklist',
                'status' => $sscTerisi ? 1 : 0,
                'xtype' => 'laporan-operasi-workspace'
            ];

            $totalBobotWajib += 20;
            if ($opTerisi) $totalBobotTerisi += 10;
            if ($sscTerisi) $totalBobotTerisi += 10;

            if (!$opTerisi) {
                $anomaliList[] = 'Terdapat riwayat tindakan pembedahan tetapi Laporan Operasi belum diisi.';
            }
            if (!$sscTerisi) {
                $anomaliList[] = 'Tindakan bedah tanpa Surgical Safety Checklist (Sign-in/Timeout/Signout).';
            }
        }

        // 8. GENERAL CONSENT
        $gcTerisi = (int) $row['C_GC'] > 0;
        $docsStatus['GENERAL_CONSENT'] = [
            'kode' => 'GENERAL_CONSENT',
            'nama' => 'General Consent',
            'status' => $gcTerisi ? 1 : 0,
            'xtype' => 'rekammedis-uploaddocument-workspace'
        ];
        $totalBobotWajib += 5;
        if ($gcTerisi) $totalBobotTerisi += 5;

        // 9. EDUKASI TERINTEGRASI (Semua Jenis Pelayanan)
        $eduTerisi = (int) $row['C_EDUKASI'] > 0;
        $docsStatus['EDUKASI'] = [
            'kode' => 'EDUKASI',
            'nama' => 'Edukasi Pasien',
            'status' => $eduTerisi ? 1 : 0,
            'xtype' => 'rekammedis-anamnesis-edukasi-workspace'
        ];
        $totalBobotWajib += 5;
        if ($eduTerisi) $totalBobotTerisi += 5;

        // 10. PENUNJANG (ORDER -> FINAL HASIL, Kondisional bila ada order Lab/Rad)
        $penunjangTotal = isset($row['C_PENUNJANG_TOTAL']) ? (int) $row['C_PENUNJANG_TOTAL'] : 0;
        $penunjangPending = isset($row['C_PENUNJANG_PENDING']) ? (int) $row['C_PENUNJANG_PENDING'] : 0;
        if ($penunjangTotal > 0) {
            $penunjangFinal = $penunjangPending === 0;
            $docsStatus['PENUNJANG'] = [
                'kode' => 'PENUNJANG',
                'nama' => 'Penunjang (Order & Final)',
                'status' => $penunjangFinal ? 1 : 2,
                'xtype' => 'order-lab-workspace'
            ];
            $totalBobotWajib += 10;
            if ($penunjangFinal) {
                $totalBobotTerisi += 10;
            } else {
                $totalBobotTerisi += 5;
                $anomaliList[] = 'Terdapat ' . $penunjangPending . ' order penunjang (Lab/Rad) belum final hasil.';
            }
        }

        // 11. RESEP (ORDER -> DISERAHKAN, Kondisional bila ada order Resep)
        $resepTotal = isset($row['C_RESEP_TOTAL']) ? (int) $row['C_RESEP_TOTAL'] : 0;
        $resepPending = isset($row['C_RESEP_PENDING']) ? (int) $row['C_RESEP_PENDING'] : 0;
        if ($resepTotal > 0) {
            $resepSelesai = $resepPending === 0;
            $docsStatus['RESEP'] = [
                'kode' => 'RESEP',
                'nama' => 'Resep (Order & Serah)',
                'status' => $resepSelesai ? 1 : 2,
                'xtype' => 'order-resep-workspace'
            ];
            $totalBobotWajib += 10;
            if ($resepSelesai) {
                $totalBobotTerisi += 10;
            } else {
                $totalBobotTerisi += 5;
                $anomaliList[] = 'Terdapat ' . $resepPending . ' order resep belum diterima/final/diserahkan.';
            }
        }

        // 12. INFORMED CONSENT (Kondisional bila ada tindakan bedah atau sudah diisi)
        $ptdTerisi = (int) $row['C_PTD'] > 0;
        if ($hasSurgery || $ptdTerisi) {
            $docsStatus['INFORMED_CONSENT'] = [
                'kode' => 'INFORMED_CONSENT',
                'nama' => 'Informed Consent',
                'status' => $ptdTerisi ? 1 : 0,
                'xtype' => 'rekammedis-perencanaan-persetujuandokter-workspace'
            ];
            $totalBobotWajib += 10;
            if ($ptdTerisi) {
                $totalBobotTerisi += 10;
            } else {
                $anomaliList[] = 'Terdapat tindakan pembedahan tetapi Informed Consent belum diisi.';
            }
        }

        // 13. PEMAKAIAN OKSIGEN (Kondisional bila ada pemakaian O2)
        $o2Total = isset($row['C_O2_TOTAL']) ? (int) $row['C_O2_TOTAL'] : 0;
        $o2Open = isset($row['C_O2_OPEN']) ? (int) $row['C_O2_OPEN'] : 0;
        if ($o2Total > 0) {
            $o2BelumLepas = $o2Open > 0 && $isFinal;
            $docsStatus['OKSIGEN'] = [
                'kode' => 'OKSIGEN',
                'nama' => 'Pemakaian Oksigen',
                'status' => $o2BelumLepas ? 2 : 1,
                'xtype' => 'pemakaian-o2-workspace'
            ];
            $totalBobotWajib += 5;
            if ($o2BelumLepas) {
                $totalBobotTerisi += 2;
                $anomaliList[] = 'Pemakaian oksigen masih terbuka (belum dilepas) saat pasien sudah keluar/final.';
            } else {
                $totalBobotTerisi += 5;
            }
        }

        // Kalkulasi Persentase
        $persentase = $totalBobotWajib > 0 ? round(($totalBobotTerisi / $totalBobotWajib) * 100) : 100;
        if ($persentase > 100) $persentase = 100;

        // Evaluasi SLA Pengiriman RME SATUSEHAT & Kewajiban 5 Komponen DPJP
        // (Anamnesis, Hasil Pemeriksaan, Diagnosis, Rencana Tindakan, Resume Medis)
        // 1x24 jam setelah pelayanan selesai untuk Rajal/IGD/HD, 2x24 jam setelah pulang untuk Ranap
        $slaLimitJam = ($jk === 3) ? 48 : 24;
        $sudahKeluar = !empty($row['KELUAR']);
        $jamSejakKeluar = isset($row['JAM_SEJAK_KELUAR']) && $row['JAM_SEJAK_KELUAR'] !== null ? (int) $row['JAM_SEJAK_KELUAR'] : null;
        $jamKirimIhs = isset($row['JAM_KIRIM_IHS']) && $row['JAM_KIRIM_IHS'] !== null ? (int) $row['JAM_KIRIM_IHS'] : null;
        $ihsId = isset($row['IHS_ENCOUNTER_ID']) ? trim((string) $row['IHS_ENCOUNTER_ID']) : '';
        $ihsTerkirim = ($ihsId !== '') ? 1 : 0;
        $pemeriksaanTerisi = ($ttvTerisi || $penilaianTerisi);
        $dpjpRmeLengkap = ($anamTerisi && $pemeriksaanTerisi && $diagIcdTerisi && $rencanaTerisi && $resumeLengkap);

        if ($dpjpRmeLengkap && $ihsTerkirim === 1) {
            if ($sudahKeluar && $jamKirimIhs !== null && $jamKirimIhs > $slaLimitJam) {
                $lewat = $jamKirimIhs - $slaLimitJam;
                $slaStatus = 'LEWAT_SLA';
                $slaLevel = 'danger';
                $slaLabel = 'Kirim Lewat (+' . $lewat . 'j)';
            } else {
                $slaStatus = 'PATUH';
                $slaLevel = 'ok';
                $slaLabel = 'Patuh SLA';
            }
        } elseif (!$sudahKeluar) {
            $slaStatus = 'BELUM_PULANG';
            $slaLevel = 'info';
            $slaLabel = 'Belum Pulang (SLA ' . $slaLimitJam . 'j)';
        } elseif ($jamSejakKeluar !== null && $jamSejakKeluar > $slaLimitJam) {
            $lewat = $jamSejakKeluar - $slaLimitJam;
            $slaStatus = 'LEWAT_SLA';
            $slaLevel = 'danger';
            if (!$dpjpRmeLengkap && $ihsTerkirim === 0) {
                $slaLabel = 'Lewat SLA (+' . $lewat . 'j) • RME & IHS';
            } elseif (!$dpjpRmeLengkap) {
                $slaLabel = 'Lewat SLA (+' . $lewat . 'j) • RME DPJP';
            } else {
                $slaLabel = 'Lewat SLA (+' . $lewat . 'j) • Belum IHS';
            }
        } else {
            $sisa = max(0, $slaLimitJam - (int) $jamSejakKeluar);
            $slaStatus = ($sisa <= 6) ? 'MENDEKATI_SLA' : 'DALAM_SLA';
            $slaLevel = 'warn';
            $slaLabel = 'Sisa ' . $sisa . 'j (Target ' . $slaLimitJam . 'j)';
        }

        return [
            'KUNJUNGAN' => $row['KUNJUNGAN'],
            'NOPEN' => $row['NOPEN'],
            'NORM' => $row['NORM'],
            'NAMA_PASIEN' => $row['NAMA_PASIEN'],
            'JENIS_KELAMIN' => $row['JENIS_KELAMIN'] == 1 ? 'L' : 'P',
            'UMUR' => $row['UMUR'],
            'RUANGAN' => $row['RUANGAN'],
            'NAMA_RUANGAN' => $row['NAMA_RUANGAN'],
            'JENIS_KUNJUNGAN' => $jk,
            'LABEL_JENIS_KUNJUNGAN' => ($jk == 7 || stripos($row['NAMA_RUANGAN'], 'hemodial') !== false) ? 'Hemodialisa' : ($jk == 1 ? 'Rawat Jalan' : ($jk == 2 ? 'IGD' : ($jk == 3 ? 'Rawat Inap' : 'Penunjang'))),
            'MASUK' => $row['MASUK'],
            'KELUAR' => $row['KELUAR'],
            'FINAL_HASIL' => (int) $row['FINAL_HASIL'],
            'STATUS_KUNJUNGAN' => $row['STATUS_KUNJUNGAN'],
            'DPJP' => $row['DPJP'],
            'NAMA_DPJP' => $row['NAMA_DPJP'],
            'PERSENTASE' => $persentase,
            'DOCS_STATUS' => $docsStatus,
            'ANOMALI_LIST' => $anomaliList,
            'JUMLAH_ANOMALI' => count($anomaliList),
            'STATUS_VERIFIKASI_RM' => isset($row['STATUS_VERIFIKASI_RM']) ? (int) $row['STATUS_VERIFIKASI_RM'] : 0,
            'STATUS_KELENGKAPAN_BERKAS' => isset($row['STATUS_KELENGKAPAN_BERKAS']) ? (int) $row['STATUS_KELENGKAPAN_BERKAS'] : 1,
            'STATUS_LABEL' => ($persentase >= 100 && count($anomaliList) == 0) ? 'LENGKAP' : (count($anomaliList) > 0 ? 'ANOMALI' : 'BELUM LENGKAP'),
            'IHS_TERKIRIM' => $ihsTerkirim,
            'IHS_ENCOUNTER_ID' => $ihsId,
            'IHS_SEND_DATE' => isset($row['IHS_SEND_DATE']) ? $row['IHS_SEND_DATE'] : null,
            'SLA_LIMIT_JAM' => $slaLimitJam,
            'SLA_STATUS' => $slaStatus,
            'SLA_LEVEL' => $slaLevel,
            'SLA_LABEL' => $slaLabel
        ];
    }

    /**
     * Memuat audit detail untuk satu kunjungan spesifik
     */
    public function loadSingleVisitAudit($kunjunganNomor)
    {
        $cleanKjgn = addslashes($kunjunganNomor);
        $sql = "
            SELECT 
                k.NOMOR AS KUNJUNGAN,
                k.NOPEN,
                p.NORM,
                pas.NAMA AS NAMA_PASIEN,
                pas.TANGGAL_LAHIR,
                pas.JENIS_KELAMIN,
                TIMESTAMPDIFF(YEAR, pas.TANGGAL_LAHIR, CURDATE()) AS UMUR,
                k.RUANGAN,
                IFNULL(r.DESKRIPSI, '-') AS NAMA_RUANGAN,
                r.JENIS_KUNJUNGAN,
                k.MASUK,
                k.KELUAR,
                k.STATUS AS STATUS_KUNJUNGAN,
                k.FINAL_HASIL,
                COALESCE(NULLIF(k.DPJP, 0), tp.DOKTER) AS DPJP,
                IFNULL(NULLIF(TRIM(CONCAT_WS(' ', NULLIF(TRIM(peg.GELAR_DEPAN), ''), peg.NAMA, NULLIF(TRIM(peg.GELAR_BELAKANG), ''))), ''), '-') AS NAMA_DPJP,
                TIMESTAMPDIFF(HOUR, k.MASUK, IFNULL(k.KELUAR, NOW())) AS DURASI_RAWAT_JAM,
                IFNULL(bk.STATUS, 1) AS STATUS_KELENGKAPAN_BERKAS,
                IFNULL(CAST(JSON_UNQUOTE(JSON_EXTRACT(grp.DATA, '$.verifikasiRM')) AS UNSIGNED), 0) AS STATUS_VERIFIKASI_RM,
                enc.id AS IHS_ENCOUNTER_ID,
                enc.sendDate AS IHS_SEND_DATE,
                TIMESTAMPDIFF(HOUR, k.KELUAR, NOW()) AS JAM_SEJAK_KELUAR,
                TIMESTAMPDIFF(HOUR, k.KELUAR, enc.sendDate) AS JAM_KIRIM_IHS,
                (SELECT COUNT(*) FROM `medicalrecord`.`resume` res WHERE res.NOPEN = k.NOPEN AND res.STATUS = 1) AS C_RESUME,
                (SELECT COUNT(*) FROM `laporan`.`request_report` rr JOIN `aplikasi`.`pengguna` pg ON pg.ID = rr.TTD_OLEH WHERE rr.DOCUMENT_DIRECTORY_ID = 2 AND rr.REF_ID = k.NOPEN AND rr.STATUS = 2 AND rr.TTD_OLEH IS NOT NULL AND rr.TTD_OLEH != 0 AND pg.NIP = dok.NIP) AS C_RESUME_TTE_DPJP,
                (SELECT COUNT(*) FROM `medicalrecord`.`diagnosa` diag WHERE diag.NOPEN = k.NOPEN AND diag.STATUS = 1) AS C_DIAGNOSA,
                (SELECT COUNT(*) FROM `medicalrecord`.`diagnosa` diag WHERE diag.NOPEN = k.NOPEN AND diag.STATUS = 1 AND diag.KODE != '-' AND diag.KODE != '') AS C_DIAGNOSA_ICD,
                (SELECT COUNT(*) FROM `medicalrecord`.`anamnesis` anam WHERE anam.KUNJUNGAN = k.NOMOR AND anam.STATUS = 1) AS C_ANAMNESIS,
                (SELECT COUNT(*) FROM `medicalrecord`.`tanda_vital` ttv WHERE ttv.KUNJUNGAN = k.NOMOR AND ttv.STATUS = 1) AS C_TTV,
                (SELECT COUNT(*) FROM `medicalrecord`.`rencana_terapi` rt WHERE rt.KUNJUNGAN = k.NOMOR AND rt.STATUS != 0) AS C_RENCANA_TERAPI,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_fisik` pf WHERE pf.KUNJUNGAN = k.NOMOR AND pf.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_nyeri` pn WHERE pn.KUNJUNGAN = k.NOMOR AND pn.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_morse` psm WHERE psm.KUNJUNGAN = k.NOMOR AND psm.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_humpty_dumpty` pshd WHERE pshd.KUNJUNGAN = k.NOMOR AND pshd.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_getup_and_go` pgug WHERE pgug.KUNJUNGAN = k.NOMOR AND pgug.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_epfra` pep WHERE pep.KUNJUNGAN = k.NOMOR AND pep.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_dekubitus` pdek WHERE pdek.KUNJUNGAN = k.NOMOR AND pdek.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_barthel_index` pbi WHERE pbi.KUNJUNGAN = k.NOMOR AND pbi.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_barthel_index_modifikasi` pbim WHERE pbim.KUNJUNGAN = k.NOMOR AND pbim.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_ballance_cairan` pbc WHERE pbc.KUNJUNGAN = k.NOMOR AND pbc.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_skala_munro` psmu WHERE psmu.KUNJUNGAN = k.NOMOR AND psmu.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_grace_risk_skor` pgrs WHERE pgrs.KUNJUNGAN = k.NOMOR AND pgrs.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_killip_class` pkc WHERE pkc.KUNJUNGAN = k.NOMOR AND pkc.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`penilaian_tumor` ptum WHERE ptum.KUNJUNGAN = k.NOMOR AND ptum.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_PENILAIAN,
                (SELECT COUNT(*) FROM `medicalrecord`.`cppt` cppt WHERE cppt.KUNJUNGAN = k.NOMOR AND cppt.STATUS = 1) AS C_CPPT,
                (SELECT COUNT(*) FROM `medicalrecord`.`cppt` cppt WHERE cppt.KUNJUNGAN = k.NOMOR AND cppt.STATUS = 1 AND (cppt.VERIFIKASI IS NULL OR cppt.VERIFIKASI = 0)) AS C_CPPT_UNVERIF,
                (SELECT COUNT(*) FROM `medicalrecord`.`triage` tri WHERE (tri.KUNJUNGAN = k.NOMOR OR tri.NOPEN = k.NOPEN) AND tri.STATUS != 0) AS C_TRIAGE,
                (SELECT COUNT(*) FROM `medicalrecord`.`operasi` op WHERE op.KUNJUNGAN = k.NOMOR AND op.STATUS = 1) AS C_OPERASI,
                (SELECT COUNT(*) FROM `medicalrecord`.`surgical_safety_checklist_signin` ssc WHERE ssc.KUNJUNGAN = k.NOMOR AND ssc.STATUS = 1) AS C_SSC,
                (SELECT COUNT(*) FROM `medicalrecord`.`general_consent` gc WHERE (gc.NOPEN = k.NOPEN OR gc.NORM = p.NORM) AND gc.STATUS = 1) AS C_GC,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`persetujuan_tindakan_dokter` ptd WHERE ptd.KUNJUNGAN = k.NOMOR AND ptd.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`persetujuan_pemberian_transfusi_darah` ptd2 WHERE ptd2.KUNJUNGAN = k.NOMOR AND ptd2.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_PTD,
                (CASE WHEN
                    EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_pasien_keluarga` edu WHERE edu.KUNJUNGAN = k.NOMOR AND edu.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_emergency` edue WHERE edue.KUNJUNGAN = k.NOMOR AND edue.STATUS != 0)
                    OR EXISTS (SELECT 1 FROM `medicalrecord`.`edukasi_end_of_life` edul WHERE edul.KUNJUNGAN = k.NOMOR AND edul.STATUS != 0)
                THEN 1 ELSE 0 END) AS C_EDUKASI,
                (SELECT COUNT(*) FROM `medicalrecord`.`asuhan_keperawatan` ak WHERE ak.KUNJUNGAN = k.NOMOR AND ak.STATUS = 2) AS C_ASKEP_VERIF,
                (SELECT COUNT(*) FROM `medicalrecord`.`asuhan_keperawatan` ak WHERE ak.KUNJUNGAN = k.NOMOR AND ak.STATUS = 1) AS C_ASKEP_WAIT,
                ((SELECT COUNT(*) FROM `layanan`.`order_lab` ol WHERE ol.KUNJUNGAN = k.NOMOR AND ol.STATUS != 0) + (SELECT COUNT(*) FROM `layanan`.`order_rad` orad WHERE orad.KUNJUNGAN = k.NOMOR AND orad.STATUS != 0)) AS C_PENUNJANG_TOTAL,
                ((SELECT COUNT(*) FROM `layanan`.`order_lab` ol LEFT JOIN `pendaftaran`.`kunjungan` kl ON kl.REF = ol.NOMOR AND kl.STATUS != 0 WHERE ol.KUNJUNGAN = k.NOMOR AND ol.STATUS != 0 AND (ol.STATUS = 1 OR kl.NOMOR IS NULL OR kl.STATUS = 1)) + (SELECT COUNT(*) FROM `layanan`.`order_rad` orad LEFT JOIN `pendaftaran`.`kunjungan` kr ON kr.REF = orad.NOMOR AND kr.STATUS != 0 WHERE orad.KUNJUNGAN = k.NOMOR AND orad.STATUS != 0 AND (orad.STATUS = 1 OR kr.NOMOR IS NULL OR kr.STATUS = 1))) AS C_PENUNJANG_PENDING,
                (SELECT COUNT(*) FROM `layanan`.`order_resep` ores WHERE ores.KUNJUNGAN = k.NOMOR AND ores.STATUS NOT IN (0, 3)) AS C_RESEP_TOTAL,
                (SELECT COUNT(*) FROM `layanan`.`order_resep` ores LEFT JOIN `pendaftaran`.`kunjungan` kf ON kf.REF = ores.NOMOR AND kf.STATUS != 0 LEFT JOIN `layanan`.`telaah_awal_resep` ta ON ta.RESEP = kf.NOMOR AND ta.JENIS = 2 AND ta.STATUS = 1 WHERE ores.KUNJUNGAN = k.NOMOR AND ores.STATUS NOT IN (0, 3) AND (ores.STATUS = 1 OR kf.NOMOR IS NULL OR kf.STATUS = 1 OR ta.RESEP IS NULL)) AS C_RESEP_PENDING,
                (SELECT COUNT(*) FROM `layanan`.`o2` o2 WHERE o2.KUNJUNGAN = k.NOMOR AND o2.STATUS != 0) AS C_O2_TOTAL,
                (SELECT COUNT(*) FROM `layanan`.`o2` o2 WHERE o2.KUNJUNGAN = k.NOMOR AND o2.STATUS != 0 AND o2.LEPAS IS NULL) AS C_O2_OPEN,
                (SELECT COUNT(*) FROM `medicalrecord`.`rekonsiliasi_discharge` rk WHERE (rk.PENDAFTARAN = k.NOPEN OR rk.KUNJUNGAN = k.NOMOR) AND rk.STATUS = 1) AS C_REKONSILIASI
            FROM `pendaftaran`.`kunjungan` k
            JOIN `pendaftaran`.`pendaftaran` p ON p.NOMOR = k.NOPEN AND p.STATUS != 0
            JOIN `master`.`pasien` pas ON pas.NORM = p.NORM
            LEFT JOIN `pendaftaran`.`tujuan_pasien` tp ON tp.NOPEN = k.NOPEN AND tp.STATUS != 0
            LEFT JOIN `master`.`ruangan` r ON r.ID = k.RUANGAN
            LEFT JOIN `master`.`dokter` dok ON dok.ID = COALESCE(NULLIF(k.DPJP, 0), tp.DOKTER)
            LEFT JOIN `master`.`pegawai` peg ON peg.NIP = dok.NIP
            LEFT JOIN `berkas_klaim`.`kelengkapan` bk ON bk.NOPEN = k.NOPEN
            LEFT JOIN `inacbg`.`grouping` grp ON grp.NOPEN = k.NOPEN
            LEFT JOIN `kemkes-ihs`.`encounter` enc ON enc.refId = k.NOPEN
            WHERE k.NOMOR = '$cleanKjgn'
            LIMIT 1
        ";

        $stmt = $this->adapter->query($sql);
        $res = $stmt->execute();
        $row = $res->current();
        if (!$row) return null;

        $rules = $this->getAuditRules();
        return $this->evaluatePatientAudit($row, $rules);
    }

    public function disconnect()
    {
        if ($this->table) {
            parent::disconnect();
        } else if ($this->adapter) {
            try {
                $driver = $this->adapter->getDriver();
                $conn = $driver->getConnection();
                if ($conn->isConnected()) {
                    $conn->disconnect();
                }
            } catch (\Throwable $t) {}
        }
    }

    public function reconnect()
    {
        if ($this->table) {
            parent::reconnect();
        } else if ($this->adapter) {
            try {
                $driver = $this->adapter->getDriver();
                $conn = $driver->getConnection();
                if (!$conn->isConnected()) {
                    $conn->connect();
                }
            } catch (\Throwable $t) {}
        }
    }

    /**
     * Memperbarui status Verifikasi RM (inacbg.grouping) dan Kelengkapan Berkas (berkas_klaim.kelengkapan)
     */
    public function updateStatus($id, $data)
    {
        $nopen = isset($data['NOPEN']) && !empty($data['NOPEN']) ? trim($data['NOPEN']) : trim($id);
        if (strlen($nopen) > 10) {
            // Jika ID berupa Nomor Kunjungan, cari NOPEN padanannya
            $sqlK = "SELECT NOPEN FROM `pendaftaran`.`kunjungan` WHERE NOMOR = ? LIMIT 1";
            $stmtK = $this->adapter->query($sqlK);
            $resK = $stmtK->execute([$nopen]);
            $rowK = $resK->current();
            if ($rowK && !empty($rowK['NOPEN'])) {
                $nopen = $rowK['NOPEN'];
            }
        }

        if (empty($nopen)) {
            return ["success" => false, "message" => "Nomor pendaftaran (NOPEN) tidak valid"];
        }

        $petugas = isset($data['PETUGAS']) && !empty($data['PETUGAS']) ? trim($data['PETUGAS']) : 'Petugas Rekam Medis';
        $statusVerif = isset($data['STATUS_VERIFIKASI_RM']) ? (int) $data['STATUS_VERIFIKASI_RM'] : null;
        $statusBerkas = isset($data['STATUS_KELENGKAPAN_BERKAS']) ? (int) $data['STATUS_KELENGKAPAN_BERKAS'] : null;

        // 1. Update Kelengkapan Berkas (berkas_klaim.kelengkapan)
        if ($statusBerkas !== null && in_array($statusBerkas, [1, 2])) {
            $sqlBk = "INSERT INTO `berkas_klaim`.`kelengkapan` (`NOPEN`, `STATUS`) VALUES (?, ?)
                      ON DUPLICATE KEY UPDATE `STATUS` = VALUES(`STATUS`)";
            $stmtBk = $this->adapter->query($sqlBk);
            $stmtBk->execute([$nopen, $statusBerkas]);
        }

        // 2. Update Verifikasi RM (inacbg.grouping)
        if ($statusVerif !== null && in_array($statusVerif, [0, 1, 2])) {
            $sqlGrp = "SELECT `DATA` FROM `inacbg`.`grouping` WHERE `NOPEN` = ?";
            $stmtGrp = $this->adapter->query($sqlGrp);
            $resGrp = $stmtGrp->execute([$nopen]);
            $rowGrp = $resGrp->current();

            $now = date('Y-m-d H:i:s');
            if ($rowGrp) {
                $jsonData = json_decode($rowGrp['DATA'], true);
                if (!is_array($jsonData)) $jsonData = [];
                $jsonData['verifikasiRM'] = $statusVerif;
                if (!isset($jsonData['aktifitas_berkas']) || !is_array($jsonData['aktifitas_berkas'])) {
                    $jsonData['aktifitas_berkas'] = [];
                }
                $jsonData['aktifitas_berkas'][] = [
                    'tanggal' => $now,
                    'jenis' => $statusVerif,
                    'petugas' => $petugas
                ];
                $newJson = json_encode($jsonData);
                $sqlUpd = "UPDATE `inacbg`.`grouping` SET `DATA` = ? WHERE `NOPEN` = ?";
                $stmtUpd = $this->adapter->query($sqlUpd);
                $stmtUpd->execute([$newJson, $nopen]);
            } else {
                $jsonData = [
                    'verifikasiRM' => $statusVerif,
                    'aktifitas_berkas' => [
                        [
                            'tanggal' => $now,
                            'jenis' => $statusVerif,
                            'petugas' => $petugas
                        ]
                    ]
                ];
                $newJson = json_encode($jsonData);
                $sqlIns = "INSERT INTO `inacbg`.`grouping` (`NOPEN`, `DATA`) VALUES (?, ?)";
                $stmtIns = $this->adapter->query($sqlIns);
                $stmtIns->execute([$nopen, $newJson]);
            }
        }

        return [
            "success" => true,
            "message" => "Status verifikasi RM dan kelengkapan berkas berhasil disimpan",
            "data" => [
                "NOPEN" => $nopen,
                "STATUS_VERIFIKASI_RM" => $statusVerif,
                "STATUS_KELENGKAPAN_BERKAS" => $statusBerkas
            ]
        ];
    }
}
