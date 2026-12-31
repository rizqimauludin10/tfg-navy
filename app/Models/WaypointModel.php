<?php
namespace App\Models;
use CodeIgniter\Model;

class WaypointModel extends Model
{
    protected $table         = 'unit_waypoints';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'scenario_id', 'unit_id', 'sequence',
        'pos_x', 'pos_y', 'lat', 'lng',
        'scheduled_time', 'label', 'created_at'
    ];
    protected $useTimestamps = false;

    public function getByScenario($scenarioId)
    {
        return $this->select('unit_waypoints.*, units.name as unit_name,
                            unit_types.name as type_name,
                            unit_types.color, unit_types.icon_path')
                    ->join('units',      'units.id = unit_waypoints.unit_id',           'left')
                    ->join('unit_types', 'unit_types.id = units.unit_type_id',           'left')
                    ->where('scenario_id', $scenarioId)
                    ->orderBy('unit_id',  'ASC')
                    ->orderBy('sequence', 'ASC')
                    ->findAll();
    }

    public function getByUnit($scenarioId, $unitId)
    {
        return $this->where('scenario_id', $scenarioId)
                    ->where('unit_id',     $unitId)
                    ->orderBy('sequence',  'ASC')
                    ->findAll();
    }
}