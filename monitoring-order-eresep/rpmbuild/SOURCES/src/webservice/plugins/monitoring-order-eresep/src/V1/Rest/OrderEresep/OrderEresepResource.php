<?php
namespace MonitoringOrderEresep\V1\Rest\OrderEresep;

use Laminas\ApiTools\ApiProblem\ApiProblem;
use DBService\Resource;

class OrderEresepResource extends Resource
{
    public function __construct()
    {
        parent::__construct();
        $this->service = new Service();
        $this->disconnectAfterRequest = false;
    }

    public function fetchAll($params = [])
    {
        if (!$this->isAllowPrivilage('900001')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Monitoring Order E-Resep (900001)');
        }

        $paramsArray = (array) $params;
        $result = $this->service->loadMonitoring($paramsArray);

        return [
            "success" => true,
            "total" => $result['total'],
            "data" => $result['data'],
            "summary" => $result['summary']
        ];
    }

    public function fetch($id)
    {
        if (!$this->isAllowPrivilage('900001')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Monitoring Order E-Resep (900001)');
        }

        $row = $this->service->loadSingle($id);
        if (!$row) {
            return new ApiProblem(404, 'Order E-Resep tidak ditemukan');
        }

        return [
            "success" => true,
            "data" => $row
        ];
    }

    public function create($data)
    {
        if (!$this->isAllowPrivilage('900001')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Monitoring Order E-Resep (900001)');
        }

        $d = json_decode(json_encode($data), true);
        $action = isset($d['ACTION']) ? strtolower(trim($d['ACTION'])) : '';
        $mode = isset($d['MODE']) ? strtolower(trim($d['MODE'])) : 'selected';
        $items = isset($d['ITEMS']) && is_array($d['ITEMS']) ? $d['ITEMS'] : [];
        $filters = isset($d['FILTERS']) && is_array($d['FILTERS']) ? $d['FILTERS'] : [];
        $alasan = isset($d['ALASAN']) ? trim($d['ALASAN']) : '';

        if (!in_array($action, ['final', 'batal'], true)) {
            return new ApiProblem(400, 'Parameter ACTION harus bernilai final atau batal');
        }

        if ($action === 'final' && !$this->isAllowPrivilage('90000101')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Finalisasi Order E-Resep (90000101)');
        }

        if ($action === 'batal' && !$this->isAllowPrivilage('90000102')) {
            return new ApiProblem(403, 'Anda tidak memiliki hak akses Pembatalan Order E-Resep (90000102)');
        }

        if ($action === 'batal' && $alasan === '') {
            return new ApiProblem(400, 'Alasan pembatalan wajib diisi');
        }

        if ($mode === 'selected' && empty($items)) {
            return new ApiProblem(400, 'Pilih minimal satu order e-resep terlebih dahulu');
        }

        $userId = (int) $this->user;

        if ($action === 'final') {
            return $this->service->batchFinal($mode, $items, $filters, $userId);
        }

        return $this->service->batchBatal($mode, $items, $filters, $alasan, $userId);
    }

    public function delete($id)
    {
        return new ApiProblem(405, 'Method DELETE not supported');
    }

    public function deleteList($data)
    {
        return new ApiProblem(405, 'Method DELETE not supported');
    }

    public function patch($id, $data)
    {
        return new ApiProblem(405, 'Method PATCH not supported');
    }

    public function update($id, $data)
    {
        return new ApiProblem(405, 'Method PUT not supported');
    }
}
