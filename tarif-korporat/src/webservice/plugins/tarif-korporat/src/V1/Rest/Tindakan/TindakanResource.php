<?php
namespace TarifKorporat\V1\Rest\Tindakan;

use Laminas\ApiTools\ApiProblem\ApiProblem;
use DBService\Resource;

class TindakanResource extends Resource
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
        $type = isset($p['TYPE']) ? strtolower(trim($p['TYPE'])) : 'mapping';
        if ($type === 'master_tindakan') {
            $res = $this->service->searchMasterTindakan($p);
        } else {
            $res = $this->service->loadMappingTindakan($p);
        }
        return [
            'success' => true,
            'total' => $res['total'],
            'data' => $res['data'],
        ];
    }

    public function create($data)
    {
        $d = json_decode(json_encode($data), true);
        $action = strtolower(trim($d['ACTION'] ?? 'save'));
        $userId = isset($this->user) ? (int) $this->user : 0;

        if ($action === 'approve' || $action === 'reject') {
            if (!$this->isAllowPrivilage('90500103')) {
                return new ApiProblem(403, 'Anda tidak memiliki hak akses Approval Tarif & Diskon (90500103)');
            }
            $res = $this->service->processApproval((int) ($d['ID'] ?? 0), $action, $userId);
            return ['success' => true, 'data' => $res];
        }

        if (!$this->isAllowPrivilage('90500102')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Master Tindakan Korporat (90500102)');
        }

        try {
            $res = $this->service->saveMappingTindakan($d, $userId);
            return ['success' => true, 'data' => $res];
        } catch (\InvalidArgumentException $e) {
            return new ApiProblem(400, $e->getMessage());
        }
    }

    public function delete($id)
    {
        if (!$this->isAllowPrivilage('90500102')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Master Tindakan Korporat (90500102)');
        }
        $userId = isset($this->user) ? (int) $this->user : 0;
        $this->service->deleteMapping((int) $id, $userId);
        return ['success' => true];
    }
}
