<?php

namespace App\Database\Seeds;

use App\Libraries\PhaseDocument;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Data contoh untuk mempelajari alur aplikasi. Semua nama dan tempat fiktif.
 *
 *   Pasang : php spark db:seed DemoSeeder
 *   Hapus  : php spark db:seed HapusDemoSeeder
 *
 * Datanya memakai peta sendiri, jadi peta, unit, dan skenario lain tidak disentuh.
 */
class DemoSeeder extends Seeder
{
    public const MAP_IMAGE   = 'assets/uploads/maps/demo-selat-arung.png';
    public const ICON_PREFIX = 'assets/uploads/icons/demo-';

    private const TYPES = [
        'fregat'  => ['Fregat (demo)', '#1459A8'],
        'korvet'  => ['Korvet (demo)', '#1459A8'],
        'patroli' => ['Kapal patroli (demo)', '#1459A8'],
        'selam'   => ['Kapal selam (demo)', '#1459A8'],
        'angkut'  => ['Kapal angkut (demo)', '#1459A8'],
        'heli'    => ['Helikopter (demo)', '#1459A8'],
        'pasukan' => ['Pasukan (demo)', '#1459A8'],
        'niaga'   => ['Kapal sipil (demo)', '#2F6B3C'],
    ];

    // kode => [nama, jenis, pihak, posisi di Live Map, keterangan]
    private const UNITS = [
        'f' => ['Fregat Alfa', 'fregat', 'kawan', [.14, .14], 'Kapal pimpinan gugus tugas.'],
        'k' => ['Korvet Bravo', 'korvet', 'kawan', [.20, .28], 'Pengawal konvoi.'],
        'l' => ['Angkut Charlie', 'angkut', 'kawan', [.10, .45], 'Membawa pasukan pendarat.'],
        's' => ['Kapal Selam Delta', 'selam', 'kawan', [.30, .10], 'Pengintai di depan konvoi.'],
        'h' => ['Heli Elang', 'heli', 'kawan', [.08, .24], 'Pengintaian udara dan angkut personel.'],
        'g' => ['Patroli Golf', 'patroli', 'kawan', [.32, .32], 'Kapal cepat penjaga selat.'],
        'p' => ['Pasukan Marinir', 'pasukan', 'kawan', [.10, .62], 'Pasukan pendarat.'],
        'a' => ['Merah 1', 'fregat', 'lawan', [.80, .80], 'Unsur lawan.'],
        'b' => ['Merah 2', 'korvet', 'lawan', [.91, .66], 'Unsur lawan.'],
        'n' => ['Kapal Niaga Mawar', 'niaga', 'netral', [.50, .90], 'Kapal dagang yang melintas.'],
        'i' => ['Kapal Ikan Tongkol', 'niaga', 'netral', [.64, .64], 'Nelayan setempat.'],
    ];

    public function run()
    {
        $db = $this->db;
        if ($db->table('maps')->where('image_path', self::MAP_IMAGE)->countAllResults() > 0) {
            CLI::write('Data demo sudah ada. Untuk mengulang dari awal, jalankan HapusDemoSeeder dulu.', 'yellow');
            return;
        }

        $user = $db->table('users')->where('role', 'superadmin')->orderBy('id')->get()->getRowArray();
        if (!$user) {
            CLI::error('Belum ada superadmin. Jalankan UserSeeder dulu.');
            return;
        }

        $this->copyAsset('peta-selat-arung.png', self::MAP_IMAGE);
        foreach (array_keys(self::TYPES) as $key) {
            $this->copyAsset("ikon-{$key}.png", self::ICON_PREFIX . $key . '.png');
        }

        $now  = date('Y-m-d H:i:s');
        $made = ['created_by' => $user['id'], 'created_at' => $now];

        $db->transStart();
        $db->table('maps')->where('is_active', 1)->update(['is_active' => 0]);
        $db->table('maps')->insert([
            'name' => 'Demo: Selat Arung', 'map_type' => 'custom', 'image_path' => self::MAP_IMAGE,
            'width_nm' => 160, 'is_active' => 1, 'uploaded_by' => $user['id'], 'created_at' => $now,
        ]);
        $mapId = $db->insertID();

        $types = [];
        foreach (self::TYPES as $key => [$name, $color]) {
            $db->table('unit_types')->insert($made + ['name' => $name, 'color' => $color, 'icon_path' => self::ICON_PREFIX . $key . '.png']);
            $types[$key] = $db->insertID();
        }

        $ids = [];
        foreach (self::UNITS as $code => [$name, $type, $side, $pos, $note]) {
            $db->table('units')->insert($made + [
                'name' => $name, 'description' => $note, 'unit_type_id' => $types[$type], 'side' => $side,
                'pos_x' => $pos[0], 'pos_y' => $pos[1], 'map_id' => $mapId, 'status' => 'active',
                'has_start_point' => $code === 'g' ? 1 : 0,
            ]);
            $ids[$code] = $db->insertID();
        }

        // Contoh jejak di Live Map: Patroli Golf baru saja berkeliling
        $trail = [[.18, .20], [.26, .16], [.36, .20], [.38, .28], [.32, .32]];
        foreach ($trail as $n => [$x, $y]) {
            $db->table('unit_history')->insert([
                'unit_id' => $ids['g'], 'pos_x' => $x, 'pos_y' => $y, 'moved_by' => $user['id'],
                'timestamp' => date('Y-m-d H:i:s', time() - (count($trail) - $n) * 600),
            ]);
        }

        $cleaner = new PhaseDocument(false);
        foreach (array_reverse(self::scenarios()) as $n => $sc) {
            $phases = [];
            foreach ($sc['phases'] as $i => $p) {
                $byId = static function (array $items) use ($ids): array {
                    $out = [];
                    foreach ($items as $code => $value) {
                        $out[$ids[$code]] = $value;
                    }
                    return $out;
                };
                foreach ($p['draw'] ?? [] as $d => $shape) {
                    $p['draw'][$d] = $shape + ['id' => "demo{$i}x{$d}", 'text' => ''];
                }
                $phases[] = ['id' => "demo{$i}", 'pos' => $byId($p['pos']), 'via' => $byId($p['via'] ?? [])] + $p;
            }
            $db->table('scenarios')->insert([
                'name' => $sc['name'], 'description' => $sc['description'], 'map_id' => $mapId,
                'phases' => json_encode($cleaner->clean($phases), JSON_UNESCAPED_UNICODE),
                'created_by' => $user['id'], 'created_at' => date('Y-m-d H:i:s', time() + $n),
            ]);
        }
        $db->transComplete();

        if (!$db->transStatus()) {
            CLI::error('Data demo gagal dipasang.');
            return;
        }
        CLI::write('Data demo terpasang: ' . count($ids) . ' unit dan ' . count(self::scenarios()) . ' skenario.', 'green');
        CLI::write('Peta aktif sekarang "Demo: Selat Arung". Ganti lagi kapan saja di Map Settings.', 'green');
    }

    private function copyAsset(string $from, string $to): void
    {
        $target = FCPATH . $to;
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        if (!copy(FCPATH . 'assets/app/demo/' . $from, $target)) {
            throw new \RuntimeException("Gagal menyalin {$from}. Pastikan folder public/assets/uploads bisa ditulis.");
        }
    }

    /** Waktu dalam menit terhadap hari H pukul 00.00. */
    private static function at(int $day, int $hour, int $minute = 0): int
    {
        return $day * 1440 + $hour * 60 + $minute;
    }

    public static function scenarios(): array
    {
        $blue  = '#1459A8';
        $red   = '#B92B1A';
        $green = '#2F6B3C';
        $black = '#10263B';
        $text  = static fn ($t, $c, $x, $y) => ['type' => 'teks', 'color' => $c, 'pts' => [[$x, $y]], 'text' => $t];
        $shape = static fn ($type, $c, ...$pts) => ['type' => $type, 'color' => $c, 'pts' => $pts];

        $border = [
            $shape('garis', $black, [.72, .50], [.71, .66], [.72, .82], [.71, .98]),
            $text('Garis batas', $black, .72, .47),
        ];
        $live = array_map(static fn ($u) => $u[3], self::UNITS);

        return [
            [
                'name'        => '1. Operasi amfibi Pulau Sela',
                'description' => 'Alur lengkap: pemusatan, lintas laut, penguasaan laut, pendaratan, konsolidasi.',
                'phases'      => [
                    [
                        'name' => 'Pemusatan', 'm' => self::at(-1, 6),
                        'note' => 'Gugus tugas berkumpul di barat laut. Pasukan naik ke Angkut Charlie.',
                        'pos'  => ['f' => [.14, .14], 'k' => [.20, .28], 'l' => [.10, .45], 's' => [.30, .10], 'h' => [.08, .24], 'p' => [.10, .62], 'a' => [.80, .80], 'b' => [.91, .66], 'n' => [.50, .90]],
                        'draw' => [$text('Pangkalan', $blue, .20, .66)],
                    ],
                    [
                        'name' => 'Lintas laut', 'm' => self::at(-1, 14),
                        'note' => 'Konvoi memasuki selat. Kapal selam mendahului untuk mengintai.',
                        'pos'  => ['f' => [.36, .30], 'k' => [.33, .43], 'l' => [.24, .32], 's' => [.46, .20], 'h' => [.29, .20], 'p' => [.23, .44], 'a' => [.73, .73], 'b' => [.86, .62], 'n' => [.60, .88]],
                        'draw' => [$shape('panah', $blue, [.40, .34], [.46, .42], [.49, .50])],
                    ],
                    [
                        'name' => 'Penguasaan laut', 'm' => self::at(0, 3),
                        'note' => 'Fregat, korvet, dan kapal selam mendorong lawan ke tenggara.',
                        'pos'  => ['f' => [.58, .55], 'k' => [.48, .58], 'l' => [.40, .33], 's' => [.68, .60], 'h' => [.55, .28], 'p' => [.40, .46], 'a' => [.80, .82], 'b' => [.93, .76], 'n' => [.66, .90]],
                        'draw' => [
                            $shape('panah', $blue, [.62, .62], [.67, .69], [.74, .75]),
                            $text('Dorong ke tenggara', $blue, .60, .74),
                        ],
                    ],
                    [
                        'name' => 'Pendaratan', 'm' => self::at(0, 7),
                        'note' => 'Pasukan mendarat di pantai selatan Pulau Sela dengan dukungan heli.',
                        'pos'  => ['f' => [.72, .64], 'k' => [.58, .55], 'l' => [.66, .44], 's' => [.81, .66], 'h' => [.66, .26], 'p' => [.77, .29], 'a' => [.86, .83], 'b' => [.94, .69], 'n' => [.74, .90]],
                        'via'  => ['l' => [[.50, .48]], 'p' => [[.50, .50], [.66, .43]]],
                        'draw' => [
                            $shape('area', $blue, [.73, .25], [.80, .23], [.84, .31], [.81, .37], [.74, .34]),
                            $text('Daerah pendaratan', $blue, .79, .19),
                        ],
                    ],
                    [
                        'name' => 'Konsolidasi', 'm' => self::at(0, 11),
                        'note' => 'Daerah pendaratan aman. Kapal perang menutup selat dari arah tenggara.',
                        'pos'  => ['f' => [.79, .64], 'k' => [.67, .60], 'l' => [.70, .46], 's' => [.86, .70], 'h' => [.70, .16], 'p' => [.81, .20], 'a' => [.90, .85], 'b' => [.95, .62], 'n' => [.76, .90]],
                        'draw' => [
                            $shape('garis', $blue, [.62, .70], [.72, .76], [.82, .80], [.93, .80]),
                            $text('Garis penjagaan', $blue, .73, .82),
                            $shape('area', $blue, [.75, .10], [.84, .09], [.87, .19], [.85, .30], [.76, .30]),
                        ],
                    ],
                ],
            ],
            [
                'name'        => '2. Penghalauan kapal pelanggar batas',
                'description' => 'Kejar dan usir: deteksi, pendekatan, pencegatan, pengawalan keluar.',
                'phases'      => [
                    [
                        'name' => 'Deteksi', 'm' => self::at(0, 5),
                        'note' => 'Radar menangkap Merah 1 mendekati garis batas. Kapal Ikan Tongkol ada di dekatnya.',
                        'pos'  => ['g' => [.32, .32], 'k' => [.22, .20], 'h' => [.14, .36], 'a' => [.92, .84], 'n' => [.55, .92], 'i' => [.63, .66]],
                        'draw' => array_merge($border, [$shape('panah', $red, [.88, .81], [.84, .78], [.79, .75])]),
                    ],
                    [
                        'name' => 'Pendekatan', 'm' => self::at(0, 6, 30),
                        'note' => 'Heli tiba lebih dulu untuk mengenali kapal. Patroli dan korvet menyusul.',
                        'pos'  => ['g' => [.47, .53], 'k' => [.37, .36], 'h' => [.64, .55], 'a' => [.79, .74], 'n' => [.60, .88], 'i' => [.61, .67]],
                        'draw' => $border,
                    ],
                    [
                        'name' => 'Pencegatan', 'm' => self::at(0, 8),
                        'note' => 'Patroli Golf memotong haluan Merah 1 dan memerintahkannya berbalik lewat radio.',
                        'pos'  => ['g' => [.64, .76], 'k' => [.50, .56], 'h' => [.68, .60], 'a' => [.71, .71], 'n' => [.62, .91], 'i' => [.56, .68]],
                        'via'  => ['g' => [[.55, .64], [.60, .72]]],
                        'draw' => array_merge($border, [$text('Titik cegat', $red, .77, .66)]),
                    ],
                    [
                        'name' => 'Pengawalan keluar', 'm' => self::at(0, 11),
                        'note' => 'Merah 1 dikawal sampai keluar batas. Korvet berjaga, heli kembali.',
                        'pos'  => ['g' => [.81, .76], 'k' => [.66, .66], 'h' => [.32, .28], 'a' => [.92, .83], 'n' => [.65, .90], 'i' => [.54, .72]],
                        'draw' => array_merge($border, [$shape('panah', $blue, [.75, .67], [.81, .69], [.87, .73])]),
                    ],
                ],
            ],
            [
                'name'        => '3. SAR Kapal Niaga Mawar',
                'description' => 'Contoh nonperang: pencarian dengan rute berbelok, evakuasi, dan penundaan kapal.',
                'phases'      => [
                    [
                        'name' => 'Panggilan darurat', 'm' => self::at(0, 7),
                        'note' => 'Kapal Niaga Mawar mati mesin dan hanyut. Kontak radio terputus.',
                        'pos'  => ['n' => [.80, .74], 'g' => [.46, .62], 'f' => [.34, .24], 'h' => [.34, .36], 'i' => [.66, .88]],
                        'draw' => [
                            $shape('area', $red, [.76, .68], [.83, .66], [.87, .74], [.83, .83], [.76, .81]),
                            $text('Posisi terakhir', $red, .81, .62),
                        ],
                    ],
                    [
                        'name' => 'Menuju lokasi', 'm' => self::at(0, 9),
                        'note' => 'Heli dan Patroli Golf bergerak lebih dulu. Fregat Alfa menyusul sebagai pusat kendali.',
                        'pos'  => ['n' => [.82, .77], 'g' => [.62, .70], 'f' => [.54, .52], 'h' => [.70, .62], 'i' => [.66, .87]],
                        'via'  => ['g' => [[.54, .62]], 'f' => [[.45, .46]]],
                        'draw' => [],
                    ],
                    [
                        'name' => 'Pencarian', 'm' => self::at(0, 11),
                        'note' => 'Heli menyisir daerah pencarian bolak-balik. Kapal Ikan Tongkol ikut membantu.',
                        'pos'  => ['n' => [.83, .80], 'g' => [.74, .78], 'f' => [.65, .63], 'h' => [.92, .85], 'i' => [.72, .90]],
                        'via'  => ['h' => [[.91, .62], [.91, .69], [.72, .69], [.72, .76], [.91, .76]]],
                        'draw' => [
                            $shape('area', $green, [.70, .58], [.93, .58], [.95, .90], [.70, .92]),
                            $text('Daerah pencarian', $green, .82, .55),
                        ],
                    ],
                    [
                        'name' => 'Evakuasi', 'm' => self::at(0, 13),
                        'note' => 'Mawar ditemukan. Heli mengangkat korban, Patroli Golf memasang tali tunda.',
                        'pos'  => ['n' => [.85, .82], 'g' => [.77, .85], 'f' => [.76, .70], 'h' => [.90, .72], 'i' => [.68, .91]],
                        'draw' => [$text('Mawar ditemukan', $green, .86, .62)],
                    ],
                    [
                        'name' => 'Kembali', 'm' => self::at(0, 18),
                        'note' => 'Heli membawa korban ke pangkalan. Mawar ditunda ke perairan aman.',
                        'pos'  => ['n' => [.67, .73], 'g' => [.60, .66], 'f' => [.58, .52], 'h' => [.10, .58], 'i' => [.66, .90]],
                        'draw' => [
                            $text('Pangkalan', $blue, .20, .66),
                        ],
                    ],
                ],
            ],
            [
                'name'        => '4. Latihan: coba sendiri',
                'description' => 'Baru berisi satu fase. Pakai ini untuk mencoba semua alat tanpa takut salah.',
                'phases'      => [
                    [
                        'name' => 'Posisi awal', 'm' => self::at(0, 8),
                        'note' => 'Klik "Simpan sebagai fase baru", geser beberapa unit, lalu tekan Putar.',
                        'pos'  => $live,
                    ],
                ],
            ],
        ];
    }
}
