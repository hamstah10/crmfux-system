<?php

namespace App\Service\VehicleData;

class VehicleApiCryptoService
{
    private const CIPHER = 'aes-256-cbc';

    public function __construct(private readonly string $secret)
    {
    }

    public function encrypt(string $plain): string
    {
        $key = hash('sha256', $this->secret, true);
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivLength);

        $encrypted = openssl_encrypt($plain, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
        if ($encrypted === false) {
            throw new \RuntimeException('Token encryption failed.');
        }

        return base64_encode($iv . $encrypted);
    }

    public function decrypt(string $cipherText): string
    {
        $raw = base64_decode($cipherText, true);
        if ($raw === false) {
            throw new \RuntimeException('Invalid encrypted token payload.');
        }

        $key = hash('sha256', $this->secret, true);
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = substr($raw, 0, $ivLength);
        $cipherPayload = substr($raw, $ivLength);

        $plain = openssl_decrypt($cipherPayload, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            throw new \RuntimeException('Token decryption failed.');
        }

        return $plain;
    }
}
