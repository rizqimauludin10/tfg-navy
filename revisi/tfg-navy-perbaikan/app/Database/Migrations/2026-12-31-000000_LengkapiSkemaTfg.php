<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Melengkapi tabel & kolom yang dulu ditambahkan manual di database.
 * Aman untuk database lama: yang sudah ada dilewati, data tidak dihapus.
 */
class LengkapiSkemaTfg extends Migration
{
    public function up()
    {
        $lat = ['type' => 'DECIMAL', 'constraint' => '10,8', 'null' => true];
        $lng = ['type' => 'DECIMAL', 'constraint' => '11,8', 'null' => true];

        $this->addMissing('maps', [
            'map_type'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'custom'],
            'gmap_api_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'gmap_lat'     => $lat,
            'gmap_lng'     => $lng,
            'gmap_zoom'    => ['type' => 'INT', 'null' => true, 'default' => 10],
        ]);
        // Peta Google tidak punya gambar, jadi image_path harus boleh kosong
        $this->forge->modifyColumn('maps', [
            'image_path' => ['name' => 'image_path', 'type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);

        $this->addMissing('units', [
            'description'     => ['type' => 'TEXT', 'null' => true],
            'lat'             => $lat,
            'lng'             => $lng,
            'has_start_point' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->addMissing('unit_history', ['lat' => $lat, 'lng' => $lng]);

        if (!$this->db->tableExists('scenarios')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'auto_increment' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'description' => ['type' => 'TEXT', 'null' => true],
                'map_id'      => ['type' => 'INT', 'null' => true],
                'start_time'  => ['type' => 'TIME', 'default' => '08:00:00'],
                'speed'       => ['type' => 'INT', 'default' => 1],
                'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
                'created_by'  => ['type' => 'INT', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->createTable('scenarios');
        }

        if (!$this->db->tableExists('unit_waypoints')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'auto_increment' => true],
                'scenario_id'    => ['type' => 'INT'],
                'unit_id'        => ['type' => 'INT'],
                'sequence'       => ['type' => 'INT', 'default' => 1],
                'pos_x'          => ['type' => 'DECIMAL', 'constraint' => '6,4', 'null' => true],
                'pos_y'          => ['type' => 'DECIMAL', 'constraint' => '6,4', 'null' => true],
                'lat'            => $lat,
                'lng'            => $lng,
                'scheduled_time' => ['type' => 'TIME', 'default' => '08:00:00'],
                'label'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->createTable('unit_waypoints');
        }

        // Index supaya history dan playback tetap cepat saat datanya banyak
        $this->addIndex('unit_history', 'idx_history_unit', ['unit_id', 'id']);
        $this->addIndex('unit_history', 'idx_history_time', ['timestamp']);
        $this->addIndex('unit_waypoints', 'idx_waypoint_scenario', ['scenario_id', 'unit_id', 'sequence']);
    }

    public function down()
    {
        // Sengaja tidak menghapus apa pun: kolom dan tabelnya bisa jadi sudah
        // ada (dan berisi data) sebelum migration ini dijalankan.
    }

    private function addMissing(string $table, array $columns): void
    {
        foreach ($columns as $name => $definition) {
            if (!$this->db->fieldExists($name, $table)) {
                $this->forge->addColumn($table, [$name => $definition]);
            }
        }
        $this->db->resetDataCache();
    }

    private function addIndex(string $table, string $name, array $columns): void
    {
        if (!array_key_exists($name, $this->db->getIndexData($table))) {
            $this->db->query(sprintf(
                'CREATE INDEX %s ON %s (%s)',
                $this->db->escapeIdentifiers($name),
                $this->db->prefixTable($table),
                implode(', ', array_map([$this->db, 'escapeIdentifiers'], $columns))
            ));
        }
    }
}
