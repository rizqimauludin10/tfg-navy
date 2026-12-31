<?php
namespace App\Controllers;
use App\Models\ScenarioModel;
use App\Models\WaypointModel;
use App\Models\UnitModel;
use App\Models\MapModel;

class ScenarioController extends BaseController
{
    protected $scenarioModel;
    protected $waypointModel;
    protected $unitModel;
    protected $mapModel;

    public function __construct()
    {
        $this->scenarioModel = new ScenarioModel();
        $this->waypointModel = new WaypointModel();
        $this->unitModel     = new UnitModel();
        $this->mapModel      = new MapModel();
    }

    // Halaman daftar scenario
    public function index()
    {
        $data = [
            'title'     => 'Scenarios',
            'scenarios' => $this->scenarioModel->getAllWithCreator(),
        ];
        return view('scenario/index', $data);
    }

    // Halaman detail/edit scenario
    public function detail($id)
    {
        $scenario = $this->scenarioModel->getWithWaypoints($id);
        if (!$scenario) {
            return redirect()->to('/scenarios')->with('error', 'Scenario tidak ditemukan.');
        }

        $map   = $this->mapModel->find($scenario['map_id']);
        $units = $this->unitModel->getAllWithType($scenario['map_id']);

        $data = [
            'title'    => 'Detail Scenario',
            'scenario' => $scenario,
            'map'      => $map,
            'units'    => $units,
        ];
        return view('scenario/detail', $data);
    }

    // Buat scenario baru
    public function store()
    {
        $map  = $this->mapModel->getActiveMap();
        $name = trim((string) $this->request->getPost('name'));

        if ($name === '' || !$map) {
            return redirect()->to('/scenarios')->with(
                'error',
                $map ? 'Nama scenario wajib diisi.' : 'Aktifkan peta dulu sebelum membuat scenario.'
            );
        }

        $this->scenarioModel->insert([
            'name'       => $name,
            'description'=> $this->request->getPost('description'),
            'map_id'     => $map['id'],
            'start_time' => $this->request->getPost('start_time') ?: '08:00:00',
            'speed'      => $this->request->getPost('speed') ?: 1,
            'status'     => 'draft',
            'created_by' => session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/scenarios')->with('success', 'Scenario berhasil dibuat!');
    }

    // Update scenario
    public function update($id)
    {
        $this->scenarioModel->update($id, [
            'name'        => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'start_time'  => $this->request->getPost('start_time'),
            'speed'       => $this->request->getPost('speed'),
        ]);
        return redirect()->back()->with('success', 'Scenario berhasil diupdate!');
    }

    // Hapus scenario
    public function delete($id)
    {
        $this->waypointModel->where('scenario_id', $id)->delete();
        $this->scenarioModel->delete($id);
        return redirect()->to('/scenarios')->with('success', 'Scenario berhasil dihapus.');
    }

    // ── API — Simpan waypoints ──
    public function saveWaypoints($scenarioId)
    {
        $data      = $this->request->getJSON();
        $waypoints = $data->waypoints ?? null;
        $unitId    = $data->unit_id   ?? null;

        if (!$this->scenarioModel->find($scenarioId) || !$unitId || !$this->unitModel->find($unitId) || !is_array($waypoints)) {
            return $this->fail(422, 'Scenario atau unit tidak valid.');
        }

        $rows = [];
        foreach ($waypoints as $i => $wp) {
            $time = (string) ($wp->scheduled_time ?? '');
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
                return $this->fail(422, 'Jam pada titik ' . ($i + 1) . ' tidak valid.');
            }

            $rows[] = [
                'scenario_id'    => $scenarioId,
                'unit_id'        => $unitId,
                'sequence'       => $i + 1,
                'pos_x'          => $this->number($wp->pos_x ?? null, 0, 1),
                'pos_y'          => $this->number($wp->pos_y ?? null, 0, 1),
                'lat'            => $this->number($wp->lat ?? null, -90, 90),
                'lng'            => $this->number($wp->lng ?? null, -180, 180),
                'scheduled_time' => $time,
                'label'          => mb_substr((string) ($wp->label ?? ''), 0, 100),
                'created_at'     => date('Y-m-d H:i:s'),
            ];
        }

        if (!$this->replaceWaypoints($scenarioId, $unitId, $rows)) {
            return $this->fail(500, 'Waypoint gagal disimpan.');
        }
        return $this->response->setJSON(['status' => 'ok']);
    }

    // Ganti semua waypoint satu unit. Kalau gagal, data lama tetap utuh.
    private function replaceWaypoints($scenarioId, $unitId, array $rows): bool
    {
        $db = \Config\Database::connect();
        $db->transStart();
        $this->waypointModel->where('scenario_id', $scenarioId)->where('unit_id', $unitId)->delete();
        if ($rows) {
            $this->waypointModel->insertBatch($rows);
        }
        $db->transComplete();
        return $db->transStatus();
    }

    private function number($value, float $min, float $max): ?float
    {
        return is_numeric($value) && $value >= $min && $value <= $max ? (float) $value : null;
    }

    private function fail(int $code, string $message)
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }

    // ── API — Ambil data scenario untuk playback ──
    public function getPlaybackData($id)
    {
        $scenario = $this->scenarioModel->getWithWaypoints($id);
        if (!$scenario) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Not found']);
        }

        // Group waypoints by unit
        $byUnit = [];
        foreach ($scenario['waypoints'] as $wp) {
            $uid = $wp['unit_id'];
            if (!isset($byUnit[$uid])) {
                $byUnit[$uid] = [
                    'unit_id'   => $uid,
                    'unit_name' => $wp['unit_name'],
                    'type_name' => $wp['type_name'],
                    'color'     => $wp['color'],
                    'icon_path' => $wp['icon_path'],
                    'waypoints' => [],
                ];
            }
            $byUnit[$uid]['waypoints'][] = $wp;
        }

        return $this->response->setJSON([
            'status'   => 'ok',
            'scenario' => $scenario,
            'units'    => array_values($byUnit),
        ]);
    }

    // ── API — Import dari history ──
    public function importFromHistory($scenarioId)
    {
        $data   = $this->request->getJSON();
        $unitId = $data->unit_id ?? null;
        $limit  = max(1, min(200, (int) ($data->limit ?? 20)));

        if (!$unitId || !$this->scenarioModel->find($scenarioId)) {
            return $this->fail(422, 'Scenario atau unit tidak valid.');
        }

        $db      = \Config\Database::connect();
        $history = $db->table('unit_history')
                      ->where('unit_id', $unitId)
                      ->orderBy('id', 'DESC')
                      ->limit($limit)
                      ->get()->getResultArray();
        $history = array_reverse($history); // N titik TERAKHIR, urut dari lama ke baru

        if (empty($history)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada history untuk unit ini.',
            ]);
        }

        // Konversi history ke waypoints
        $rows = [];
        foreach ($history as $i => $h) {
            $rows[] = [
                'scenario_id'    => $scenarioId,
                'unit_id'        => $unitId,
                'sequence'       => $i + 1,
                'pos_x'          => $h['pos_x'],
                'pos_y'          => $h['pos_y'],
                'lat'            => $h['lat'],
                'lng'            => $h['lng'],
                'scheduled_time' => date('H:i:s', strtotime($h['timestamp'])),
                'label'          => 'History #' . ($i + 1),
                'created_at'     => date('Y-m-d H:i:s'),
            ];
        }

        if (!$this->replaceWaypoints($scenarioId, $unitId, $rows)) {
            return $this->fail(500, 'Import gagal disimpan.');
        }

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => count($history) . ' waypoint diimport dari history!',
            'count'   => count($history),
        ]);
    }

    public function listApi()
    {
        $map       = $this->mapModel->getActiveMap();
        $scenarios = $this->scenarioModel
                        ->where('map_id', $map ? $map['id'] : 0)
                        ->orderBy('created_at', 'DESC')
                        ->findAll();

        return $this->response->setJSON([
            'status'    => 'ok',
            'scenarios' => $scenarios,
        ]);
    }
}