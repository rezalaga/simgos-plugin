<?php
namespace TarifKorporat\V1\Rest\GrupTarif;

use Laminas\ApiTools\ApiProblem\ApiProblem;
use DBService\Resource;

class GrupTarifResource extends Resource
{
    public function __construct()
    {
        parent::__construct();
        $this->service = new Service();
        $this->disconnectAfterRequest = false;
    }

    public function fetchAll($params = [])
    {
        if (!$this->isAllowPrivilage('905001')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Grup Tarif Perusahaan (905001)');
        }

        $p = (array) $params;
        $type = isset($p['TYPE']) ? strtolower(trim($p['TYPE'])) : 'grup';

        if ($type === 'pks') {
            $res = $this->service->loadPks($p);
        } elseif ($type === 'aturan') {
            $res = $this->service->loadAturan($p);
        } elseif ($type === 'paket') {
            $res = $this->service->loadPaket($p);
        } elseif ($type === 'penjamin') {
            $res = $this->service->loadPenjaminKorporat($p);
        } elseif ($type === 'audit') {
            $res = $this->service->loadAuditLog($p);
        } else {
            $res = $this->service->loadGrupTarif($p);
        }

        return [
            'success' => true,
            'total' => $res['total'],
            'data' => $res['data'],
        ];
    }

    public function fetch($id)
    {
        if (!$this->isAllowPrivilage('905001')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Grup Tarif Perusahaan (905001)');
        }
        $row = $this->service->getGrupById((int) $id);
        if (!$row) {
            return new ApiProblem(404, 'Grup tarif tidak ditemukan');
        }
        return ['success' => true, 'data' => $row];
    }

    public function create($data)
    {
        if (!$this->isAllowPrivilage('90500101')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Master Grup Tarif & PKS (90500101)');
        }

        $d = json_decode(json_encode($data), true);
        $type = isset($d['TYPE']) ? strtolower(trim($d['TYPE'])) : 'grup';
        $userId = isset($this->user) ? (int) $this->user : 0;

        try {
            if ($type === 'pks') {
                $res = $this->service->savePks($d, $userId);
            } elseif ($type === 'aturan') {
                $res = $this->service->saveAturan($d, $userId);
            } elseif ($type === 'paket') {
                $res = $this->service->savePaket($d, $userId);
            } else {
                $res = $this->service->saveGrupTarif($d, $userId);
            }
            return ['success' => true, 'data' => $res];
        } catch (\InvalidArgumentException $e) {
            return new ApiProblem(400, $e->getMessage());
        } catch (\Throwable $e) {
            return new ApiProblem(500, 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function update($id, $data)
    {
        if (!$this->isAllowPrivilage('90500101')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Master Grup Tarif & PKS (90500101)');
        }
        $d = json_decode(json_encode($data), true);
        $d['ID'] = (int) $id;
        return $this->create($d);
    }

    public function delete($id)
    {
        if (!$this->isAllowPrivilage('90500101')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Master Grup Tarif & PKS (90500101)');
        }
        $userId = isset($this->user) ? (int) $this->user : 0;
        $this->service->deactivateGrup((int) $id, $userId);
        return ['success' => true];
    }
}
