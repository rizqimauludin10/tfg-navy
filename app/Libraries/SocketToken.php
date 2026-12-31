<?php

namespace App\Libraries;

/**
 * Tiket masuk untuk server Socket.IO.
 *
 * PHP menandatangani identitas user (HMAC-SHA256), server Node memeriksanya.
 * Kunci rahasia dicari dengan urutan:
 *   1. socket.secret di .env  (atau env SOCKET_SECRET), minimal 32 karakter
 *   2. file writable/socket_secret.key, dibuat otomatis bila belum ada
 */
class SocketToken
{
    private const TTL = 300; // tiket hanya dipakai saat menyambung

    public static function create(array $user, ?int $mapId): string
    {
        $payload = self::b64(json_encode([
            'uid'    => (int) $user['user_id'],
            'name'   => (string) $user['name'],
            'role'   => (string) $user['role'],
            'map_id' => $mapId,
            'exp'    => time() + self::TTL,
        ], JSON_INVALID_UTF8_SUBSTITUTE));

        return $payload . '.' . self::b64(hash_hmac('sha256', $payload, self::secret(), true));
    }

    private static function secret(): string
    {
        $secret = (string) (env('socket.secret') ?: env('SOCKET_SECRET') ?: '');
        if (strlen($secret) >= 32) {
            return $secret;
        }

        $file = WRITEPATH . 'socket_secret.key';
        // Mode "x" gagal bila file sudah ada, jadi dua request bersamaan tidak saling menimpa
        $handle = is_file($file) ? false : @fopen($file, 'x');
        if ($handle) {
            fwrite($handle, bin2hex(random_bytes(32)));
            fclose($handle);
        }

        $secret = trim((string) @file_get_contents($file));
        if (strlen($secret) < 32) {
            throw new \RuntimeException('Kunci socket tidak bisa dibaca. Pastikan folder writable bisa ditulis.');
        }
        return $secret;
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
