<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UnitModel;
use App\Models\UnitHistoryModel;
use App\Models\MapModel;
use App\Models\UnitTypeModel;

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
        $name        = trim((string) ($json->name ?? ''));
        $typeId      = $json->unit_type_id ?? null;
        $description = $json->description  ?? '';
        $isGoogle    = $map['map_type'] === 'google';

        if (empty($name) || empty($typeId)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Nama dan jenis unsur wajib diisi.',
            ]);
        }

        if (mb_strlen($name) > 100) {
            return $this->fail(422, 'Nama maksimal 100 karakter.');
        }
        if (!(new UnitTypeModel())->find($typeId)) {
            return $this->fail(422, 'Jenis unsur tidak ditemukan.');
        }
        if ($isGoogle && isset($json->lat, $json->lng)
            && !($this->inRange($json->lat, -90, 90) && $this->inRange($json->lng, -180, 180))) {
            return $this->fail(422, 'Koordinat tidak valid.');
        }

        $insertData = [
            'name'         => $name,
            'description'  => $description,
            'unit_type_id' => $typeId,
            'map_id'       => $map['id'],
            'status'       => 'active',
            'side'         => $this->side($json->side ?? null) ?? 'kawan',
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
        $unit = $this->unitModel->where('status', 'active')->find($id);
        if (!$unit) {
            return $this->fail(404, 'Unit tidak ditemukan.');
        }

        $data = $this->request->getJSON();
        $lat  = $data->lat   ?? null;
        $lng  = $data->lng   ?? null;
        $posX = $data->pos_x ?? null;
        $posY = $data->pos_y ?? null;

        if ($this->inRange($lat, -90, 90) && $this->inRange($lng, -180, 180)) {
            $position = ['lat' => $lat, 'lng' => $lng];
            $history  = $position + ['pos_x' => 0.5, 'pos_y' => 0.5];
        } elseif ($this->inRange($posX, 0, 1) && $this->inRange($posY, 0, 1)) {
            $position = ['pos_x' => $posX, 'pos_y' => $posY];
            $history  = $position;
        } else {
            return $this->fail(422, 'Koordinat tidak valid.');
        }

        $now = date('Y-m-d H:i:s');
        $db  = \Config\Database::connect();
        $db->transStart();
        $this->unitModel->update($id, $position + ['updated_at' => $now]);
        $this->historyModel->insert($history + [
            'unit_id'   => $id,
            'moved_by'  => session()->get('user_id'),
            'timestamp' => $now,
        ]);
        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail(500, 'Posisi gagal disimpan.');
        }
        return $this->response->setJSON(['status' => 'ok']);
    }

    // API — edit nama unit
    public function update($id)
    {
        $json        = $this->request->getJSON();
        $name        = trim((string) ($json->name ?? ''));
        $description = $json->description ?? null;

        if (!$this->unitModel->find($id)) {
            return $this->fail(404, 'Unit tidak ditemukan.');
        }
        if (mb_strlen($name) > 100) {
            return $this->fail(422, 'Nama maksimal 100 karakter.');
        }

        if (empty($name)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Nama tidak boleh kosong.',
            ]);
        }

        $updateData = ['name' => $name];

        // Update pihak kalau dikirim
        if (isset($json->side)) {
            $side = $this->side($json->side);
            if (!$side) {
                return $this->fail(422, 'Pihak tidak valid.');
            }
            $updateData['side'] = $side;
        }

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

    // API — jejak terakhir tiap unit di peta aktif.
    // Dihitung per unit, supaya jejak unit yang jarang bergerak tidak hilang
    // karena tertutup unit lain yang sering bergerak.
    public function getTrails()
    {
        $map = $this->mapModel->getActiveMap();
        if (!$map) {
            return $this->response->setJSON(['status' => 'ok', 'history' => []]);
        }

        $rows = \Config\Database::connect()->query(
            'SELECT * FROM (
                SELECT h.id, h.unit_id, h.pos_x, h.pos_y, h.lat, h.lng, h.timestamp, t.color,
                       ROW_NUMBER() OVER (PARTITION BY h.unit_id ORDER BY h.id DESC) AS urutan
                FROM unit_history h
                JOIN units u ON u.id = h.unit_id
                LEFT JOIN unit_types t ON t.id = u.unit_type_id
                WHERE u.status = ? AND u.has_start_point = 1 AND u.map_id = ?
            ) x WHERE urutan <= 16 ORDER BY id DESC',
            ['active', $map['id']]
        )->getResultArray();

        return $this->response->setJSON(['status' => 'ok', 'history' => $rows]);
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

        $db = \Config\Database::connect();
        $db->transStart();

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
        $db->transComplete();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'Titik awal berhasil disimpan!',
        ]);
    }

    private function side($value): ?string
    {
        return in_array($value, ['kawan', 'lawan', 'netral'], true) ? $value : null;
    }

    private function inRange($value, float $min, float $max): bool
    {
        return is_numeric($value) && $value >= $min && $value <= $max;
    }

    private function fail(int $code, string $message)
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }
}
