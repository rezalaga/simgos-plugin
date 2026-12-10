<?php
namespace TarifKorporat\V1\Rest\GrupTarif;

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

    public function writeAudit($entitas, $entitasId, $aksi, $oldData, $newData, $alasan, $userId)
    {
        $this->exec(
            "INSERT INTO tarif_korporat.audit_log (ENTITAS, ENTITAS_ID, AKSI, DATA_LAMA, DATA_BARU, ALASAN, USER_ID)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $entitas,
                (string) $entitasId,
                $aksi,
                $oldData ? json_encode($oldData) : null,
                $newData ? json_encode($newData) : null,
                $alasan,
                (int) $userId,
            ]
        );
    }

    public function loadPenjaminKorporat($params = [])
    {
        $rows = $this->queryAll(
            "SELECT ID, DESKRIPSI
             FROM master.referensi
             WHERE JENIS = 10 AND STATUS = 1 AND ID NOT IN (1, 2)
             ORDER BY DESKRIPSI ASC"
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function loadGrupTarif($params = [])
    {
        $where = ['1=1'];
        $bind = [];
        if (isset($params['STATUS']) && $params['STATUS'] !== '') {
            $where[] = 'g.STATUS = ?';
            $bind[] = (int) $params['STATUS'];
        }
        if (!empty($params['QUERY'])) {
            $q = '%' . trim($params['QUERY']) . '%';
            $where[] = '(g.KODE LIKE ? OR g.NAMA LIKE ?)';
            $bind[] = $q;
            $bind[] = $q;
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT g.*,
                    (SELECT COUNT(*) FROM tarif_korporat.grup_tarif_pks p WHERE p.GRUP_TARIF_ID = g.ID AND p.STATUS = 1) AS JML_PKS,
                    (SELECT COUNT(*) FROM tarif_korporat.grup_tarif_tindakan t WHERE t.GRUP_TARIF_ID = g.ID AND t.STATUS = 1) AS JML_TINDAKAN
             FROM tarif_korporat.grup_tarif g
             WHERE {$wSql}
             ORDER BY g.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function getGrupById($id)
    {
        return $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif WHERE ID = ?", [$id]);
    }

    public function saveGrupTarif($d, $userId)
    {
        $kode = strtoupper(trim($d['KODE'] ?? ''));
        $nama = trim($d['NAMA'] ?? '');
        if ($kode === '' || $nama === '') {
            throw new \InvalidArgumentException('KODE dan NAMA grup tarif wajib diisi');
        }
        $pembulatan = in_array($d['PEMBULATAN'] ?? 'NONE', ['NONE', 'ITEM', 'TOTAL'], true) ? $d['PEMBULATAN'] : 'NONE';
        $adminPersen = (float) ($d['BIAYA_ADMIN_PERSEN'] ?? 0);
        $materaiMin = (float) ($d['BIAYA_MATERAI_MIN_TOTAL'] ?? 5000000);
        $materaiNom = (float) ($d['BIAYA_MATERAI_NOMINAL'] ?? 10000);
        $status = isset($d['STATUS']) ? (int) $d['STATUS'] : 1;
        $desc = trim($d['DESKRIPSI'] ?? '');

        if (!empty($d['ID'])) {
            $id = (int) $d['ID'];
            $old = $this->getGrupById($id);
            $this->exec(
                "UPDATE tarif_korporat.grup_tarif
                 SET KODE=?, NAMA=?, DESKRIPSI=?, PEMBULATAN=?, BIAYA_ADMIN_PERSEN=?, BIAYA_MATERAI_MIN_TOTAL=?, BIAYA_MATERAI_NOMINAL=?, STATUS=?, UPDATED_BY=?
                 WHERE ID=?",
                [$kode, $nama, $desc, $pembulatan, $adminPersen, $materaiMin, $materaiNom, $status, $userId, $id]
            );
            $new = $this->getGrupById($id);
            $this->writeAudit('grup_tarif', $id, 'UPDATE', $old, $new, 'Update grup tarif', $userId);
            return $new;
        }

        $res = $this->exec(
            "INSERT INTO tarif_korporat.grup_tarif
             (KODE, NAMA, DESKRIPSI, PEMBULATAN, BIAYA_ADMIN_PERSEN, BIAYA_MATERAI_MIN_TOTAL, BIAYA_MATERAI_NOMINAL, STATUS, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$kode, $nama, $desc, $pembulatan, $adminPersen, $materaiMin, $materaiNom, $status, $userId]
        );
        $id = (int) $res->getGeneratedValue();
        $new = $this->getGrupById($id);
        $this->writeAudit('grup_tarif', $id, 'CREATE', null, $new, 'Buat grup tarif baru', $userId);
        return $new;
    }

    public function deactivateGrup($id, $userId)
    {
        $old = $this->getGrupById($id);
        $this->exec("UPDATE tarif_korporat.grup_tarif SET STATUS = 0, UPDATED_BY = ? WHERE ID = ?", [$userId, $id]);
        $this->writeAudit('grup_tarif', $id, 'DEACTIVATE', $old, ['STATUS' => 0], 'Nonaktifkan grup tarif', $userId);
    }

    public function loadPks($params = [])
    {
        $where = ['1=1'];
        $bind = [];
        if (!empty($params['GRUP_TARIF_ID'])) {
            $where[] = 'p.GRUP_TARIF_ID = ?';
            $bind[] = (int) $params['GRUP_TARIF_ID'];
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT p.*, g.NAMA AS GRUP_NAMA, r.DESKRIPSI AS PENJAMIN_NAMA,
                    DATEDIFF(p.TANGGAL_SELESAI, CURDATE()) AS SISA_HARI
             FROM tarif_korporat.grup_tarif_pks p
             INNER JOIN tarif_korporat.grup_tarif g ON g.ID = p.GRUP_TARIF_ID
             LEFT JOIN master.referensi r ON r.JENIS = 10 AND r.ID = p.PENJAMIN
             WHERE {$wSql}
             ORDER BY p.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function savePks($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $penjamin = (int) ($d['PENJAMIN'] ?? 0);
        $noPks = trim($d['NOMOR_PKS'] ?? '');
        $tglMulai = substr(trim($d['TANGGAL_MULAI'] ?? ''), 0, 10);
        $tglSelesai = substr(trim($d['TANGGAL_SELESAI'] ?? ''), 0, 10);

        if ($grupId <= 0 || $penjamin <= 2 || $noPks === '' || $tglMulai === '' || $tglSelesai === '') {
            throw new \InvalidArgumentException('Grup tarif, penjamin (non-Umum/BPJS), nomor PKS, dan periode wajib diisi');
        }

        $res = $this->exec(
            "INSERT INTO tarif_korporat.grup_tarif_pks
             (GRUP_TARIF_ID, PENJAMIN, NOMOR_PKS, TANGGAL_MULAI, TANGGAL_SELESAI, PIC_NAMA, PIC_TELEPON, ALAMAT_TAGIH, NPWP, JATUH_TEMPO_HARI, VERSI, STATUS, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $grupId,
                $penjamin,
                $noPks,
                $tglMulai,
                $tglSelesai,
                trim($d['PIC_NAMA'] ?? ''),
                trim($d['PIC_TELEPON'] ?? ''),
                trim($d['ALAMAT_TAGIH'] ?? ''),
                trim($d['NPWP'] ?? ''),
                (int) ($d['JATUH_TEMPO_HARI'] ?? 30),
                (int) ($d['VERSI'] ?? 1),
                isset($d['STATUS']) ? (int) $d['STATUS'] : 1,
                $userId,
            ]
        );
        $id = (int) $res->getGeneratedValue();
        $row = $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif_pks WHERE ID = ?", [$id]);
        $this->writeAudit('grup_tarif_pks', $id, 'CREATE', null, $row, 'Tambah kontrak PKS', $userId);
        return $row;
    }

    public function loadAturan($params = [])
    {
        $where = ['a.STATUS = 1'];
        $bind = [];
        if (!empty($params['GRUP_TARIF_ID'])) {
            $where[] = 'a.GRUP_TARIF_ID = ?';
            $bind[] = (int) $params['GRUP_TARIF_ID'];
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT a.*, g.NAMA AS GRUP_NAMA
             FROM tarif_korporat.grup_tarif_aturan a
             INNER JOIN tarif_korporat.grup_tarif g ON g.ID = a.GRUP_TARIF_ID
             WHERE {$wSql}
             ORDER BY a.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function saveAturan($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $kat = strtoupper(trim($d['KATEGORI'] ?? 'TINDAKAN'));
        $tipe = strtoupper(trim($d['TIPE_NILAI'] ?? 'DISKON_PERSEN'));
        $nilai = (float) ($d['NILAI'] ?? 0);
        $beban = strtoupper(trim($d['BEBAN_KOMPONEN'] ?? 'PROPORSIONAL'));

        if ($grupId <= 0) {
            throw new \InvalidArgumentException('GRUP_TARIF_ID wajib diisi');
        }
        $res = $this->exec(
            "INSERT INTO tarif_korporat.grup_tarif_aturan
             (GRUP_TARIF_ID, KATEGORI, TIPE_NILAI, NILAI, BEBAN_KOMPONEN, KETERANGAN, STATUS, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)",
            [$grupId, $kat, $tipe, $nilai, $beban, trim($d['KETERANGAN'] ?? ''), $userId]
        );
        $id = (int) $res->getGeneratedValue();
        $row = $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif_aturan WHERE ID = ?", [$id]);
        $this->writeAudit('grup_tarif_aturan', $id, 'CREATE', null, $row, 'Tambah aturan diskon/margin', $userId);
        return $row;
    }

    public function loadPaket($params = [])
    {
        $where = ['p.STATUS = 1'];
        $bind = [];
        if (!empty($params['GRUP_TARIF_ID'])) {
            $where[] = 'p.GRUP_TARIF_ID = ?';
            $bind[] = (int) $params['GRUP_TARIF_ID'];
        }
        $wSql = implode(' AND ', $where);
        $rows = $this->queryAll(
            "SELECT p.*, g.NAMA AS GRUP_NAMA
             FROM tarif_korporat.grup_tarif_paket p
             INNER JOIN tarif_korporat.grup_tarif g ON g.ID = p.GRUP_TARIF_ID
             WHERE {$wSql}
             ORDER BY p.ID DESC",
            $bind
        );
        return ['total' => count($rows), 'data' => $rows];
    }

    public function savePaket($d, $userId)
    {
        $grupId = (int) ($d['GRUP_TARIF_ID'] ?? 0);
        $kode = strtoupper(trim($d['KODE_PAKET'] ?? ''));
        $nama = trim($d['NAMA_PAKET'] ?? '');
        $harga = (float) ($d['HARGA_PAKET'] ?? 0);

        if ($grupId <= 0 || $kode === '' || $nama === '') {
            throw new \InvalidArgumentException('GRUP_TARIF_ID, KODE_PAKET, dan NAMA_PAKET wajib diisi');
        }
        $res = $this->exec(
            "INSERT INTO tarif_korporat.grup_tarif_paket
             (GRUP_TARIF_ID, KODE_PAKET, NAMA_PAKET, HARGA_PAKET, DESKRIPSI, STATUS, CREATED_BY)
             VALUES (?, ?, ?, ?, ?, 1, ?)",
            [$grupId, $kode, $nama, $harga, trim($d['DESKRIPSI'] ?? ''), $userId]
        );
        $id = (int) $res->getGeneratedValue();
        $row = $this->queryOne("SELECT * FROM tarif_korporat.grup_tarif_paket WHERE ID = ?", [$id]);
        $this->writeAudit('grup_tarif_paket', $id, 'CREATE', null, $row, 'Tambah paket korporat/MCU', $userId);
        return $row;
    }

    public function loadAuditLog($params = [])
    {
        $rows = $this->queryAll(
            "SELECT a.*, p.NAMA AS USER_NAMA
             FROM tarif_korporat.audit_log a
             LEFT JOIN aplikasi.pengguna p ON p.ID = a.USER_ID
             ORDER BY a.ID DESC
             LIMIT 100"
        );
        return ['total' => count($rows), 'data' => $rows];
    }
}
