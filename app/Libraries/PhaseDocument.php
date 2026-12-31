<?php

namespace App\Libraries;

/**
 * Memeriksa dan membersihkan dokumen fase kiriman browser.
 *
 * Bentuk satu fase:
 *   id    : penanda unik
 *   name  : nama fase
 *   note  : catatan untuk paparan
 *   m     : waktu dalam menit terhadap hari H pukul 00.00 (H-1 06.00 = -1080)
 *   pos   : {unit_id: [a, b]}            posisi unit di fase ini
 *   via   : {unit_id: [[a, b], ...]}     titik belok menuju fase ini
 *   draw  : [{id, type, color, pts, text}] panah, garis, area, teks
 *
 * [a, b] = [x, y] skala 0..1 untuk peta gambar, atau [lat, lng] untuk Google Maps.
 */
class PhaseDocument
{
    private const MAX_PHASES = 100;
    private const MAX_POINTS = 200;
    private const TYPES      = ['panah', 'garis', 'area', 'teks'];

    public function __construct(private bool $google)
    {
    }

    /** @throws \InvalidArgumentException pesan siap tampil ke user */
    public function clean($phases): array
    {
        if (!is_array($phases) || !array_is_list($phases) || !$phases) {
            throw new \InvalidArgumentException('Skenario minimal punya satu fase.');
        }
        if (count($phases) > self::MAX_PHASES) {
            throw new \InvalidArgumentException('Maksimal ' . self::MAX_PHASES . ' fase.');
        }

        $result = [];
        $last   = null;
        foreach ($phases as $i => $p) {
            $label = 'Fase ' . ($i + 1);
            if (!is_array($p) || !is_int($p['m'] ?? null) || abs($p['m']) > 525600) {
                throw new \InvalidArgumentException($label . ': waktunya tidak valid.');
            }
            if ($last !== null && $p['m'] <= $last) {
                throw new \InvalidArgumentException($label . ': waktunya harus setelah fase sebelumnya.');
            }
            $last = $p['m'];

            $pos = $via = [];
            foreach ($this->map($p['pos'] ?? []) as $unit => $point) {
                $pos[$unit] = $this->point($point, $label);
            }
            foreach ($this->map($p['via'] ?? []) as $unit => $points) {
                if ($points) {
                    $via[$unit] = $this->points($points, $label);
                }
            }

            $result[] = [
                'id'   => $this->text($p['id'] ?? '', 40) ?: bin2hex(random_bytes(4)),
                'name' => $this->text($p['name'] ?? '', 100),
                'note' => $this->text($p['note'] ?? '', 1000),
                'm'    => $p['m'],
                'pos'  => (object) $pos,
                'via'  => (object) $via,
                'draw' => $this->drawings($p['draw'] ?? [], $label),
            ];
        }
        return $result;
    }

    private function drawings($items, string $label): array
    {
        if (!is_array($items) || count($items) > 200) {
            throw new \InvalidArgumentException($label . ': gambar terlalu banyak.');
        }
        $result = [];
        foreach ($items as $d) {
            $type = $d['type'] ?? null;
            if (!in_array($type, self::TYPES, true)) {
                throw new \InvalidArgumentException($label . ': jenis gambar tidak dikenal.');
            }
            $color    = (string) ($d['color'] ?? '');
            $result[] = [
                'id'    => $this->text($d['id'] ?? '', 40),
                'type'  => $type,
                'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#10263B',
                'pts'   => $this->points($d['pts'] ?? [], $label),
                'text'  => $this->text($d['text'] ?? '', 100),
            ];
        }
        return $result;
    }

    private function map($value): array
    {
        if (!is_array($value) || count($value) > 500) {
            throw new \InvalidArgumentException('Data unit tidak valid.');
        }
        // Kunci harus id unit (angka)
        return array_filter($value, static fn ($k) => ctype_digit((string) $k), ARRAY_FILTER_USE_KEY);
    }

    private function points($points, string $label): array
    {
        if (!is_array($points) || !$points || count($points) > self::MAX_POINTS) {
            throw new \InvalidArgumentException($label . ': jumlah titik tidak valid.');
        }
        return array_map(fn ($p) => $this->point($p, $label), array_values($points));
    }

    private function point($p, string $label): array
    {
        [$a, $b]       = [$p[0] ?? null, $p[1] ?? null];
        [$min, $aMax, $bMin, $bMax] = $this->google ? [-90, 90, -180, 180] : [0, 1, 0, 1];
        if (!is_numeric($a) || !is_numeric($b) || $a < $min || $a > $aMax || $b < $bMin || $b > $bMax) {
            throw new \InvalidArgumentException($label . ': ada koordinat di luar peta.');
        }
        return [round((float) $a, 6), round((float) $b, 6)];
    }

    private function text($value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, $max) : '';
    }
}
