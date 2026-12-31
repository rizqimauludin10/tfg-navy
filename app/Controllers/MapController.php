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

        if (!$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'File tidak valid.');
        }

        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($file->getMimeType(), $allowed)) {
            return redirect()->back()->with('error', 'Format file harus JPG atau PNG.');
        }

        $this->mapModel->set('is_active', 0)->where('id >', 0)->update();

        $newName = $file->getRandomName();
        $file->move(FCPATH . 'assets/uploads/maps', $newName);

        $this->mapModel->insert([
            'name'        => $name ?: 'Peta Custom',
            'map_type'    => 'custom',
            'image_path'  => 'assets/uploads/maps/' . $newName,
            'is_active'   => 1,
            'uploaded_by' => session()->get('user_id'),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Peta custom berhasil diupload!');
    }

    // Simpan konfigurasi Google Maps
    public function saveGoogleMap()
    {
        $name    = $this->request->getPost('gmap_name');
        $apiKey  = $this->request->getPost('gmap_api_key');
        $lat     = $this->request->getPost('gmap_lat');
        $lng     = $this->request->getPost('gmap_lng');
        $zoom    = $this->request->getPost('gmap_zoom');

        if (empty($apiKey) || empty($lat) || empty($lng)) {
            return redirect()->back()->with('error', 'API Key, Latitude, dan Longitude wajib diisi.');
        }

        $this->mapModel->set('is_active', 0)->where('id >', 0)->update();

        $this->mapModel->insert([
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

        return redirect()->back()->with('success', 'Konfigurasi Google Maps berhasil disimpan!');
    }

    // Set peta aktif
    public function setActive($id)
    {
        $this->mapModel->set('is_active', 0)->where('id >', 0)->update();
        $this->mapModel->update($id, ['is_active' => 1]);
        return redirect()->back()->with('success', 'Peta aktif berhasil diubah!');
    }

    // Hapus peta
    public function delete($id)
    {
        $map = $this->mapModel->find($id);
        if ($map) {
            if ($map['image_path'] && file_exists(FCPATH . $map['image_path'])) {
                unlink(FCPATH . $map['image_path']);
            }
            $this->mapModel->delete($id);
        }
        return redirect()->back()->with('success', 'Peta berhasil dihapus.');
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