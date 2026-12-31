<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skenario per fase, pihak unit (kawan/lawan/netral), dan skala peta.
 * Hanya menambah kolom. Data dan waypoint lama tidak diubah.
 */
class SkenarioPerFase extends Migration
{
    private const COLUMNS = [
        // Isi skenario (semua fase) disimpan sebagai satu dokumen JSON.
        // "revision" mencegah dua operator saling menimpa.
        'scenarios' => [
            'phases'   => ['type' => 'MEDIUMTEXT', 'null' => true],
            'revision' => ['type' => 'INT', 'default' => 0],
        ],
        'units' => [
            'side' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'kawan'],
        ],
        // Lebar peta gambar dalam mil laut, dipakai untuk menghitung jarak
        'maps' => [
            'width_nm' => ['type' => 'DECIMAL', 'constraint' => '10,3', 'null' => true],
        ],
    ];

    public function up()
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $name => $definition) {
                if (!$this->db->fieldExists($name, $table)) {
                    $this->forge->addColumn($table, [$name => $definition]);
                }
            }
        }
    }

    public function down()
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->forge->dropColumn($table, array_keys($columns));
        }
    }
}
