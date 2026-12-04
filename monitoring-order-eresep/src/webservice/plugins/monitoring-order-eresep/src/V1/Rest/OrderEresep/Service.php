<?php
namespace MonitoringOrderEresep\V1\Rest\OrderEresep;

use DBService\DatabaseService;
use DBService\Service as DBService;

class Service extends DBService
{
    private $adapter;

    public function __construct()
    {
        $this->adapter = DatabaseService::get('SIMpel')->getAdapter();
    }

    private function buildWhereAndParams($params)
    {
        $where = [];
        $bind = [];

        // Hanya tampilkan 3 kategori monitoring:
        // 1. Belum diterima: o.STATUS = 1 AND k_farm.NOMOR IS NULL
        // 2. Belum final: o.STATUS = 2 AND k_farm.STATUS = 1
        // 3. Belum diserahkan (belum telaah akhir): o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL
        $statusMon = isset($params['STATUS_MONITORING']) ? strtolower(trim($params['STATUS_MONITORING'])) : 'all';
        if ($statusMon === 'belum_diterima') {
            $where[] = "(o.STATUS = 1 AND k_farm.NOMOR IS NULL)";
        } elseif ($statusMon === 'belum_final') {
            $where[] = "(o.STATUS = 2 AND k_farm.STATUS = 1)";
        } elseif ($statusMon === 'belum_diserahkan') {
            $where[] = "(o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL)";
        } else {
            $where[] = "((o.STATUS = 1 AND k_farm.NOMOR IS NULL) OR (o.STATUS = 2 AND k_farm.STATUS = 1) OR (o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL))";
        }

        if (!empty($params['TANGGAL_AWAL'])) {
            $tglAwal = substr($params['TANGGAL_AWAL'], 0, 10) . ' 00:00:00';
            $where[] = "o.TANGGAL >= ?";
            $bind[] = $tglAwal;
        }

        if (!empty($params['TANGGAL_AKHIR'])) {
            $tglAkhir = substr($params['TANGGAL_AKHIR'], 0, 10) . ' 23:59:59';
            $where[] = "o.TANGGAL <= ?";
            $bind[] = $tglAkhir;
        }

        if (!empty($params['RUANGAN_ASAL'])) {
            $where[] = "k_asal.RUANGAN = ?";
            $bind[] = $params['RUANGAN_ASAL'];
        }

        if (!empty($params['RUANGAN_TUJUAN'])) {
            $where[] = "o.TUJUAN = ?";
            $bind[] = $params['RUANGAN_TUJUAN'];
        }

        if (!empty($params['DPJP'])) {
            $where[] = "o.DOKTER_DPJP = ?";
            $bind[] = (int) $params['DPJP'];
        }

        if (!empty($params['QUERY'])) {
            $q = '%' . trim($params['QUERY']) . '%';
            $where[] = "(o.NOMOR LIKE ? OR p.NOMOR LIKE ? OR CAST(p.NORM AS CHAR) LIKE ? OR mp.NAMA LIKE ? OR pg.NAMA LIKE ?)";
            $bind[] = $q;
            $bind[] = $q;
            $bind[] = $q;
            $bind[] = $q;
            $bind[] = $q;
        }

        return [
            'sql' => implode(' AND ', $where),
            'bind' => $bind
        ];
    }

    private function baseFromSql()
    {
        return "
            FROM layanan.order_resep o
            INNER JOIN pendaftaran.kunjungan k_asal ON k_asal.NOMOR = o.KUNJUNGAN
            INNER JOIN pendaftaran.pendaftaran p ON p.NOMOR = k_asal.NOPEN
            INNER JOIN master.pasien mp ON mp.NORM = p.NORM
            LEFT JOIN master.ruangan r_asal ON r_asal.ID = k_asal.RUANGAN
            LEFT JOIN master.ruangan r_tujuan ON r_tujuan.ID = o.TUJUAN
            LEFT JOIN master.dokter d ON d.ID = o.DOKTER_DPJP
            LEFT JOIN master.pegawai pg ON pg.NIP = d.NIP
            LEFT JOIN pendaftaran.penjamin pj ON pj.NOPEN = p.NOMOR
            LEFT JOIN master.referensi ref_pj ON ref_pj.JENIS = 10 AND ref_pj.ID = pj.JENIS
            LEFT JOIN pendaftaran.kunjungan k_farm ON k_farm.REF = o.NOMOR AND k_farm.STATUS != 0
            LEFT JOIN (
                SELECT DISTINCT RESEP
                FROM layanan.telaah_awal_resep
                WHERE JENIS = 2 AND STATUS = 1
            ) ta ON ta.RESEP = k_farm.NOMOR
        ";
    }

    public function loadMonitoring($params = [])
    {
        $limit = isset($params['limit']) ? max(1, min(500, (int) $params['limit'])) : 25;
        $start = isset($params['start']) ? max(0, (int) $params['start']) : 0;

        $whereInfo = $this->buildWhereAndParams($params);
        $fromSql = $this->baseFromSql();

        $countSql = "SELECT COUNT(*) AS TOTAL " . $fromSql . " WHERE " . $whereInfo['sql'];
        $countStmt = $this->adapter->createStatement($countSql, $whereInfo['bind']);
        $countRow = $countStmt->execute()->current();
        $total = $countRow ? (int) $countRow['TOTAL'] : 0;

        // Summary tanpa filter STATUS_MONITORING agar badge tab selalu akurat
        $summaryParams = $params;
        $summaryParams['STATUS_MONITORING'] = 'all';
        $sumWhere = $this->buildWhereAndParams($summaryParams);
        $sumSql = "
            SELECT
                SUM(CASE WHEN o.STATUS = 1 AND k_farm.NOMOR IS NULL THEN 1 ELSE 0 END) AS BELUM_DITERIMA,
                SUM(CASE WHEN o.STATUS = 2 AND k_farm.STATUS = 1 THEN 1 ELSE 0 END) AS BELUM_FINAL,
                SUM(CASE WHEN o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL THEN 1 ELSE 0 END) AS BELUM_DISERAHKAN
            " . $fromSql . " WHERE " . $sumWhere['sql'];
        $sumStmt = $this->adapter->createStatement($sumSql, $sumWhere['bind']);
        $sumRow = $sumStmt->execute()->current();

        $allowedSort = [
            'WAKTU_ORDER' => 'o.TANGGAL',
            'NOMOR' => 'o.NOMOR',
            'DPJP_NAMA' => 'pg.NAMA',
            'ASAL_ORDER' => 'r_asal.DESKRIPSI',
            'TUJUAN_NAMA' => 'r_tujuan.DESKRIPSI',
            'NAMA_PASIEN' => 'mp.NAMA'
        ];
        $sortCol = 'o.TANGGAL';
        if (!empty($params['sort']) && isset($allowedSort[$params['sort']])) {
            $sortCol = $allowedSort[$params['sort']];
        }
        $sortDir = (!empty($params['dir']) && strtoupper($params['dir']) === 'ASC') ? 'ASC' : 'DESC';

        $dataSql = "
            SELECT
                o.NOMOR,
                o.KUNJUNGAN AS KUNJUNGAN_ASAL,
                k_asal.NOPEN,
                p.NORM,
                mp.NAMA AS NAMA_PASIEN,
                o.TANGGAL AS WAKTU_ORDER,
                o.DOKTER_DPJP,
                TRIM(CONCAT_WS(' ', NULLIF(pg.GELAR_DEPAN, ''), pg.NAMA, NULLIF(pg.GELAR_BELAKANG, ''))) AS DPJP_NAMA,
                o.PEMBERI_RESEP,
                k_asal.RUANGAN AS RUANGAN_ASAL_ID,
                r_asal.DESKRIPSI AS ASAL_ORDER,
                o.TUJUAN AS RUANGAN_TUJUAN_ID,
                r_tujuan.DESKRIPSI AS TUJUAN_NAMA,
                ref_pj.DESKRIPSI AS PENJAMIN_NAMA,
                o.CITO,
                o.RESEP_PASIEN_PULANG,
                o.KETERANGAN,
                o.ALERGI_OBAT,
                o.STATUS AS ORDER_STATUS,
                k_farm.NOMOR AS KUNJUNGAN_FARMASI,
                k_farm.STATUS AS KUNJUNGAN_FARMASI_STATUS,
                TIMESTAMPDIFF(MINUTE, o.TANGGAL, NOW()) AS AGING_MENIT,
                CASE
                    WHEN o.STATUS = 1 AND k_farm.NOMOR IS NULL THEN 'BELUM_DITERIMA'
                    WHEN o.STATUS = 2 AND k_farm.STATUS = 1 THEN 'BELUM_FINAL'
                    WHEN o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL THEN 'BELUM_DISERAHKAN'
                    ELSE 'LAINNYA'
                END AS STATUS_MONITORING
            " . $fromSql . "
            WHERE " . $whereInfo['sql'] . "
            ORDER BY " . $sortCol . " " . $sortDir . "
            LIMIT " . (int) $limit . " OFFSET " . (int) $start;

        $dataStmt = $this->adapter->createStatement($dataSql, $whereInfo['bind']);
        $res = $dataStmt->execute();
        $rows = [];
        foreach ($res as $row) {
            $rows[] = $row;
        }

        return [
            'total' => $total,
            'data' => $rows,
            'summary' => [
                'BELUM_DITERIMA' => $sumRow ? (int) $sumRow['BELUM_DITERIMA'] : 0,
                'BELUM_FINAL' => $sumRow ? (int) $sumRow['BELUM_FINAL'] : 0,
                'BELUM_DISERAHKAN' => $sumRow ? (int) $sumRow['BELUM_DISERAHKAN'] : 0,
            ]
        ];
    }

    public function loadSingle($nomor)
    {
        $fromSql = $this->baseFromSql();
        $sql = "
            SELECT
                o.NOMOR,
                o.KUNJUNGAN AS KUNJUNGAN_ASAL,
                k_asal.NOPEN,
                o.TUJUAN,
                o.DOKTER_DPJP,
                o.STATUS AS ORDER_STATUS,
                k_farm.NOMOR AS KUNJUNGAN_FARMASI,
                k_farm.STATUS AS KUNJUNGAN_FARMASI_STATUS,
                CASE
                    WHEN o.STATUS = 1 AND k_farm.NOMOR IS NULL THEN 'BELUM_DITERIMA'
                    WHEN o.STATUS = 2 AND k_farm.STATUS = 1 THEN 'BELUM_FINAL'
                    WHEN o.STATUS = 2 AND k_farm.STATUS = 2 AND ta.RESEP IS NULL THEN 'BELUM_DISERAHKAN'
                    ELSE 'LAINNYA'
                END AS STATUS_MONITORING
            " . $fromSql . "
            WHERE o.NOMOR = ?
            LIMIT 1
        ";
        $stmt = $this->adapter->createStatement($sql, [$nomor]);
        $row = $stmt->execute()->current();
        return $row ?: null;
    }

    private function resolveTargetOrderNumbers($mode, $items, $filters)
    {
        if ($mode === 'selected') {
            return array_values(array_unique(array_filter(array_map('trim', $items))));
        }

        $whereInfo = $this->buildWhereAndParams($filters);
        $fromSql = $this->baseFromSql();
        $sql = "SELECT o.NOMOR " . $fromSql . " WHERE " . $whereInfo['sql'];
        $stmt = $this->adapter->createStatement($sql, $whereInfo['bind']);
        $res = $stmt->execute();
        $nomors = [];
        foreach ($res as $r) {
            $nomors[] = $r['NOMOR'];
        }
        return $nomors;
    }

    public function batchFinal($mode, $items, $filters, $userId)
    {
        $targets = $this->resolveTargetOrderNumbers($mode, $items, $filters);
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;
        $detail = [];

        $conn = $this->adapter->getDriver()->getConnection();

        foreach ($targets as $nomor) {
            $row = $this->loadSingle($nomor);
            if (!$row) {
                $gagal++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'GAGAL', 'PESAN' => 'Order tidak ditemukan'];
                continue;
            }

            if ($row['STATUS_MONITORING'] === 'BELUM_DISERAHKAN') {
                $dilewati++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'DILEWATI', 'PESAN' => 'Sudah final, menunggu telaah akhir/penyerahan'];
                continue;
            }

            if (!in_array($row['STATUS_MONITORING'], ['BELUM_DITERIMA', 'BELUM_FINAL'], true)) {
                $dilewati++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'DILEWATI', 'PESAN' => 'Status order sudah selesai atau dibatalkan'];
                continue;
            }

            try {
                $conn->beginTransaction();

                if ($row['STATUS_MONITORING'] === 'BELUM_DITERIMA') {
                    // Generate nomor kunjungan farmasi baru
                    $genStmt = $this->adapter->createStatement(
                        "SELECT generator.generateNoKunjungan(?, DATE(NOW())) AS NO_KUNJ",
                        [$row['TUJUAN']]
                    );
                    $genRow = $genStmt->execute()->current();
                    $noKunjBaru = $genRow ? $genRow['NO_KUNJ'] : '';
                    if ($noKunjBaru === '') {
                        throw new \RuntimeException('Gagal generate nomor kunjungan farmasi');
                    }

                    $insStmt = $this->adapter->createStatement(
                        "INSERT INTO pendaftaran.kunjungan
                            (NOMOR, NOPEN, RUANGAN, MASUK, KELUAR, REF, DITERIMA_OLEH, BARU, TITIPAN, STATUS, FINAL_HASIL, FINAL_HASIL_OLEH, FINAL_HASIL_TANGGAL, DPJP, OTOMATIS)
                         VALUES
                            (?, ?, ?, NOW(), NOW(), ?, ?, 0, 0, 2, 0, ?, NOW(), ?, 0)",
                        [
                            $noKunjBaru,
                            $row['NOPEN'],
                            $row['TUJUAN'],
                            $nomor,
                            $userId,
                            $userId,
                            (int) $row['DOKTER_DPJP']
                        ]
                    );
                    $insStmt->execute();

                    $updOrd = $this->adapter->createStatement(
                        "UPDATE layanan.order_resep SET STATUS = 2 WHERE NOMOR = ? AND STATUS = 1",
                        [$nomor]
                    );
                    $updOrd->execute();
                } else {
                    // BELUM_FINAL -> Update kunjungan farmasi menjadi STATUS = 2
                    $updKunj = $this->adapter->createStatement(
                        "UPDATE pendaftaran.kunjungan
                         SET STATUS = 2,
                             KELUAR = COALESCE(KELUAR, NOW()),
                             FINAL_HASIL_OLEH = ?,
                             FINAL_HASIL_TANGGAL = NOW()
                         WHERE NOMOR = ? AND STATUS = 1",
                        [$userId, $row['KUNJUNGAN_FARMASI']]
                    );
                    $updKunj->execute();
                }

                $conn->commit();
                $berhasil++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'BERHASIL', 'PESAN' => 'Berhasil difinalkan'];
            } catch (\Exception $e) {
                try {
                    $conn->rollback();
                } catch (\Exception $re) {
                }
                $gagal++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'GAGAL', 'PESAN' => $e->getMessage()];
            }
        }

        return [
            'success' => true,
            'action' => 'final',
            'total_target' => count($targets),
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'gagal' => $gagal,
            'detail' => $detail
        ];
    }

    public function batchBatal($mode, $items, $filters, $alasan, $userId)
    {
        $targets = $this->resolveTargetOrderNumbers($mode, $items, $filters);
        $berhasil = 0;
        $dilewati = 0;
        $gagal = 0;
        $detail = [];

        $conn = $this->adapter->getDriver()->getConnection();

        foreach ($targets as $nomor) {
            $row = $this->loadSingle($nomor);
            if (!$row) {
                $gagal++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'GAGAL', 'PESAN' => 'Order tidak ditemukan'];
                continue;
            }

            if ($row['STATUS_MONITORING'] === 'BELUM_DISERAHKAN') {
                $dilewati++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'DILEWATI', 'PESAN' => 'Order sudah final di farmasi, tidak dapat dibatalkan dari monitoring'];
                continue;
            }

            if (!in_array($row['STATUS_MONITORING'], ['BELUM_DITERIMA', 'BELUM_FINAL'], true)) {
                $dilewati++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'DILEWATI', 'PESAN' => 'Status order sudah selesai atau dibatalkan'];
                continue;
            }

            try {
                $conn->beginTransaction();

                if ($row['STATUS_MONITORING'] === 'BELUM_FINAL' && !empty($row['KUNJUNGAN_FARMASI'])) {
                    // Cek apakah sudah ada item obat terlayani/final di layanan.farmasi
                    $chkStmt = $this->adapter->createStatement(
                        "SELECT COUNT(*) AS CNT FROM layanan.farmasi WHERE KUNJUNGAN = ? AND STATUS = 2",
                        [$row['KUNJUNGAN_FARMASI']]
                    );
                    $chkRow = $chkStmt->execute()->current();
                    if ($chkRow && (int) $chkRow['CNT'] > 0) {
                        $conn->rollback();
                        $dilewati++;
                        $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'DILEWATI', 'PESAN' => 'Sudah ada item obat berstatus final di depo farmasi'];
                        continue;
                    }

                    // Batalkan item draft di layanan.farmasi jika ada
                    $this->adapter->createStatement(
                        "UPDATE layanan.farmasi SET STATUS = 0 WHERE KUNJUNGAN = ? AND STATUS = 1",
                        [$row['KUNJUNGAN_FARMASI']]
                    )->execute();

                    // Batalkan kunjungan farmasi
                    $this->adapter->createStatement(
                        "UPDATE pendaftaran.kunjungan SET STATUS = 0 WHERE NOMOR = ? AND STATUS = 1",
                        [$row['KUNJUNGAN_FARMASI']]
                    )->execute();
                }

                // Batalkan order resep
                $this->adapter->createStatement(
                    "UPDATE layanan.order_resep
                     SET STATUS = 0,
                         KETERANGAN = CONCAT(COALESCE(KETERANGAN, ''), IF(COALESCE(KETERANGAN, '') = '', '', ' | '), '[BATAL MONITORING oleh ID ', ?, ': ', ?, ']')
                     WHERE NOMOR = ? AND STATUS IN (1, 2)",
                    [$userId, $alasan, $nomor]
                )->execute();

                $conn->commit();
                $berhasil++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'BERHASIL', 'PESAN' => 'Berhasil dibatalkan'];
            } catch (\Exception $e) {
                try {
                    $conn->rollback();
                } catch (\Exception $re) {
                }
                $gagal++;
                $detail[] = ['NOMOR' => $nomor, 'STATUS' => 'GAGAL', 'PESAN' => $e->getMessage()];
            }
        }

        return [
            'success' => true,
            'action' => 'batal',
            'total_target' => count($targets),
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'gagal' => $gagal,
            'detail' => $detail
        ];
    }
}
