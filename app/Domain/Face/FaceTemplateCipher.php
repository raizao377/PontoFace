<?php

namespace App\Domain\Face;

use JsonException;
use RuntimeException;

class FaceTemplateCipher
{
    /**
     * @param  array<int, string>  $vectors
     * @return array{encrypted_vectors: string, key_version: int}
     *
     * @throws JsonException
     */
    public function encrypt(array $vectors, int $empresaId, int $userId, string $modelVersion): array
    {
        $keyVersion = (int) config('face.template_active_key_version', 1);
        $key = $this->tenantKey($empresaId, $keyVersion);
        $nonce = random_bytes(12);
        $associatedData = $this->associatedData($empresaId, $userId, $modelVersion, $keyVersion);
        $tag = '';
        $ciphertext = openssl_encrypt(
            json_encode($vectors, JSON_THROW_ON_ERROR),
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $associatedData,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Face template encryption failed.');
        }

        return [
            'encrypted_vectors' => json_encode([
                'version' => 1,
                'nonce' => base64_encode($nonce),
                'tag' => base64_encode($tag),
                'ciphertext' => base64_encode($ciphertext),
            ], JSON_THROW_ON_ERROR),
            'key_version' => $keyVersion,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function decrypt(string $encryptedVectors, int $empresaId, int $userId, string $modelVersion, int $keyVersion): array
    {
        $payload = json_decode($encryptedVectors, true);
        if (! is_array($payload) || ($payload['version'] ?? null) !== 1) {
            throw new RuntimeException('Face template payload is invalid.');
        }

        $nonce = base64_decode($payload['nonce'] ?? '', true);
        $tag = base64_decode($payload['tag'] ?? '', true);
        $ciphertext = base64_decode($payload['ciphertext'] ?? '', true);
        if ($nonce === false || strlen($nonce) !== 12 || $tag === false || strlen($tag) !== 16 || $ciphertext === false) {
            throw new RuntimeException('Face template payload is invalid.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->tenantKey($empresaId, $keyVersion),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $this->associatedData($empresaId, $userId, $modelVersion, $keyVersion),
        );
        $vectors = $plaintext === false ? null : json_decode($plaintext, true);

        if (! is_array($vectors) || ! array_is_list($vectors)) {
            throw new RuntimeException('Face template authentication failed.');
        }

        return $vectors;
    }

    private function tenantKey(int $empresaId, int $keyVersion): string
    {
        $configuredKeys = config('face.template_keys', []);
        $encodedKey = is_array($configuredKeys) ? ($configuredKeys[(string) $keyVersion] ?? null) : null;
        $masterKey = is_string($encodedKey) ? base64_decode($encodedKey, true) : false;

        if ($masterKey === false || strlen($masterKey) !== 32) {
            throw new RuntimeException('Face template encryption key is not configured.');
        }

        return hash_hkdf(
            'sha256',
            $masterKey,
            32,
            'pontogeo-face-template-v1',
            'empresa:'.$empresaId,
        );
    }

    private function associatedData(int $empresaId, int $userId, string $modelVersion, int $keyVersion): string
    {
        return implode(':', ['pontogeo-face-template', $empresaId, $userId, $modelVersion, $keyVersion]);
    }
}
