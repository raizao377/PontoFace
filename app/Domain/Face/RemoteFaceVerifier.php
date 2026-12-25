<?php

namespace App\Domain\Face;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class RemoteFaceVerifier implements FaceVerifier
{
    public function verify(FaceVerificationRequest $request): FaceVerificationResult
    {
        $serviceUrl = config('face.service_url');
        $serviceToken = config('face.service_token');

        if (! is_string($serviceUrl) || trim($serviceUrl) === ''
            || ! is_string($serviceToken) || trim($serviceToken) === '') {
            return FaceVerificationResult::unavailable('face_service_not_configured');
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
            return FaceVerificationResult::unavailable('face_service_transport_not_allowed');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken(trim($serviceToken))
                ->connectTimeout(max(1, (int) config('face.connect_timeout_seconds', 1)))
                ->timeout(max(1, (int) config('face.timeout_seconds', 3)))
                ->post($serviceUrl.'/verify', [
                    'photos' => $request->photos,
                    'challenge_nonce' => $request->challengeNonce,
                    'challenge_action' => $request->challengeAction,
                    'enrolled_vectors' => $request->enrolledVectors,
                ]);
        } catch (ConnectionException) {
            return FaceVerificationResult::unavailable();
        }

        if ($response->status() === 422) {
            return FaceVerificationResult::rejected('face_input_rejected');
        }

        if (! $response->successful()) {
            return FaceVerificationResult::unavailable();
        }

        $payload = $response->json();

        if (! is_array($payload)
            || ! is_bool($payload['matched'] ?? null)
            || ! is_bool($payload['liveness_passed'] ?? null)
            || (! is_float($payload['score'] ?? null) && ! is_int($payload['score'] ?? null))
            || ! is_finite((float) $payload['score'])) {
            return FaceVerificationResult::unavailable('face_service_invalid_response');
        }

        $score = (float) $payload['score'];

        if (! $payload['matched']) {
            return FaceVerificationResult::rejected('face_mismatch', score: $score);
        }

        if (! $payload['liveness_passed']) {
            return FaceVerificationResult::livenessFailed($score);
        }

        return FaceVerificationResult::verified($score);
    }
}
