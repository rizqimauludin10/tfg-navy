<?php

namespace App\Controllers;

use App\Libraries\SocketToken;
use App\Models\MapModel;

class SocketController extends BaseController
{
    // API — tiket untuk menyambung ke server Socket.IO
    public function token()
    {
        $map = (new MapModel())->getActiveMap();

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
            'status' => 'ok',
            'token'  => SocketToken::create([
                'user_id' => session()->get('user_id'),
                'name'    => session()->get('name'),
                'role'    => session()->get('role'),
            ], $map ? (int) $map['id'] : null),
        ]);
    }
}
