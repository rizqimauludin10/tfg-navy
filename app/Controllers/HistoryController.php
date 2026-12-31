<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\UnitHistoryModel;
use App\Models\UnitModel;

class HistoryController extends BaseController
{
    protected $historyModel;
    protected $unitModel;

    public function __construct()
    {
        $this->historyModel = new UnitHistoryModel();
        $this->unitModel    = new UnitModel();
    }

    public function index()
    {
        $data = [
            'title' => 'History',
            'units' => $this->unitModel->getAllWithType(),
        ];
        return view('history/index', $data);
    }

    // API — ambil histori dengan filter
    public function getHistory()
    {
        $unitId = $this->request->getGet('unit_id');
        $limit  = $this->request->getGet('limit') ?? 50;
        $date   = $this->request->getGet('date');

        $builder = $this->historyModel
        ->select('unit_history.*, units.name as unit_name,
                unit_types.name as type_name,
                unit_types.color,                    
                users.name as moved_by_name')
        ->join('units',      'units.id = unit_history.unit_id',    'left')
        ->join('unit_types', 'unit_types.id = units.unit_type_id', 'left')
        ->join('users',      'users.id = unit_history.moved_by',   'left')
        ->orderBy('unit_history.timestamp', 'DESC');

        if ($unitId) $builder->where('unit_history.unit_id', $unitId);
        if ($date)   $builder->where('DATE(unit_history.timestamp)', $date);

        $history = $builder->findAll($limit);

        return $this->response->setJSON([
            'status'  => 'ok',
            'history' => $history,
        ]);
    }

    // Reset semua history
    public function resetAll()
    {
        // Hanya superadmin
        if (session()->get('role') !== 'superadmin') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak.',
            ]);
        }

        $db = \Config\Database::connect();

        // Hapus semua history
        $db->table('unit_history')->truncate();

        // Reset has_start_point semua unit
        $db->table('units')->where('id >', 0)->update(['has_start_point' => 0]);

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'Semua history berhasil direset!',
        ]);
    }

    // Reset history per unit
    public function resetByUnit($unitId)
    {
        // Hanya superadmin & admin
        if (!in_array(session()->get('role'), ['superadmin', 'admin'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak.',
            ]);
        }

        $db = \Config\Database::connect();

        // Hapus history unit ini
        $db->table('unit_history')->where('unit_id', $unitId)->delete();

        // Reset has_start_point unit ini
        $db->table('units')->where('id', $unitId)->update(['has_start_point' => 0]);

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'History unit berhasil direset!',
        ]);
    }
}