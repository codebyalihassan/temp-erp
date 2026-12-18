<?php


namespace App\Traits;

use Illuminate\Support\Facades\Log;


trait GenerateEncodedToken
{

    function generateToken($id)
    {
        try {
            $secretKey = config('sensitive.app.encoded_token_secret');
            $cipher = 'AES-256-CBC';

            $ivLength = openssl_cipher_iv_length($cipher);
            if ($ivLength === false) {
                return false;
            }

            $iv = random_bytes($ivLength);
            if ($iv === false) {
                return false;
            }
            $expiresAfter = 3600; // 1 hour

            $payload = json_encode([
                'id'   => $id,
                'time' => time() + $expiresAfter
            ]);

            if ($payload === false) {
                return false;
            }

            $encrypted = openssl_encrypt(
                $payload,
                $cipher,
                hash('sha256', $secretKey, true),
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($encrypted === false) {
                return false;
            }

            // HEX encoding → ONLY [0-9a-f]
            return bin2hex($iv . $encrypted);
        } catch (\Exception $e) {
            Log::error('Error generating token: ' . $e->getMessage());
            return false;
        }
    }


    function decodeToken($token)
    {
        try {
            if (empty($token)) {
                return false;
            }

            $secretKey = config('sensitive.app.encoded_token_secret');
            $cipher = 'AES-256-CBC';

            // Convert HEX back to binary
            $data = hex2bin($token);
            if ($data === false) {
                return false;
            }

            $ivLength = openssl_cipher_iv_length($cipher);
            if ($ivLength === false) {
                return false;
            }

            if (strlen($data) <= $ivLength) {
                return false;
            }

            $iv = substr($data, 0, $ivLength);
            $encrypted = substr($data, $ivLength);

            $decrypted = openssl_decrypt(
                $encrypted,
                $cipher,
                hash('sha256', $secretKey, true),
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($decrypted === false) {
                return false;
            }

            $decoded = json_decode($decrypted, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return false;
            }

            return $decoded;
        } catch (\Exception $e) {
            Log::error('Error decoding token: ' . $e->getMessage());
            return false;
        }
    }

    

    public function generateLongSafeToken(int $id, int $ttlSeconds = 3600): string
    {
        try {
            $secretKey = config('sensitive.app.encoded_token_secret');
            $cipher = 'AES-256-CBC';

            $ivLength = openssl_cipher_iv_length($cipher);
            if ($ivLength === false) {
                return false;
            }

            $iv = random_bytes($ivLength);
            if ($iv === false) {
                return false;
            }

            $randomBytes = random_bytes(24);
            if ($randomBytes === false) {
                return false;
            }

            $payload = json_encode([
                'id'  => $id,
                'exp' => time() + $ttlSeconds,
                'rnd' => bin2hex($randomBytes) // adds length & randomness
            ]);

            if ($payload === false) {
                return false;
            }

            $encrypted = openssl_encrypt(
                $payload,
                $cipher,
                hash('sha256', $secretKey, true),
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($encrypted === false) {
                return false;
            }

            // HEX encoding → ONLY 0-9 a-f
            return bin2hex($iv . $encrypted);
        } catch (\Exception $e) {
            Log::error('Error generating long safe token: ' . $e->getMessage());
            return false;
        }
    }

    public function decodeLongSafeToken(string $token)
    {
        try {
            if (empty($token)) {
                return false;
            }

            // Ensure token contains ONLY hex characters
            if (!ctype_xdigit($token)) {
                return false;
            }

            $secretKey = config('sensitive.app.encoded_token_secret');
            $cipher = 'AES-256-CBC';

            $binary = hex2bin($token);
            if ($binary === false) {
                return false;
            }

            $ivLength = openssl_cipher_iv_length($cipher);
            if ($ivLength === false) {
                return false;
            }

            if (strlen($binary) <= $ivLength) {
                return false;
            }

            $iv = substr($binary, 0, $ivLength);
            $encrypted = substr($binary, $ivLength);

            $decrypted = openssl_decrypt(
                $encrypted,
                $cipher,
                hash('sha256', $secretKey, true),
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($decrypted === false) {
                return false;
            }

            $data = json_decode($decrypted, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return false;
            }

            // Validate payload
            if (
                !is_array($data) ||
                !isset($data['id'], $data['exp']) ||
                $data['exp'] < time()
            ) {
//                return false;
            }

            return $data['id']; // id, exp, rnd
        } catch (\Exception $e) {
            Log::error('Error decoding long safe token: ' . $e->getMessage());
            return false;
        }
    }
}
