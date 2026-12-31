<?php
namespace App\Models;
use CodeIgniter\Model;

class MapModel extends Model
{
    protected $table         = 'maps';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'name', 'map_type', 'image_path',
        'gmap_api_key', 'gmap_lat', 'gmap_lng', 'gmap_zoom',
        'is_active', 'uploaded_by', 'width_nm',
        'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;

    public function getActiveMap()
    {
        return $this->where('is_active', 1)->first();
    }

    public function getActiveCustomMap()
    {
        return $this->where('is_active', 1)
                    ->where('map_type', 'custom')
                    ->first();
    }

    public function getActiveGoogleMap()
    {
        return $this->where('is_active', 1)
                    ->where('map_type', 'google')
                    ->first();
    }
}