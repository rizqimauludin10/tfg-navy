<?php
namespace App\Controllers;

use App\Libraries\PhaseDocument;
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

    // Halaman Susun: editor skenario per fase
    public function susun($id)
    {
        return $this->board($id, 'susun');
    }

    // Halaman Paparan: layar penuh untuk proyektor
    public function paparan($id)
    {
        return $this->board($id, 'paparan');
    }

    private function board($id, string $mode)
    {
        $scenario = $this->scenarioModel->find($id);
        $map      = $scenario ? $this->mapModel->find($scenario['map_id']) : null;

        if (!$scenario || !$map) {
            return redirect()->to('/scenarios')->with(
                'error',
                $scenario ? 'Peta untuk skenario ini sudah dihapus.' : 'Skenario tidak ditemukan.'
            );
        }

        return view('scenario/board', [
            'mode'     => $mode,
            'scenario' => $scenario,
            'map'      => $map,
            'canEdit'  => in_array(session()->get('role'), ['admin', 'superadmin'], true),
        ]);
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
            'phases'     => json_encode([$this->firstPhase($map)]),
            'created_by' => session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/scenarios/susun/' . $this->scenarioModel->getInsertID());
    }

    // Fase pertama = posisi unit di Live Map saat ini
    private function firstPhase(array $map): array
    {
        $google = $map['map_type'] === 'google';
        $pos    = [];
        foreach ($this->unitModel->getAllWithType($map['id']) as $u) {
            $point = $google ? [$u['lat'], $u['lng']] : [$u['pos_x'], $u['pos_y']];
            if ($point[0] !== null && $point[1] !== null) {
                $pos[$u['id']] = array_map('floatval', $point);
            }
        }
        return [
            'id' => bin2hex(random_bytes(4)), 'name' => 'Posisi awal', 'note' => '', 'm' => 480,
            'pos' => (object) $pos, 'via' => (object) [], 'draw' => [],
        ];
    }

    // Duplikat skenario, termasuk waypoint lama bila belum dikonversi
    public function duplicate($id)
    {
        $source = $this->scenarioModel->find($id);
        if (!$source) {
            return redirect()->to('/scenarios')->with('error', 'Skenario tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->scenarioModel->insert([
            'name'       => mb_substr($source['name'], 0, 90) . ' (salinan)',
            'revision'   => 0,
            'created_by' => session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ] + array_diff_key($source, ['id' => 1, 'updated_at' => 1]));
        $newId = $this->scenarioModel->getInsertID();

        $rows = $this->waypointModel->where('scenario_id', $id)->findAll();
        foreach ($rows as &$row) {
            unset($row['id']);
            $row['scenario_id'] = $newId;
        }
        unset($row);
        if ($rows) {
            $this->waypointModel->insertBatch($rows);
        }
        $db->transComplete();

        return redirect()->to('/scenarios/susun/' . $newId);
    }

    // API — isi skenario untuk halaman Susun dan Paparan
    public function getPhases($id)
    {
        $scenario = $this->scenarioModel->find($id);
        $map      = $scenario ? $this->mapModel->find($scenario['map_id']) : null;
        if (!$map) {
            return $this->fail(404, 'Skenario tidak ditemukan.');
        }

        $phases = json_decode($scenario['phases'] ?? '', false);

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
            'status'     => 'ok',
            'name'       => $scenario['name'],
            'revision'   => (int) $scenario['revision'],
            'phases'     => $phases,
            // Skenario versi lama: dikonversi jadi fase oleh browser saat dibuka
            'waypoints'  => $phases ? [] : $this->waypointModel->getByScenario($id),
            'start_time' => $scenario['start_time'],
            'units'      => $this->unitModel->getAllWithType($map['id']),
        ]);
    }

    // API — simpan semua fase. Ditolak bila layar lain sudah menyimpan lebih dulu.
    public function savePhases($id)
    {
        $scenario = $this->scenarioModel->find($id);
        $map      = $scenario ? $this->mapModel->find($scenario['map_id']) : null;
        if (!$map) {
            return $this->fail(404, 'Skenario tidak ditemukan.');
        }

        $data = $this->request->getJSON(true);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            return $this->fail(422, 'Nama skenario wajib diisi, maksimal 150 karakter.');
        }

        try {
            $phases = (new PhaseDocument($map['map_type'] === 'google'))->clean($data['phases'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return $this->fail(422, $e->getMessage());
        }

        $revision = (int) ($data['revision'] ?? -1);
        $db       = \Config\Database::connect();
        $db->table('scenarios')
            ->where('id', $id)
            ->where('revision', $revision)
            ->update([
                'name'       => $name,
                'phases'     => json_encode($phases, JSON_UNESCAPED_UNICODE),
                'revision'   => $revision + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($db->affectedRows() !== 1) {
            return $this->fail(409, 'Skenario ini baru saja diubah di layar lain.');
        }
        return $this->response->setJSON(['status' => 'ok', 'revision' => $revision + 1]);
    }

    // Hapus scenario
    public function delete($id)
    {
        $this->waypointModel->where('scenario_id', $id)->delete();
        $this->scenarioModel->delete($id);
        return redirect()->to('/scenarios')->with('success', 'Scenario berhasil dihapus.');
    }

    private function fail(int $code, string $message)
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }

    public function listApi()
    {
        $map       = $this->mapModel->getActiveMap();
        $scenarios = $this->scenarioModel
                        ->select('id, name, description, updated_at')
                        ->where('map_id', $map ? $map['id'] : 0)
                        ->orderBy('created_at', 'DESC')
                        ->findAll();

        return $this->response->setJSON([
            'status'    => 'ok',
            'scenarios' => $scenarios,
        ]);
    }
}