<?php
namespace App\Models;
use CodeIgniter\Model;

class ScenarioModel extends Model
{
    protected $table         = 'scenarios';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'name', 'description', 'map_id', 'start_time',
        'speed', 'status', 'created_by',
        'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;

    public function getAllWithCreator()
    {
        return $this->select('scenarios.*, users.name as creator_name,
                            maps.name as map_name, maps.map_type')
                    ->join('users', 'users.id = scenarios.created_by', 'left')
                    ->join('maps',  'maps.id  = scenarios.map_id',     'left')
                    ->orderBy('scenarios.created_at', 'DESC')
                    ->findAll();
    }

    public function getWithWaypoints($id)
    {
        $scenario  = $this->find($id);
        if (!$scenario) return null;

        $wpModel   = new WaypointModel();
        $waypoints = $wpModel->getByScenario($id);

        $scenario['waypoints'] = $waypoints;
        return $scenario;
    }
}