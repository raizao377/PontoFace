<?php

namespace App\Domain\Face;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemoteFaceEmbedder
{
    /**
     * @param  array<int, string>  $photos
     * @return array<int, string>
     */
    public function enroll(array $photos): array
    {
        $serviceUrl = config('face.service_url');
        $serviceToken = config('face.service_token');

        if (! is_string($serviceUrl) || trim($serviceUrl) === ''
            || ! is_string($serviceToken) || trim($serviceToken) === '') {
            throw new RuntimeException('Face enrollment service is not configured.');
        }

        $serviceUrl = rtrim(trim($serviceUrl), '/');
        $parsedServiceUrl = parse_url($serviceUrl);

        $serviceScheme = is_array($parsedServiceUrl) ? ($parsedServiceUrl['scheme'] ?? null) : null;
        $serviceHost = is_array($parsedServiceUrl) ? ($parsedServiceUrl['host'] ?? null) : null;
        $isLocalLoopbackHttp = app()->environment('local')
            && $serviceScheme === 'http'
            && in_array($serviceHost, ['127.0.0.1', 'localhost', '::1'], true);

        if (! is_array($parsedServiceUrl)
            || ($serviceScheme !== 'https' && ! $isLocalLoopbackHttp)
            || empty($serviceHost)) {
            throw new RuntimeException('Face enrollment service transport is not allowed.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken(trim($serviceToken))
                ->connectTimeout(max(1, (int) config('face.connect_timeout_seconds', 1)))
                ->timeout(max(1, (int) config('face.enrollment_timeout_seconds', 30)))
                ->post($serviceUrl.'/enroll', [
                    'photos' => $photos,
                    'consent_confirmed' => true,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Face enrollment service is unavailable.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Face enrollment service rejected the request.');
        }

        $vectors = $response->json('vectors');
        if (! is_array($vectors) || count($vectors) < 3 || count($vectors) > 8) {
            throw new RuntimeException('Face enrollment service returned an invalid response.');
        }

        foreach ($vectors as $vector) {
            if (! is_string($vector)
                || base64_decode($vector, true) === false
                || strlen((string) base64_decode($vector, true)) !== 2048) {
                throw new RuntimeException('Face enrollment service returned an invalid response.');
            }
        }

        return array_values($vectors);
    }
}
