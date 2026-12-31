<?php
namespace App\Controllers;
use App\Models\MapModel;

class MapController extends BaseController
{
    protected $mapModel;

    public function __construct()
    {
        $this->mapModel = new MapModel();
    }

    public function index()
    {
        $data = [
            'title'  => 'Map Settings',
            'maps'   => $this->mapModel->orderBy('created_at', 'DESC')->findAll(),
            'active' => $this->mapModel->getActiveMap(),
        ];
        return view('admin/map_settings', $data);
    }

    // Upload custom map
    public function upload()
    {
        $file = $this->request->getFile('map_image');
        $name = $this->request->getPost('map_name');

        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'File tidak valid.');
        }

        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($file->getMimeType(), $allowed)) {
            return redirect()->back()->with('error', 'Format file harus JPG atau PNG.');
        }

        $newName = $file->getRandomName();
        $file->move(FCPATH . 'assets/uploads/maps', $newName);

        $this->saveAsActive([
            'name'        => $name ?: 'Peta Custom',
            'map_type'    => 'custom',
            'image_path'  => 'assets/uploads/maps/' . $newName,
            'is_active'   => 1,
            'uploaded_by' => session()->get('user_id'),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Peta custom berhasil diupload!')->with('map_changed', true);
    }

    // Simpan konfigurasi Google Maps
    public function saveGoogleMap()
    {
        $name    = $this->request->getPost('gmap_name');
        $apiKey  = $this->request->getPost('gmap_api_key');
        $lat     = $this->request->getPost('gmap_lat');
        $lng     = $this->request->getPost('gmap_lng');
        $zoom    = $this->request->getPost('gmap_zoom');

        if (empty($apiKey) || !is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) {
            return redirect()->back()->with('error', 'API Key wajib diisi, dan Latitude/Longitude harus angka yang benar.');
        }

        $this->saveAsActive([
            'name'         => $name ?: 'Google Maps',
            'map_type'     => 'google',
            'gmap_api_key' => $apiKey,
            'gmap_lat'     => $lat,
            'gmap_lng'     => $lng,
            'gmap_zoom'    => $zoom ?: 10,
            'is_active'    => 1,
            'uploaded_by'  => session()->get('user_id'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Konfigurasi Google Maps berhasil disimpan!')->with('map_changed', true);
    }

    // Set peta aktif
    public function setActive($id)
    {
        if (!$this->mapModel->find($id)) {
            return redirect()->back()->with('error', 'Peta tidak ditemukan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->mapModel->set('is_active', 0)->where('id !=', $id)->update();
        $this->mapModel->update($id, ['is_active' => 1]);
        $db->transComplete();

        return redirect()->back()->with('success', 'Peta aktif berhasil diubah!')->with('map_changed', true);
    }

    // Hapus peta
    public function delete($id)
    {
        $map = $this->mapModel->find($id);
        if (!$map) {
            return redirect()->back()->with('error', 'Peta tidak ditemukan.');
        }

        $this->mapModel->delete($id);
        if ($map['image_path'] && is_file(FCPATH . $map['image_path'])) {
            unlink(FCPATH . $map['image_path']);
        }

        $redirect = redirect()->back()->with('success', 'Peta berhasil dihapus.');
        return $map['is_active'] ? $redirect->with('map_changed', true) : $redirect;
    }

    // Simpan peta baru sekaligus jadikan satu-satunya peta aktif
    private function saveAsActive(array $data): void
    {
        $db = \Config\Database::connect();
        $db->transStart();
        $this->mapModel->set('is_active', 0)->where('id >', 0)->update();
        $this->mapModel->insert($data);
        $db->transComplete();
    }

    // API — simpan skala peta gambar (lebar peta dalam mil laut)
    public function saveScale($id)
    {
        $width = $this->request->getJSON()->width_nm ?? null;
        $map   = $this->mapModel->find($id);

        if (!$map || $map['map_type'] === 'google' || !is_numeric($width) || $width <= 0 || $width > 25000) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Skala peta tidak valid.',
            ]);
        }

        $this->mapModel->update($id, ['width_nm' => $width]);
        return $this->response->setJSON(['status' => 'ok']);
    }

    // API — ambil peta aktif
    public function getActive()
    {
        $map = $this->mapModel->getActiveMap();
        return $this->response->setJSON([
            'status' => 'ok',
            'map'    => $map,
        ]);
    }
}