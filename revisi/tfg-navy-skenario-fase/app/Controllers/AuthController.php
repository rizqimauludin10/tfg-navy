<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\UserModel;

class AuthController extends BaseController
{

    public function login()
    {
        // Kalau sudah login, redirect ke dashboard
        if (session()->get('logged_in')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function doLogin()
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        // Maksimal 10 percobaan per 5 menit untuk kombinasi IP + email
        $throttler = service('throttler');
        $key       = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($email));
        if (!$throttler->check($key, 10, 5 * MINUTE)) {
            return redirect()->back()
                ->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . $throttler->getTokenTime() . ' detik.')
                ->withInput();
        }

        $userModel = new UserModel();
        $user      = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            return redirect()->back()->with('error', 'Email atau password salah.')->withInput();
        }

        $throttler->remove($key);

        // ID session baru setelah login (mencegah session fixation)
        session()->regenerate(true);

        // Simpan session
        session()->set([
            'logged_in' => true,
            'user_id'   => $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
        ]);

        return redirect()->to('/dashboard');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/auth/login');
    }
}