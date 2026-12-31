<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Membuat akun superadmin pertama. Password tidak lagi ditulis di kode:
 *   - isi tfg.adminPassword di .env (minimal 8 karakter), atau
 *   - kosongkan, nanti dibuat acak dan ditampilkan SEKALI di terminal.
 */
class UserSeeder extends Seeder
{
    public function run()
    {
        $email = env('tfg.adminEmail') ?: 'superadmin@tracksys.com';

        if ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
            CLI::write("User {$email} sudah ada, tidak diubah.", 'yellow');
            return;
        }

        $password = (string) env('tfg.adminPassword');
        $isRandom = strlen($password) < 8;
        if ($isRandom) {
            $password = bin2hex(random_bytes(6));
        }

        $this->db->table('users')->insert([
            'name'       => 'Super Admin',
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'role'       => 'superadmin',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        CLI::write("Superadmin dibuat: {$email}", 'green');
        if ($isRandom) {
            CLI::write("Password: {$password}  (catat sekarang, tidak ditampilkan lagi)", 'green');
        }
    }
}
