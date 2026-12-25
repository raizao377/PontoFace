<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ponto\FaceChallenge;
use App\Models\Ponto\FaceTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class FaceChallengeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'terminal_id' => ['required', 'integer', 'exists:terminals,id'],
            'device_id' => ['required', 'string', 'max:128'],
        ]);

        $user = $request->user();
        $empresaId = (int) $user->empresa_id;
        $terminal = $user->terminals()
            ->where('terminals.empresa_id', $empresaId)
            ->where('terminals.active', true)
            ->find($payload['terminal_id']);

        if ($terminal === null) {
            abort(403, 'Terminal is not available for this user.');
        }

        $hasActiveTemplate = FaceTemplate::query()
            ->where('empresa_id', $empresaId)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->exists();

        if (! $hasActiveTemplate) {
            return response()->json(['reason' => 'face_enrollment_required'], 409);
        }

        FaceChallenge::query()
            ->where('empresa_id', $empresaId)
            ->where('user_id', $user->id)
            ->where('device_id', $payload['device_id'])
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->update(['used_at' => now()]);

        $challenge = FaceChallenge::query()->create([
            'empresa_id' => $empresaId,
            'user_id' => $user->id,
            'terminal_id' => $terminal->id,
            'device_id' => $payload['device_id'],
            'nonce' => Str::random(64),
            'action' => Arr::random(FaceChallenge::actions()),
            'expires_at' => now()->addSeconds(max(30, (int) config('face.challenge_ttl_seconds', 90))),
        ]);

        return response()->json([
            'id' => $challenge->id,
            'nonce' => $challenge->nonce,
            'action' => $challenge->action,
            'device_id' => $challenge->device_id,
            'terminal_id' => $challenge->terminal_id,
            'expires_at' => $challenge->expires_at->toIso8601String(),
        ], 201);
    }
}
