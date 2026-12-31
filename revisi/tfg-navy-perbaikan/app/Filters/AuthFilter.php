<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isApi   = str_starts_with(uri_string(), 'api/');

        // Cek ulang ke database: user yang dihapus atau diganti role-nya langsung terdampak
        $user = $session->get('logged_in')
            ? (new UserModel())->find($session->get('user_id'))
            : null;

        if (!$user) {
            $session->remove(['logged_in', 'user_id', 'name', 'email', 'role']);

            if ($isApi) {
                return $this->jsonError(401, 'Sesi habis. Silakan login lagi.');
            }
            return redirect()->to('/auth/login');
        }

        if ($user['role'] !== $session->get('role') || $user['name'] !== $session->get('name')) {
            $session->set(['role' => $user['role'], 'name' => $user['name']]);
        }

        if ($arguments && !in_array($user['role'], $arguments, true)) {
            if ($isApi) {
                return $this->jsonError(403, 'Akses ditolak.');
            }
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }

    private function jsonError(int $code, string $message): ResponseInterface
    {
        return service('response')->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }
}
