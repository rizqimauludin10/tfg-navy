<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Menghapus semua isi peta demo, termasuk skenario dan unit yang kamu buat sendiri di peta itu.
 * Peta lain tidak disentuh.
 */
class HapusDemoSeeder extends Seeder
{
    public function run()
    {
        $db   = $this->db;
        $maps = array_column($db->table('maps')->where('image_path', DemoSeeder::MAP_IMAGE)->get()->getResultArray(), 'id');
        if (!$maps) {
            CLI::write('Tidak ada data demo.', 'yellow');
            return;
        }

        $db->transStart();
        $ids = static fn ($table) => array_column($db->table($table)->select('id')->whereIn('map_id', $maps)->get()->getResultArray(), 'id');
        if ($scenarios = $ids('scenarios')) {
            $db->table('unit_waypoints')->whereIn('scenario_id', $scenarios)->delete();
            $db->table('scenarios')->whereIn('id', $scenarios)->delete();
        }
        if ($units = $ids('units')) {
            $db->table('unit_history')->whereIn('unit_id', $units)->delete();
            $db->table('units')->whereIn('id', $units)->delete();
        }
        $db->table('maps')->whereIn('id', $maps)->delete();

        // Jenis unsur demo yang terlanjur dipakai unit lain dibiarkan
        $files = [DemoSeeder::MAP_IMAGE];
        foreach ($db->table('unit_types')->like('icon_path', DemoSeeder::ICON_PREFIX, 'after')->get()->getResultArray() as $type) {
            if ($db->table('units')->where('unit_type_id', $type['id'])->countAllResults() === 0) {
                $db->table('unit_types')->where('id', $type['id'])->delete();
                $files[] = $type['icon_path'];
            }
        }

        // Aktifkan lagi peta terakhir bila tidak ada yang aktif
        if ($db->table('maps')->where('is_active', 1)->countAllResults() === 0) {
            $last = $db->table('maps')->orderBy('updated_at', 'DESC')->orderBy('id', 'DESC')->get(1)->getRowArray();
            if ($last) {
                $db->table('maps')->where('id', $last['id'])->update(['is_active' => 1]);
                CLI::write('Peta aktif sekarang: ' . $last['name'] . '. Ganti di Map Settings bila perlu.', 'green');
            }
        }
        $db->transComplete();

        if (!$db->transStatus()) {
            CLI::error('Data demo gagal dihapus.');
            return;
        }
        foreach ($files as $file) {
            if (is_file(FCPATH . $file)) {
                unlink(FCPATH . $file);
            }
        }
        CLI::write('Data demo sudah dihapus.', 'green');
    }
}
