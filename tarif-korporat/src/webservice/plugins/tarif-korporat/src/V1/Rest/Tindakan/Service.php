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

    private function exec($sql, $bind = [])
    {
        $stmt = $this->adapter->query($sql);
        return $stmt->execute($bind);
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

    public function loadMappingTindakan($params = [])
    {
        $where = ['gt.STATUS = 1'];
        $bind = [];
        if (!empty($params['GRUP_TARIF_ID'])) {
            $where[] = 'gt.GRUP_TARIF_ID = ?';
            $bind[] = (int) $params['GRUP_TARIF_ID'];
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
                    COALESCE((SELECT tt.TARIF FROM master.tarif_tindakan tt WHERE tt.TINDAKAN = gt.TINDAKAN AND tt.STATUS = 1 AND (gt.KELAS = 0 OR tt.KELAS = gt.KELAS) ORDER BY tt.ID DESC LIMIT 1), 0) AS TARIF_UMUM
             FROM tarif_korporat.grup_tarif_tindakan gt
             INNER JOIN tarif_korporat.grup_tarif g ON g.ID = gt.GRUP_TARIF_ID
             LEFT JOIN master.tindakan t ON t.ID = gt.TINDAKAN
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

        $rows = $this->queryAll(
            "SELECT * FROM tarif_korporat.grup_tarif_tindakan WHERE GRUP_TARIF_ID = ? AND TINDAKAN = ? AND KELAS = ?",
            [$grupId, $tindakan, $kelas]
        );
        return $rows[0] ?? null;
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
        $rows = $this->queryAll("SELECT * FROM tarif_korporat.grup_tarif_tindakan WHERE ID = ?", [$id]);
        return $rows[0] ?? null;
    }

    public function deleteMapping($id, $userId)
    {
        $this->exec("UPDATE tarif_korporat.grup_tarif_tindakan SET STATUS = 0 WHERE ID = ?", [$id]);
    }
}
