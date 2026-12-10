<?php
namespace TarifKorporat\V1\Rest\Invoice;

use DBService\DatabaseService;
use DBService\Service as DBService;

class Service extends DBService
{
    private $adapter;

    public function __construct()
    {
        $this->adapter = DatabaseService::get('SIMpel')->getAdapter();
    }

    private function queryAll($sql, $bind = [])
    {
        $stmt = $this->adapter->query($sql);
        $res = $stmt->execute($bind);
        $rows = [];
        foreach ($res as $row) {
            $rows[] = $row;
        }
        return $rows;
    }

    private function queryOne($sql, $bind = [])
    {
        $rows = $this->queryAll($sql, $bind);
        return count($rows) > 0 ? $rows[0] : null;
    }

    private function exec($sql, $bind = [])
    {
        $stmt = $this->adapter->query($sql);
        return $stmt->execute($bind);
    }

    public function loadKandidatTagihan($params = [])
    {
        $where = ['t.STATUS IN (1, 2)', 'pj.JENIS NOT IN (1, 2)', 'id_exist.ID IS NULL'];
        $bind = [];

        if (!empty($params['PENJAMIN'])) {
            $where[] = 'pj.JENIS = ?';
            $bind[] = (int) $params['PENJAMIN'];
        }
        if (!empty($params['TANGGAL_AWAL'])) {
            $where[] = 't.TANGGAL >= ?';
            $bind[] = substr($params['TANGGAL_AWAL'], 0, 10) . ' 00:00:00';
        }
        if (!empty($params['TANGGAL_AKHIR'])) {
            $where[] = 't.TANGGAL <= ?';
            $bind[] = substr($params['TANGGAL_AKHIR'], 0, 10) . ' 23:59:59';
        }
        if (!empty($params['QUERY'])) {
            $q = '%' . trim($params['QUERY']) . '%';
            $where[] = '(t.ID LIKE ? OR tp.PENDAFTARAN LIKE ? OR ps.NAMA LIKE ?)';
            $bind[] = $q;
            $bind[] = $q;
            $bind[] = $q;
        }

        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT t.ID AS TAGIHAN, t.TANGGAL, t.TOTAL AS TARIF_RS,
                    tp.PENDAFTARAN AS NOPEN, pd.NORM, ps.NAMA AS NAMA_PASIEN,
                    pj.JENIS AS PENJAMIN, r.DESKRIPSI AS PENJAMIN_NAMA,
                    pks.GRUP_TARIF_ID, g.NAMA AS GRUP_NAMA,
                    COALESCE(gl.STATUS_VERIFIKASI, 'BELUM_LENGKAP') AS STATUS_VERIFIKASI,
                    gl.NOMOR_GL, COALESCE(gl.PLAFON_MAKSIMAL, 0) AS PLAFON_MAKSIMAL,
                    COALESCE(gl.PERSENTASE_TANGGUNGAN, 100) AS PERSENTASE_TANGGUNGAN
             FROM pembayaran.tagihan t
             INNER JOIN pembayaran.tagihan_pendaftaran tp ON tp.TAGIHAN = t.ID AND tp.UTAMA = 1 AND tp.STATUS = 1
             INNER JOIN pendaftaran.pendaftaran pd ON pd.NOMOR = tp.PENDAFTARAN
             INNER JOIN master.pasien ps ON ps.NORM = pd.NORM
             INNER JOIN pendaftaran.penjamin pj ON pj.NOPEN = pd.NOMOR
             LEFT JOIN master.referensi r ON r.JENIS = 10 AND r.ID = pj.JENIS
             LEFT JOIN tarif_korporat.grup_tarif_pks pks ON pks.PENJAMIN = pj.JENIS AND pks.STATUS = 1
                   AND CURDATE() BETWEEN pks.TANGGAL_MULAI AND pks.TANGGAL_SELESAI
             LEFT JOIN tarif_korporat.grup_tarif g ON g.ID = pks.GRUP_TARIF_ID
             LEFT JOIN tarif_korporat.kunjungan_berkas_gl gl ON gl.NOPEN = pd.NOMOR
             LEFT JOIN tarif_korporat.invoice_detail id_exist
                    INNER JOIN tarif_korporat.invoice_header ih_exist ON ih_exist.ID = id_exist.INVOICE_ID AND ih_exist.STATUS != 'BATAL'
                    ON id_exist.TAGIHAN = t.ID
             WHERE {$wSql}
             ORDER BY t.TANGGAL DESC
             LIMIT 100",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function saveBerkasGl($d, $userId)
    {
        $nopen = trim($d['NOPEN'] ?? '');
        if ($nopen === '') {
            throw new \InvalidArgumentException('NOPEN wajib diisi');
        }
        $chkGl = !empty($d['CHK_GL']) ? 1 : 0;
        $chkKartu = !empty($d['CHK_KARTU_PESERTA']) ? 1 : 0;
        $chkResume = !empty($d['CHK_RESUME_MEDIS']) ? 1 : 0;
        $chkPenunjang = !empty($d['CHK_HASIL_PENUNJANG']) ? 1 : 0;
        $chkBilling = !empty($d['CHK_BILLING_TTD']) ? 1 : 0;
        $lengkap = ($chkGl && $chkKartu && $chkResume && $chkBilling) ? 'LENGKAP' : 'BELUM_LENGKAP';

        $this->exec(
            "INSERT INTO tarif_korporat.kunjungan_berkas_gl
             (NOPEN, NOMOR_GL, PLAFON_MAKSIMAL, PERSENTASE_TANGGUNGAN, CHK_GL, CHK_KARTU_PESERTA, CHK_RESUME_MEDIS, CHK_HASIL_PENUNJANG, CHK_BILLING_TTD, CATATAN, STATUS_VERIFIKASI, VERIFIED_BY, VERIFIED_AT)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
             NOMOR_GL = VALUES(NOMOR_GL),
             PLAFON_MAKSIMAL = VALUES(PLAFON_MAKSIMAL),
             PERSENTASE_TANGGUNGAN = VALUES(PERSENTASE_TANGGUNGAN),
             CHK_GL = VALUES(CHK_GL),
             CHK_KARTU_PESERTA = VALUES(CHK_KARTU_PESERTA),
             CHK_RESUME_MEDIS = VALUES(CHK_RESUME_MEDIS),
             CHK_HASIL_PENUNJANG = VALUES(CHK_HASIL_PENUNJANG),
             CHK_BILLING_TTD = VALUES(CHK_BILLING_TTD),
             CATATAN = VALUES(CATATAN),
             STATUS_VERIFIKASI = VALUES(STATUS_VERIFIKASI),
             VERIFIED_BY = VALUES(VERIFIED_BY),
             VERIFIED_AT = NOW()",
            [
                $nopen,
                trim($d['NOMOR_GL'] ?? ''),
                (float) ($d['PLAFON_MAKSIMAL'] ?? 0),
                (float) ($d['PERSENTASE_TANGGUNGAN'] ?? 100),
                $chkGl,
                $chkKartu,
                $chkResume,
                $chkPenunjang,
                $chkBilling,
                trim($d['CATATAN'] ?? ''),
                $lengkap,
                $userId,
            ]
        );
        return $this->queryOne("SELECT * FROM tarif_korporat.kunjungan_berkas_gl WHERE NOPEN = ?", [$nopen]);
    }

    private function hitungTagihanKorporat($tagihanId, $grupTarifId)
    {
        $rincian = $this->queryAll(
            "SELECT rt.REF_ID, rt.JENIS, rt.JUMLAH, rt.TARIF, rt.DISKON
             FROM pembayaran.rincian_tagihan rt
             WHERE rt.TAGIHAN = ? AND rt.STATUS = 1",
            [$tagihanId]
        );

        $aturanRows = $this->queryAll(
            "SELECT * FROM tarif_korporat.grup_tarif_aturan WHERE GRUP_TARIF_ID = ? AND STATUS = 1",
            [$grupTarifId]
        );
        $aturanMap = [];
        foreach ($aturanRows as $a) {
            $aturanMap[$a['KATEGORI']] = $a;
        }

        $totalRs = 0.0;
        $totalDiskon = 0.0;
        $totalMargin = 0.0;

        foreach ($rincian as $item) {
            $qty = (float) $item['JUMLAH'];
            $tarif = (float) $item['TARIF'];
            $subRs = $qty * $tarif;
            $totalRs += $subRs;

            // Prioritas 1: Override tindakan khusus (JENIS = 3 adalah tindakan medis di SIMGoS2)
            $override = null;
            if ((int) $item['JENIS'] === 3) {
                $override = $this->queryOne(
                    "SELECT gt.* FROM tarif_korporat.grup_tarif_tindakan gt
                     INNER JOIN layanan.tindakan_medis tm ON tm.ID = ? AND tm.TINDAKAN = gt.TINDAKAN
                     WHERE gt.GRUP_TARIF_ID = ? AND gt.STATUS = 1 AND gt.APPROVAL_STATUS = 'APPROVED'
                     ORDER BY gt.KELAS DESC LIMIT 1",
                    [$item['REF_ID'], $grupTarifId]
                );
            }

            if ($override && (int) $override['DIKECUALIKAN'] === 1) {
                continue;
            }

            if ($override) {
                if ($override['TIPE_TARIF'] === 'NOMINAL_TETAP') {
                    $subBaru = $qty * (float) $override['TARIF_TETAP'];
                    if ($subBaru < $subRs) {
                        $totalDiskon += ($subRs - $subBaru);
                    } else {
                        $totalMargin += ($subBaru - $subRs);
                    }
                } elseif ($override['TIPE_TARIF'] === 'DISKON_PERSEN') {
                    $totalDiskon += $subRs * ((float) $override['PERSENTASE'] / 100.0);
                } elseif ($override['TIPE_TARIF'] === 'MARKUP_PERSEN') {
                    $totalMargin += $subRs * ((float) $override['PERSENTASE'] / 100.0);
                }
                continue;
            }

            // Prioritas 2: Aturan kategori umum
            $katKey = ((int) $item['JENIS'] === 4) ? 'FARMASI' : 'TINDAKAN';
            if (isset($aturanMap[$katKey])) {
                $at = $aturanMap[$katKey];
                if ($at['TIPE_NILAI'] === 'DISKON_PERSEN') {
                    $totalDiskon += $subRs * ((float) $at['NILAI'] / 100.0);
                } elseif ($at['TIPE_NILAI'] === 'MARGIN_PERSEN') {
                    $totalMargin += $subRs * ((float) $at['NILAI'] / 100.0);
                }
            }
        }

        return [
            'TARIF_RS' => round($totalRs, 2),
            'DISKON' => round($totalDiskon, 2),
            'MARGIN' => round($totalMargin, 2),
        ];
    }

    public function generateInvoice($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $penjamin = (int) ($d['PENJAMIN'] ?? 0);
        $tagihanList = isset($d['TAGIHAN_LIST']) && is_array($d['TAGIHAN_LIST']) ? $d['TAGIHAN_LIST'] : [];

        if ($grupId <= 0 || $penjamin <= 2 || empty($tagihanList)) {
            throw new \InvalidArgumentException('GRUP_TARIF_ID, PENJAMIN, dan minimal 1 TAGIHAN wajib dipilih');
        }

        $grup = $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif WHERE ID = ?", [$grupId]);
        $pks = $this->queryOne(
            "SELECT * FROM tarif_korporat.grup_tarif_pks WHERE GRUP_TARIF_ID = ? AND PENJAMIN = ? AND STATUS = 1 ORDER BY ID DESC LIMIT 1",
            [$grupId, $penjamin]
        );
        if (!$grup) {
            throw new \InvalidArgumentException('Grup tarif tidak ditemukan');
        }

        $tglInv = !empty($d['TANGGAL_INVOICE']) ? substr($d['TANGGAL_INVOICE'], 0, 10) : date('Y-m-d');
        $jatuhTempoHari = $pks ? (int) $pks['JATUH_TEMPO_HARI'] : 30;
        $tglJatuhTempo = date('Y-m-d', strtotime($tglInv . " +{$jatuhTempoHari} days"));
        $nomorInv = 'INV-KRP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

        $conn = $this->adapter->getDriver()->getConnection();
        $conn->beginTransaction();

        try {
            $res = $this->exec(
                "INSERT INTO tarif_korporat.invoice_header
                 (NOMOR_INVOICE, GRUP_TARIF_ID, PENJAMIN, TANGGAL_INVOICE, TANGGAL_JATUH_TEMPO, STATUS, CATATAN, CREATED_BY)
                 VALUES (?, ?, ?, ?, ?, 'DRAFT', ?, ?)",
                [$nomorInv, $grupId, $penjamin, $tglInv, $tglJatuhTempo, trim($d['CATATAN'] ?? ''), $userId]
            );
            $invoiceId = (int) $res->getGeneratedValue();

            $sumRs = 0;
            $sumDiskon = 0;
            $sumMargin = 0;
            $sumEkses = 0;
            $sumPerusahaan = 0;

            foreach ($tagihanList as $tagId) {
                $info = $this->queryOne(
                    "SELECT t.ID AS TAGIHAN, tp.PENDAFTARAN AS NOPEN, pd.NORM, ps.NAMA AS NAMA_PASIEN,
                            COALESCE(gl.PLAFON_MAKSIMAL, 0) AS PLAFON_MAKSIMAL,
                            COALESCE(gl.PERSENTASE_TANGGUNGAN, 100) AS PERSENTASE_TANGGUNGAN
                     FROM pembayaran.tagihan t
                     INNER JOIN pembayaran.tagihan_pendaftaran tp ON tp.TAGIHAN = t.ID AND tp.UTAMA = 1 AND tp.STATUS = 1
                     INNER JOIN pendaftaran.pendaftaran pd ON pd.NOMOR = tp.PENDAFTARAN
                     INNER JOIN master.pasien ps ON ps.NORM = pd.NORM
                     LEFT JOIN tarif_korporat.kunjungan_berkas_gl gl ON gl.NOPEN = pd.NOMOR
                     WHERE t.ID = ?",
                    [$tagId]
                );
                if (!$info) {
                    continue;
                }

                $calc = $this->hitungTagihanKorporat($tagId, $grupId);
                $netto = max(0, $calc['TARIF_RS'] - $calc['DISKON'] + $calc['MARGIN']);
                $porsiPersen = $netto * ((float) $info['PERSENTASE_TANGGUNGAN'] / 100.0);
                $plafon = (float) $info['PLAFON_MAKSIMAL'];
                $ditanggung = ($plafon > 0 && $porsiPersen > $plafon) ? $plafon : $porsiPersen;
                $ekses = max(0, $netto - $ditanggung);

                $this->exec(
                    "INSERT INTO tarif_korporat.invoice_detail
                     (INVOICE_ID, TAGIHAN, NOPEN, NORM, NAMA_PASIEN, TARIF_RS, DISKON, MARGIN, EKSES_PASIEN, TAGIHAN_PERUSAHAAN)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$invoiceId, $info['TAGIHAN'], $info['NOPEN'], (int) $info['NORM'], $info['NAMA_PASIEN'], $calc['TARIF_RS'], $calc['DISKON'], $calc['MARGIN'], $ekses, $ditanggung]
                );

                $sumRs += $calc['TARIF_RS'];
                $sumDiskon += $calc['DISKON'];
                $sumMargin += $calc['MARGIN'];
                $sumEkses += $ekses;
                $sumPerusahaan += $ditanggung;
            }

            $biayaAdmin = round($sumPerusahaan * ((float) $grup['BIAYA_ADMIN_PERSEN'] / 100.0), 2);
            $grandPerusahaan = $sumPerusahaan + $biayaAdmin;
            $materai = ($grandPerusahaan >= (float) $grup['BIAYA_MATERAI_MIN_TOTAL']) ? (float) $grup['BIAYA_MATERAI_NOMINAL'] : 0.0;
            $grandPerusahaan += $materai;

            $this->exec(
                "UPDATE tarif_korporat.invoice_header
                 SET TOTAL_TARIF_RS=?, TOTAL_DISKON=?, TOTAL_MARGIN=?, TOTAL_ADMIN=?, TOTAL_MATERAI=?, TOTAL_EKSES_PASIEN=?, TOTAL_TAGIHAN_PERUSAHAAN=?
                 WHERE ID=?",
                [$sumRs, $sumDiskon, $sumMargin, $biayaAdmin, $materai, $sumEkses, $grandPerusahaan, $invoiceId]
            );

            $conn->commit();
            return $this->queryOne("SELECT * FROM tarif_korporat.invoice_header WHERE ID = ?", [$invoiceId]);
        } catch (\Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }

    public function updateInvoiceStatus($invoiceId, $action, $catatan, $userId)
    {
        $map = ['terbit' => 'TERBIT', 'batal' => 'BATAL', 'dispute' => 'DISPUTE'];
        $status = $map[$action] ?? 'DRAFT';
        $extra = ($status === 'TERBIT') ? ', PUBLISHED_AT = NOW(), PUBLISHED_BY = ?' : '';
        $bind = [$status, trim($catatan)];
        if ($status === 'TERBIT') {
            $bind[] = $userId;
        }
        $bind[] = $invoiceId;
        $this->exec("UPDATE tarif_korporat.invoice_header SET STATUS = ?, CATATAN = ? {$extra} WHERE ID = ?", $bind);
        return $this->queryOne("SELECT * FROM tarif_korporat.invoice_header WHERE ID = ?", [$invoiceId]);
    }

    public function createNotaKredit($d, $userId)
    {
        $invoiceId = (int) ($d['INVOICE_ID'] ?? 0);
        $nominal = (float) ($d['NOMINAL_KOREKSI'] ?? 0);
        $alasan = trim($d['ALASAN'] ?? '');
        if ($invoiceId <= 0 || $nominal <= 0 || $alasan === '') {
            throw new \InvalidArgumentException('INVOICE_ID, NOMINAL_KOREKSI, dan ALASAN wajib diisi');
        }
        $noNota = 'NK-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        $this->exec(
            "INSERT INTO tarif_korporat.nota_kredit (INVOICE_ID, NOMOR_NOTA, TANGGAL, NOMINAL_KOREKSI, ALASAN, CREATED_BY)
             VALUES (?, ?, CURDATE(), ?, ?, ?)",
            [$invoiceId, $noNota, $nominal, $alasan, $userId]
        );
        $this->exec(
            "UPDATE tarif_korporat.invoice_header
             SET TOTAL_TAGIHAN_PERUSAHAAN = GREATEST(0, TOTAL_TAGIHAN_PERUSAHAAN - ?)
             WHERE ID = ?",
            [$nominal, $invoiceId]
        );
        return $this->queryOne("SELECT * FROM tarif_korporat.invoice_header WHERE ID = ?", [$invoiceId]);
    }

    public function savePelunasan($d, $userId)
    {
        $invoiceId = (int) ($d['INVOICE_ID'] ?? 0);
        $nominal = (float) ($d['NOMINAL'] ?? 0);
        $tgl = !empty($d['TANGGAL_BAYAR']) ? substr($d['TANGGAL_BAYAR'], 0, 10) : date('Y-m-d');
        if ($invoiceId <= 0 || $nominal <= 0) {
            throw new \InvalidArgumentException('INVOICE_ID dan NOMINAL pembayaran wajib diisi');
        }

        $this->exec(
            "INSERT INTO tarif_korporat.invoice_pembayaran (INVOICE_ID, TANGGAL_BAYAR, NOMINAL, METODE_BAYAR, NO_REFERENSI, KETERANGAN, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$invoiceId, $tgl, $nominal, trim($d['METODE_BAYAR'] ?? 'TRANSFER'), trim($d['NO_REFERENSI'] ?? ''), trim($d['KETERANGAN'] ?? ''), $userId]
        );

        $inv = $this->queryOne("SELECT TOTAL_TAGIHAN_PERUSAHAAN, TOTAL_TERBAYAR FROM tarif_korporat.invoice_header WHERE ID = ?", [$invoiceId]);
        $terbayar = (float) ($inv['TOTAL_TERBAYAR'] ?? 0) + $nominal;
        $status = ($terbayar >= (float) ($inv['TOTAL_TAGIHAN_PERUSAHAAN'] ?? 0)) ? 'LUNAS' : 'SEBAGIAN';
        $this->exec("UPDATE tarif_korporat.invoice_header SET TOTAL_TERBAYAR = ?, STATUS = ? WHERE ID = ?", [$terbayar, $status, $invoiceId]);
        return $this->queryOne("SELECT * FROM tarif_korporat.invoice_header WHERE ID = ?", [$invoiceId]);
    }

    public function loadInvoices($params = [])
    {
        $where = ['1=1'];
        $bind = [];
        if (!empty($params['STATUS'])) {
            $where[] = 'h.STATUS = ?';
            $bind[] = strtoupper(trim($params['STATUS']));
        }
        if (!empty($params['PENJAMIN'])) {
            $where[] = 'h.PENJAMIN = ?';
            $bind[] = (int) $params['PENJAMIN'];
        }
        if (!empty($params['QUERY'])) {
            $where[] = '(h.NOMOR_INVOICE LIKE ? OR r.DESKRIPSI LIKE ?)';
            $q = '%' . trim($params['QUERY']) . '%';
            $bind[] = $q;
            $bind[] = $q;
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT h.*, g.NAMA AS GRUP_NAMA, r.DESKRIPSI AS PENJAMIN_NAMA,
                    (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) AS SISA_PIUTANG,
                    DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) AS HARI_TERLAMBAT
             FROM tarif_korporat.invoice_header h
             LEFT JOIN tarif_korporat.grup_tarif g ON g.ID = h.GRUP_TARIF_ID
             LEFT JOIN master.referensi r ON r.JENIS = 10 AND r.ID = h.PENJAMIN
             WHERE {$wSql}
             ORDER BY h.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function loadInvoiceDetail($invoiceId)
    {
        $rows = $this->queryAll("SELECT * FROM tarif_korporat.invoice_detail WHERE INVOICE_ID = ? ORDER BY ID ASC", [$invoiceId]);
        return ['total' => count($rows), 'data' => $rows];
    }

    public function loadPembayaran($invoiceId)
    {
        $rows = $this->queryAll("SELECT * FROM tarif_korporat.invoice_pembayaran WHERE INVOICE_ID = ? ORDER BY ID DESC", [$invoiceId]);
        return ['total' => count($rows), 'data' => $rows];
    }

    public function loadLaporan($type, $params = [])
    {
        if ($type === 'laporan_aging') {
            $rows = $this->queryAll(
                "SELECT h.PENJAMIN, r.DESKRIPSI AS PENJAMIN_NAMA,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) <= 0 THEN (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) ELSE 0 END) AS BELUM_JATUH_TEMPO,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) BETWEEN 1 AND 30 THEN (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) ELSE 0 END) AS AGING_1_30,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) BETWEEN 31 AND 60 THEN (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) ELSE 0 END) AS AGING_31_60,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) BETWEEN 61 AND 90 THEN (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) ELSE 0 END) AS AGING_61_90,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), h.TANGGAL_JATUH_TEMPO) > 90 THEN (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) ELSE 0 END) AS AGING_GT_90,
                        SUM(h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TERBAYAR) AS TOTAL_PIUTANG
                 FROM tarif_korporat.invoice_header h
                 LEFT JOIN master.referensi r ON r.JENIS = 10 AND r.ID = h.PENJAMIN
                 WHERE h.STATUS IN ('TERBIT', 'SEBAGIAN', 'DISPUTE')
                 GROUP BY h.PENJAMIN, r.DESKRIPSI
                 ORDER BY TOTAL_PIUTANG DESC"
            );
            return ['total' => count($rows), 'data' => $rows];
        }

        if ($type === 'laporan_selisih') {
            $rows = $this->queryAll(
                "SELECT h.NOMOR_INVOICE, h.TANGGAL_INVOICE, r.DESKRIPSI AS PENJAMIN_NAMA, g.NAMA AS GRUP_NAMA,
                        h.TOTAL_TARIF_RS, h.TOTAL_DISKON, h.TOTAL_MARGIN, h.TOTAL_EKSES_PASIEN,
                        h.TOTAL_TAGIHAN_PERUSAHAAN,
                        (h.TOTAL_TAGIHAN_PERUSAHAAN - h.TOTAL_TARIF_RS) AS SELISIH_NETTO
                 FROM tarif_korporat.invoice_header h
                 LEFT JOIN master.referensi r ON r.JENIS = 10 AND r.ID = h.PENJAMIN
                 LEFT JOIN tarif_korporat.grup_tarif g ON g.ID = h.GRUP_TARIF_ID
                 WHERE h.STATUS != 'BATAL'
                 ORDER BY h.TANGGAL_INVOICE DESC"
            );
            return ['total' => count($rows), 'data' => $rows];
        }

        return $this->loadInvoices($params);
    }
}
