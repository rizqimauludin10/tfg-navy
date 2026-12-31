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
        $map = $this->mapModel->getActiveMap();

        $this->scenarioModel->insert([
            'name'       => $this->request->getPost('name'),
            'description'=> $this->request->getPost('description'),
            'map_id'     => $map ? $map['id'] : null,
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
        $this->scenarioModel->delete($id);
        return redirect()->to('/scenarios')->with('success', 'Scenario berhasil dihapus.');
    }

    // ── API — Simpan waypoints ──
    public function saveWaypoints($scenarioId)
    {
        $data      = $this->request->getJSON();
        $waypoints = $data->waypoints ?? [];

        // Hapus waypoints lama untuk unit ini
        $unitId = $data->unit_id ?? null;
        if ($unitId) {
            $this->waypointModel->where('scenario_id', $scenarioId)
                                ->where('unit_id',     $unitId)
                                ->delete();
        }

        // Simpan waypoints baru
        foreach ($waypoints as $i => $wp) {
            $this->waypointModel->insert([
                'scenario_id'    => $scenarioId,
                'unit_id'        => $unitId,
                'sequence'       => $i + 1,
                'pos_x'          => $wp->pos_x          ?? null,
                'pos_y'          => $wp->pos_y          ?? null,
                'lat'            => $wp->lat             ?? null,
                'lng'            => $wp->lng             ?? null,
                'scheduled_time' => $wp->scheduled_time ?? '08:00:00',
                'label'          => $wp->label           ?? '',
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON(['status' => 'ok']);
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
        $limit  = $data->limit   ?? 20;

        if (!$unitId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'unit_id required']);
        }

        $db      = \Config\Database::connect();
        $history = $db->table('unit_history')
                      ->where('unit_id', $unitId)
                      ->orderBy('timestamp', 'ASC')
                      ->limit($limit)
                      ->get()->getResultArray();

        if (empty($history)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada history untuk unit ini.',
            ]);
        }

        // Hapus waypoints lama
        $this->waypointModel->where('scenario_id', $scenarioId)
                            ->where('unit_id',     $unitId)
                            ->delete();

        // Konversi history ke waypoints
        foreach ($history as $i => $h) {
            $this->waypointModel->insert([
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
            ]);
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