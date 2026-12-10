<?php
namespace TarifKorporat\V1\Rest\Tindakan;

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

    public function loadReferensi()
    {
        $kelas = $this->queryAll(
            "SELECT ID, DESKRIPSI FROM master.referensi WHERE JENIS = 19 AND STATUS = 1 ORDER BY ID ASC"
        );
        $jenis = $this->queryAll(
            "SELECT DISTINCT t.JENIS AS ID, COALESCE(r.DESKRIPSI, CONCAT('Jenis ', t.JENIS)) AS DESKRIPSI
             FROM master.tindakan t
             LEFT JOIN master.referensi r ON r.JENIS = 74 AND r.ID = t.JENIS
             WHERE t.STATUS = 1
             ORDER BY t.JENIS ASC"
        );
        return [
            'total' => 1,
            'data' => [
                'kelas' => $kelas,
                'jenis' => $jenis,
            ],
        ];
    }

    public function searchMasterTindakan($params = [])
    {
        $where = ['t.STATUS = 1'];
        $bind = [];
        if (!empty($params['QUERY'])) {
            $where[] = 't.NAMA LIKE ?';
            $bind[] = '%' . trim($params['QUERY']) . '%';
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT t.ID, t.NAMA, t.JENIS,
                    COALESCE((SELECT tt.TARIF FROM master.tarif_tindakan tt WHERE tt.TINDAKAN = t.ID AND tt.STATUS = 1 ORDER BY tt.KELAS ASC, tt.ID DESC LIMIT 1), 0) AS TARIF_DASAR
             FROM master.tindakan t
             WHERE {$wSql}
             ORDER BY t.NAMA ASC
             LIMIT 50",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function browseMasterWithMapping($params = [])
    {
        $grupId = (int) ($params['GRUP_TARIF_ID'] ?? 0);
        $kelas = isset($params['KELAS']) && $params['KELAS'] !== '' ? (int) $params['KELAS'] : 0;
        $start = max(0, (int) ($params['start'] ?? 0));
        $limit = max(1, min(100, (int) ($params['limit'] ?? 25)));

        $where = ['t.STATUS = 1'];
        $bindWhere = [];
        if (isset($params['JENIS']) && $params['JENIS'] !== '' && (int) $params['JENIS'] >= 0) {
            $where[] = 't.JENIS = ?';
            $bindWhere[] = (int) $params['JENIS'];
        }
        if (!empty($params['QUERY'])) {
            $where[] = 't.NAMA LIKE ?';
            $bindWhere[] = '%' . trim($params['QUERY']) . '%';
        }
        $wSql = implode(' AND ', $where);

        $cntRow = $this->queryOne("SELECT COUNT(*) AS CNT FROM master.tindakan t WHERE {$wSql}", $bindWhere);
        $total = (int) ($cntRow['CNT'] ?? 0);

        $sql = "SELECT t.ID AS TINDAKAN, t.NAMA AS TINDAKAN_NAMA, t.JENIS,
                       COALESCE(rj.DESKRIPSI, CONCAT('Jenis ', t.JENIS)) AS JENIS_NAMA,
                       ? AS KELAS,
                       COALESCE((SELECT tt.TARIF FROM master.tarif_tindakan tt WHERE tt.TINDAKAN = t.ID AND tt.STATUS = 1 AND tt.KELAS = ? ORDER BY tt.ID DESC LIMIT 1),
                                (SELECT tt2.TARIF FROM master.tarif_tindakan tt2 WHERE tt2.TINDAKAN = t.ID AND tt2.STATUS = 1 ORDER BY tt2.KELAS ASC, tt2.ID DESC LIMIT 1), 0) AS TARIF_UMUM,
                       gt.ID, gt.GRUP_TARIF_ID, g.NAMA AS GRUP_NAMA,
                       COALESCE(gt.TIPE_TARIF, 'BELUM_DIMAPPING') AS TIPE_TARIF,
                       COALESCE(gt.TARIF_TETAP, 0) AS TARIF_TETAP,
                       COALESCE(gt.PERSENTASE, 0) AS PERSENTASE,
                       COALESCE(gt.DIKECUALIKAN, 0) AS DIKECUALIKAN,
                       COALESCE(gt.BEBAN_KOMPONEN, 'PROPORSIONAL') AS BEBAN_KOMPONEN,
                       COALESCE(gt.APPROVAL_STATUS, '-') AS APPROVAL_STATUS
                FROM master.tindakan t
                LEFT JOIN master.referensi rj ON rj.JENIS = 74 AND rj.ID = t.JENIS
                LEFT JOIN tarif_korporat.grup_tarif_tindakan gt
                       ON gt.TINDAKAN = t.ID AND gt.GRUP_TARIF_ID = ? AND gt.KELAS = ? AND gt.STATUS = 1
                LEFT JOIN tarif_korporat.grup_tarif g ON g.ID = gt.GRUP_TARIF_ID
                WHERE {$wSql}
                ORDER BY t.NAMA ASC
                LIMIT {$limit} OFFSET {$start}";

        $bind = array_merge([$kelas, $kelas, $grupId, $kelas], $bindWhere);
        $rows = $this->queryAll($sql, $bind);

        return ['total' => $total, 'data' => $rows];
    }

    public function loadMappingTindakan($params = [])
    {
        $where = ['gt.STATUS = 1'];
        $bind = [];
        if (!empty($params['GRUP_TARIF_ID'])) {
            $where[] = 'gt.GRUP_TARIF_ID = ?';
            $bind[] = (int) $params['GRUP_TARIF_ID'];
        }
        if (isset($params['KELAS']) && $params['KELAS'] !== '') {
            $where[] = 'gt.KELAS = ?';
            $bind[] = (int) $params['KELAS'];
        }
        if (!empty($params['APPROVAL_STATUS'])) {
            $where[] = 'gt.APPROVAL_STATUS = ?';
            $bind[] = strtoupper(trim($params['APPROVAL_STATUS']));
        }
        if (!empty($params['QUERY'])) {
            $where[] = '(t.NAMA LIKE ? OR g.NAMA LIKE ?)';
            $q = '%' . trim($params['QUERY']) . '%';
            $bind[] = $q;
            $bind[] = $q;
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT gt.*, g.NAMA AS GRUP_NAMA, t.NAMA AS TINDAKAN_NAMA,
                    COALESCE(rj.DESKRIPSI, CONCAT('Jenis ', t.JENIS)) AS JENIS_NAMA,
                    COALESCE((SELECT tt.TARIF FROM master.tarif_tindakan tt WHERE tt.TINDAKAN = gt.TINDAKAN AND tt.STATUS = 1 AND (gt.KELAS = 0 OR tt.KELAS = gt.KELAS) ORDER BY tt.ID DESC LIMIT 1), 0) AS TARIF_UMUM
             FROM tarif_korporat.grup_tarif_tindakan gt
             INNER JOIN tarif_korporat.grup_tarif g ON g.ID = gt.GRUP_TARIF_ID
             LEFT JOIN master.tindakan t ON t.ID = gt.TINDAKAN
             LEFT JOIN master.referensi rj ON rj.JENIS = 74 AND rj.ID = t.JENIS
             WHERE {$wSql}
             ORDER BY gt.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function saveMappingTindakan($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $tindakan = (int) ($d['TINDAKAN'] ?? 0);
        $kelas = (int) ($d['KELAS'] ?? 0);
        $tipe = strtoupper(trim($d['TIPE_TARIF'] ?? 'NOMINAL_TETAP'));
        $tarifTetap = (float) ($d['TARIF_TETAP'] ?? 0);
        $persen = (float) ($d['PERSENTASE'] ?? 0);
        $dikecualikan = !empty($d['DIKECUALIKAN']) ? 1 : 0;
        $beban = strtoupper(trim($d['BEBAN_KOMPONEN'] ?? 'PROPORSIONAL'));

        if ($grupId <= 0 || $tindakan <= 0) {
            throw new \InvalidArgumentException('GRUP_TARIF_ID dan TINDAKAN wajib diisi');
        }
        if (!in_array($tipe, ['NOMINAL_TETAP', 'DISKON_PERSEN', 'MARKUP_PERSEN'], true)) {
            $tipe = 'NOMINAL_TETAP';
        }

        // Diskon > 20% otomatis membutuhkan approval supervisor
        $approvalStatus = ($tipe === 'DISKON_PERSEN' && $persen > 20) ? 'PENDING' : 'APPROVED';

        $this->exec(
            "INSERT INTO tarif_korporat.grup_tarif_tindakan
             (GRUP_TARIF_ID, TINDAKAN, KELAS, TIPE_TARIF, TARIF_TETAP, PERSENTASE, DIKECUALIKAN, BEBAN_KOMPONEN, APPROVAL_STATUS, STATUS, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE
             TIPE_TARIF = VALUES(TIPE_TARIF),
             TARIF_TETAP = VALUES(TARIF_TETAP),
             PERSENTASE = VALUES(PERSENTASE),
             DIKECUALIKAN = VALUES(DIKECUALIKAN),
             BEBAN_KOMPONEN = VALUES(BEBAN_KOMPONEN),
             APPROVAL_STATUS = VALUES(APPROVAL_STATUS),
             STATUS = 1",
            [$grupId, $tindakan, $kelas, $tipe, $tarifTetap, $persen, $dikecualikan, $beban, $approvalStatus, $userId]
        );

        return $this->queryOne(
            "SELECT * FROM tarif_korporat.grup_tarif_tindakan WHERE GRUP_TARIF_ID = ? AND TINDAKAN = ? AND KELAS = ?",
            [$grupId, $tindakan, $kelas]
        );
    }

    public function bulkImportFromMaster($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $kelas = (int) ($d['KELAS'] ?? 0);
        $tipe = strtoupper(trim($d['TIPE_TARIF'] ?? 'DISKON_PERSEN'));
        $persen = (float) ($d['PERSENTASE'] ?? 0);
        $beban = strtoupper(trim($d['BEBAN_KOMPONEN'] ?? 'PROPORSIONAL'));
        $onlyUnmapped = !empty($d['ONLY_UNMAPPED']);

        if ($grupId <= 0) {
            throw new \InvalidArgumentException('GRUP_TARIF_ID wajib dipilih');
        }
        if (!in_array($tipe, ['NOMINAL_TETAP', 'DISKON_PERSEN', 'MARKUP_PERSEN'], true)) {
            throw new \InvalidArgumentException('TIPE_TARIF tidak valid');
        }

        $approvalStatus = ($tipe === 'DISKON_PERSEN' && $persen > 20) ? 'PENDING' : 'APPROVED';
        $where = ['t.STATUS = 1'];
        $bind = [$grupId, $kelas, $tipe, $persen, $beban, $approvalStatus, $userId, $kelas];

        if (isset($d['JENIS']) && $d['JENIS'] !== '' && (int) $d['JENIS'] >= 0) {
            $where[] = 't.JENIS = ?';
            $bind[] = (int) $d['JENIS'];
        }
        if ($onlyUnmapped) {
            $where[] = 'NOT EXISTS (SELECT 1 FROM tarif_korporat.grup_tarif_tindakan ex WHERE ex.GRUP_TARIF_ID = ? AND ex.TINDAKAN = t.ID AND ex.KELAS = ? AND ex.STATUS = 1)';
            $bind[] = $grupId;
            $bind[] = $kelas;
        }
        $wSql = implode(' AND ', $where);

        $sql = "INSERT INTO tarif_korporat.grup_tarif_tindakan
                (GRUP_TARIF_ID, TINDAKAN, KELAS, TIPE_TARIF, TARIF_TETAP, PERSENTASE, DIKECUALIKAN, BEBAN_KOMPONEN, APPROVAL_STATUS, STATUS, CREATED_BY)
                SELECT ?, t.ID, ?, ?,
                       COALESCE((SELECT tt.TARIF FROM master.tarif_tindakan tt WHERE tt.TINDAKAN = t.ID AND tt.STATUS = 1 AND tt.KELAS = ? ORDER BY tt.ID DESC LIMIT 1),
                                (SELECT tt2.TARIF FROM master.tarif_tindakan tt2 WHERE tt2.TINDAKAN = t.ID AND tt2.STATUS = 1 ORDER BY tt2.KELAS ASC, tt2.ID DESC LIMIT 1), 0),
                       ?, 0, ?, ?, 1, ?
                FROM master.tindakan t
                WHERE {$wSql}
                ON DUPLICATE KEY UPDATE
                TIPE_TARIF = VALUES(TIPE_TARIF),
                TARIF_TETAP = VALUES(TARIF_TETAP),
                PERSENTASE = VALUES(PERSENTASE),
                BEBAN_KOMPONEN = VALUES(BEBAN_KOMPONEN),
                APPROVAL_STATUS = VALUES(APPROVAL_STATUS),
                STATUS = 1";

        // Reorder bind to match SELECT placeholders + WHERE placeholders
        $selectBind = [
            $grupId,
            $kelas,
            $tipe,
            $kelas,
            $persen,
            $beban,
            $approvalStatus,
            $userId,
        ];
        $whereBind = [];
        if (isset($d['JENIS']) && $d['JENIS'] !== '' && (int) $d['JENIS'] >= 0) {
            $whereBind[] = (int) $d['JENIS'];
        }
        if ($onlyUnmapped) {
            $whereBind[] = $grupId;
            $whereBind[] = $kelas;
        }

        $res = $this->exec($sql, array_merge($selectBind, $whereBind));
        return [
            'affected_rows' => $res->getAffectedRows(),
            'grup_tarif_id' => $grupId,
            'kelas' => $kelas,
        ];
    }

    public function processApproval($id, $action, $userId)
    {
        $status = ($action === 'approve') ? 'APPROVED' : 'REJECTED';
        $this->exec(
            "UPDATE tarif_korporat.grup_tarif_tindakan
             SET APPROVAL_STATUS = ?, APPROVED_BY = ?, APPROVED_AT = NOW()
             WHERE ID = ?",
            [$status, $userId, $id]
        );
        return $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif_tindakan WHERE ID = ?", [$id]);
    }

    public function deleteMapping($id, $userId)
    {
        $this->exec("UPDATE tarif_korporat.grup_tarif_tindakan SET STATUS = 0 WHERE ID = ?", [$id]);
    }
}
