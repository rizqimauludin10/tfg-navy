<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UnitModel;
use App\Models\UnitHistoryModel;
use App\Models\MapModel;

class UnitController extends BaseController
{
    protected $unitModel;
    protected $historyModel;
    protected $mapModel;

    public function __construct()
    {
        $this->unitModel    = new UnitModel();
        $this->historyModel = new UnitHistoryModel();
        $this->mapModel     = new MapModel();

        // Pastikan kolom lat dan lng tersedia di unit_history
        $db = \Config\Database::connect();
        if (!$db->fieldExists('lat', 'unit_history')) {
            $forge = \Config\Database::forge();
            $forge->addColumn('unit_history', [
                'lat' => ['type' => 'DECIMAL', 'constraint' => '10,8', 'null' => true, 'after' => 'pos_y'],
                'lng' => ['type' => 'DECIMAL', 'constraint' => '11,8', 'null' => true, 'after' => 'lat'],
            ]);
        }
    }

    // API — ambil semua unit aktif
    public function getAll()
    {
        $map   = $this->mapModel->getActiveMap();
        $mapId = $map ? $map['id'] : null;
        $units = $this->unitModel->getAllWithType($mapId);

        return $this->response->setJSON([
            'status' => 'ok',
            'units'  => $units,
        ]);
    }

    // API — tambah unit baru
    public function store()
    {
        $map = $this->mapModel->getActiveMap();
        if (!$map) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada peta aktif.',
            ]);
        }

        $json        = $this->request->getJSON();
        $name        = $json->name        ?? '';
        $typeId      = $json->unit_type_id ?? null;
        $description = $json->description  ?? '';
        $isGoogle    = $map['map_type'] === 'google';

        if (empty($name) || empty($typeId)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Nama dan jenis unsur wajib diisi.',
            ]);
        }

        $insertData = [
            'name'         => $name,
            'description'  => $description,
            'unit_type_id' => $typeId,
            'map_id'       => $map['id'],
            'status'       => 'active',
            'created_by'   => session()->get('user_id'),
            'created_at'   => date('Y-m-d H:i:s'),
        ];

        if ($isGoogle) {
            // Default ke center peta Google Maps
            $insertData['lat']   = $json->lat ?? $map['gmap_lat'];
            $insertData['lng']   = $json->lng ?? $map['gmap_lng'];
            $insertData['pos_x'] = 0.5;
            $insertData['pos_y'] = 0.5;
        } else {
            $insertData['pos_x'] = 0.5;
            $insertData['pos_y'] = 0.5;
        }

        $id = $this->unitModel->insert($insertData);

        // Simpan histori awal
        $histData = [
            'unit_id'   => $id,
            'pos_x'     => 0.5,
            'pos_y'     => 0.5,
            'moved_by'  => session()->get('user_id'),
            'timestamp' => date('Y-m-d H:i:s'),
        ];
        if ($isGoogle) {
            $histData['lat'] = $insertData['lat'];
            $histData['lng'] = $insertData['lng'];
        }
        $this->historyModel->insert($histData);

        $units = $this->unitModel->getAllWithType($map['id']);
        $unit  = array_values(array_filter($units, fn($u) => $u['id'] == $id))[0] ?? null;

        return $this->response->setJSON([
            'status' => 'ok',
            'unit'   => $unit,
            'map'    => $map,
        ]);
    }

    // Update posisi — support lat/lng
    public function updatePosition($id)
    {
        $data  = $this->request->getJSON();
        $posX  = $data->pos_x ?? null;
        $posY  = $data->pos_y ?? null;
        $lat   = $data->lat   ?? null;
        $lng   = $data->lng   ?? null;

        $updateData = ['updated_at' => date('Y-m-d H:i:s')];
        $histData   = [
            'unit_id'   => $id,
            'moved_by'  => session()->get('user_id'),
            'timestamp' => date('Y-m-d H:i:s'),
        ];

        if ($lat !== null && $lng !== null) {
            $updateData['lat']   = $lat;
            $updateData['lng']   = $lng;
            $histData['lat']     = $lat;
            $histData['lng']     = $lng;
            $histData['pos_x']   = 0.5;
            $histData['pos_y']   = 0.5;
        } else {
            $updateData['pos_x'] = $posX;
            $updateData['pos_y'] = $posY;
            $histData['pos_x']   = $posX;
            $histData['pos_y']   = $posY;
        }

        $this->unitModel->update($id, $updateData);
        $this->historyModel->insert($histData);

        return $this->response->setJSON(['status' => 'ok']);
    }

    // API — edit nama unit
    public function update($id)
    {
        $name        = $this->request->getJSON()->name        ?? '';
        $description = $this->request->getJSON()->description  ?? null;

        if (empty($name)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Nama tidak boleh kosong.',
            ]);
        }

        $updateData = ['name' => $name];

        // Update description kalau dikirim
        if ($description !== null) {
            $updateData['description'] = $description;
        }

        $this->unitModel->update($id, $updateData);
        return $this->response->setJSON(['status' => 'ok']);
    }

    // API — hapus unit
    public function delete($id)
    {
        $this->unitModel->update($id, ['status' => 'inactive']);
        return $this->response->setJSON(['status' => 'ok']);
    }

    // API — ambil histori unit
    public function getHistory()
    {
        $limit   = $this->request->getGet('limit') ?? 20;
        $unitId  = $this->request->getGet('unit_id') ?? null;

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

        $history = $builder->findAll($limit);

        return $this->response->setJSON([
            'status'  => 'ok',
            'history' => $history,
        ]);
    }

    // API — set titik awal unit
    public function setStartPoint($id)
    {
        $unit = $this->unitModel->find($id);
        if (!$unit) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Unit tidak ditemukan.',
            ]);
        }

        // Hapus histori lama unit ini
        $this->historyModel->where('unit_id', $id)->delete();

        // Simpan posisi saat ini sebagai titik awal
        $histData = [
            'unit_id'   => $id,
            'pos_x'     => $unit['pos_x'] ?? 0.5,
            'pos_y'     => $unit['pos_y'] ?? 0.5,
            'lat'       => $unit['lat'] ?? null,
            'lng'       => $unit['lng'] ?? null,
            'moved_by'  => session()->get('user_id'),
            'timestamp' => date('Y-m-d H:i:s'),
        ];
        $this->historyModel->insert($histData);

        // Tandai unit sudah punya titik awal
        $this->unitModel->update($id, ['has_start_point' => 1]);

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'Titik awal berhasil disimpan!',
        ]);
    }
}