<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Spt_document_token
{
    private $key;

    public function __construct()
    {
        $this->key = (string) config_item('spt_document_token_key');
    }

    public function create($idSpt, $ttl = 600)
    {
        if ((int) $idSpt < 1) {
            return false;
        }

        return $this->encode([
            'id_spt' => (int) $idSpt,
            'exp'    => time() + max(1, (int) $ttl),
            'nonce'  => bin2hex(random_bytes(16))
        ]);
    }

    public function createBundle($startDate, $endDate, $ttl = 600)
    {
        if ($startDate === '' || $endDate === '') {
            return false;
        }

        return $this->encode([
            'scope' => 'bundle',
            'start' => $startDate,
            'end'   => $endDate,
            'exp'   => time() + max(1, (int) $ttl),
            'nonce' => bin2hex(random_bytes(16))
        ]);
    }

    public function decodeBundle($token)
    {
        $data = $this->decode($token);
        if (!$data || ($data['scope'] ?? '') !== 'bundle') {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['start'] ?? '')) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['end'] ?? ''))) {
            return false;
        }

        return [
            'start' => $data['start'],
            'end' => $data['end'],
            'exp' => (int) $data['exp']
        ];
    }

    private function encode(array $data)
    {
        if ($this->key === '') {
            return false;
        }

        $payload = json_encode($data);
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt($payload, 'AES-256-CBC', $this->key, OPENSSL_RAW_DATA, $iv);

        if ($ciphertext === false) {
            return false;
        }

        $body = $iv . $ciphertext;
        $signature = hash_hmac('sha256', $body, $this->key, true);

        return $this->base64UrlEncode($body . $signature);
    }

    public function decode($token)
    {
        if ($this->key === '' || !is_string($token) || $token === '') {
            return false;
        }

        $binary = $this->base64UrlDecode($token);
        if ($binary === false || strlen($binary) <= 48) {
            return false;
        }

        $body = substr($binary, 0, -32);
        $signature = substr($binary, -32);
        $expectedSignature = hash_hmac('sha256', $body, $this->key, true);
        if (!hash_equals($expectedSignature, $signature)) {
            return false;
        }

        $iv = substr($body, 0, 16);
        $ciphertext = substr($body, 16);
        $payload = openssl_decrypt($ciphertext, 'AES-256-CBC', $this->key, OPENSSL_RAW_DATA, $iv);
        $data = is_string($payload) ? json_decode($payload, true) : null;

        if (!is_array($data) || (int) ($data['exp'] ?? 0) < time()) {
            return false;
        }

        return $data;
    }

    private function base64UrlEncode($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode($value)
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        return $decoded === false ? false : $decoded;
    }
}
