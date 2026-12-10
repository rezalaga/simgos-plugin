<?php
namespace TarifKorporat\V1\Rest\Invoice;

use Laminas\ApiTools\ApiProblem\ApiProblem;
use DBService\Resource;

class InvoiceResource extends Resource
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
        $type = strtolower(trim($p['TYPE'] ?? 'invoice'));

        if ($type === 'kandidat') {
            $res = $this->service->loadKandidatTagihan($p);
        } elseif ($type === 'detail') {
            $res = $this->service->loadInvoiceDetail((int) ($p['INVOICE_ID'] ?? 0));
        } elseif ($type === 'pembayaran') {
            $res = $this->service->loadPembayaran((int) ($p['INVOICE_ID'] ?? 0));
        } elseif ($type === 'laporan_rekap' || $type === 'laporan_aging' || $type === 'laporan_selisih') {
            if (!$this->isAllowPrivilage('90500106')) {
                return new ApiProblem(403, 'Anda tidak memiliki hak akses Laporan Korporat (90500106)');
            }
            $res = $this->service->loadLaporan($type, $p);
        } else {
            $res = $this->service->loadInvoices($p);
        }

        return [
            'success' => true,
            'total' => $res['total'],
            'data' => $res['data'],
            'summary' => $res['summary'] ?? null,
        ];
    }

    public function create($data)
    {
        $d = json_decode(json_encode($data), true);
        $action = strtolower(trim($d['ACTION'] ?? ''));
        $userId = isset($this->user) ? (int) $this->user : 0;

        try {
            if ($action === 'berkas_gl') {
                if (!$this->isAllowPrivilage('90500105')) {
                    return new ApiProblem(403, 'Anda tidak memiliki hak akses Verifikasi Berkas & GL (90500105)');
                }
                return ['success' => true, 'data' => $this->service->saveBerkasGl($d, $userId)];
            }

            if ($action === 'pelunasan') {
                if (!$this->isAllowPrivilage('90500105')) {
                    return new ApiProblem(403, 'Anda tidak memiliki hak akses Pelunasan Piutang (90500105)');
                }
                return ['success' => true, 'data' => $this->service->savePelunasan($d, $userId)];
            }

            if (!$this->isAllowPrivilage('90500104')) {
                return new ApiProblem(403, 'Anda tidak memiliki hak akses Invoice Perusahaan (90500104)');
            }

            if ($action === 'generate') {
                return ['success' => true, 'data' => $this->service->generateInvoice($d, $userId)];
            }
            if ($action === 'terbit' || $action === 'batal' || $action === 'dispute') {
                return ['success' => true, 'data' => $this->service->updateInvoiceStatus((int) ($d['INVOICE_ID'] ?? 0), $action, $d['CATATAN'] ?? '', $userId)];
            }
            if ($action === 'nota_kredit') {
                return ['success' => true, 'data' => $this->service->createNotaKredit($d, $userId)];
            }

            return new ApiProblem(400, 'ACTION tidak dikenal');
        } catch (\InvalidArgumentException $e) {
            return new ApiProblem(400, $e->getMessage());
        } catch (\Throwable $e) {
            return new ApiProblem(500, 'Gagal memproses invoice: ' . $e->getMessage());
        }
    }
}
