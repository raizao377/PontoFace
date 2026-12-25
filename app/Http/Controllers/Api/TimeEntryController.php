<?php

namespace App\Http\Controllers\Api;

use App\Domain\Face\FaceTemplateCipher;
use App\Domain\Ponto\RegisterTimeEntry;
use App\Http\Controllers\Controller;
use App\Models\Ponto\FaceChallenge;
use App\Models\Ponto\FaceTemplate;
use App\Models\Ponto\TimeEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TimeEntryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $entries = TimeEntry::query()
            ->where('empresa_id', $user->empresa_id)
            ->where('user_id', $user->id)
            ->with('terminal:id,name')
            ->latest('recorded_at')
            ->limit(30)
            ->get(['id', 'terminal_id', 'recorded_at', 'match_score']);

        return response()->json([
            'time_entries' => $entries->map(fn (TimeEntry $entry): array => [
                'id' => $entry->id,
                'recorded_at' => $entry->recorded_at?->toIso8601String(),
                'terminal_name' => $entry->terminal?->name,
                'match_score' => $entry->match_score,
            ])->values(),
        ]);
    }

    public function store(
        Request $request,
        RegisterTimeEntry $registerTimeEntry,
        FaceTemplateCipher $cipher,
    ): JsonResponse {
        $payload = $request->validate([
            'terminal_id' => ['required', 'integer', 'exists:terminals,id'],
            'device_id' => ['required', 'string', 'max:128'],
            'challenge_id' => ['required', 'integer'],
            'challenge_nonce' => ['required', 'string', 'size:64'],
            'photos' => ['required', 'array', 'size:2'],
            'photos.*' => ['required', 'string', 'max:1500000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'is_mock_location' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $empresaId = (int) $user->empresa_id;
        $terminal = $user->terminals()
            ->where('terminals.empresa_id', $empresaId)
            ->find($payload['terminal_id']);

        if ($terminal === null) {
            abort(403, 'Terminal is not available for this user.');
        }

        $challenge = FaceChallenge::query()
            ->whereKey($payload['challenge_id'])
            ->where('empresa_id', $empresaId)
            ->where('user_id', $user->id)
            ->where('terminal_id', $terminal->id)
            ->where('device_id', $payload['device_id'])
            ->where('nonce', $payload['challenge_nonce'])
            ->first();

        if ($challenge === null) {
            return response()->json(['recorded' => false, 'reason' => 'challenge_invalid'], 422);
        }

        $template = FaceTemplate::query()
            ->where('empresa_id', $empresaId)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->first();

        if ($template === null) {
            return response()->json(['recorded' => false, 'reason' => 'face_enrollment_required'], 409);
        }

        try {
            $vectors = $cipher->decrypt(
                $template->encrypted_vectors,
                $empresaId,
                $user->id,
                $template->model_version,
                $template->key_version,
            );
        } catch (RuntimeException) {
            return response()->json(['recorded' => false, 'reason' => 'service_unavailable'], 503);
        }

        $result = $registerTimeEntry->register(
            empresa: $user->empresa,
            collaborator: $user,
            terminal: $terminal,
            deviceId: $payload['device_id'],
            challenge: $challenge,
            photos: $payload['photos'],
            latitude: (float) $payload['latitude'],
            longitude: (float) $payload['longitude'],
            accuracyMeters: isset($payload['accuracy_meters']) ? (float) $payload['accuracy_meters'] : null,
            isMockLocation: (bool) $payload['is_mock_location'],
            enrolledVectors: $vectors,
        );

        if (! $result->recorded) {
            $status = $result->blocked ? 429 : match ($result->reason) {
                'service_unavailable' => 503,
                'face_enrollment_required' => 409,
                default => 422,
            };

            return response()->json([
                'recorded' => false,
                'reason' => $result->reason,
                'blocked' => $result->blocked,
            ], $status);
        }

        return response()->json([
            'recorded' => true,
            'time_entry' => [
                'id' => $result->timeEntry->id,
                'recorded_at' => $result->timeEntry->recorded_at->toIso8601String(),
                'match_score' => $result->timeEntry->match_score,
            ],
        ], 201);
    }
}
