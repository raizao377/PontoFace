<?php

namespace App\Http\Controllers\Api;

use App\Domain\Face\EnrollFaceTemplate;
use App\Http\Controllers\Controller;
use App\Models\Ponto\FaceTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FaceEnrollmentController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $template = FaceTemplate::query()
            ->where('empresa_id', $request->user()->empresa_id)
            ->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')
            ->first();

        return response()->json([
            'enrolled' => $template !== null,
            'consented_at' => $template?->consented_at?->toIso8601String(),
        ]);
    }

    public function store(Request $request, EnrollFaceTemplate $enroll): JsonResponse
    {
        $payload = $request->validate([
            'consent_confirmed' => ['required', 'accepted'],
            'photos' => ['required', 'array', 'min:3', 'max:8'],
            'photos.*' => ['required', 'string', 'max:8000000'],
        ]);

        if (array_sum(array_map('strlen', $payload['photos'])) > 24_000_000) {
            throw ValidationException::withMessages([
                'photos' => ['O conjunto de imagens excede o limite permitido.'],
            ]);
        }

        try {
            $template = $enroll->execute($request->user(), $payload['photos']);
        } catch (RuntimeException) {
            return response()->json([
                'message' => 'Não foi possível concluir o cadastro facial. Tente novamente mais tarde.',
            ], 503);
        }

        return response()->json([
            'enrolled' => true,
            'consented_at' => $template->consented_at->toIso8601String(),
        ], 201);
    }

    public function destroy(Request $request, EnrollFaceTemplate $enroll): JsonResponse
    {
        $enroll->revoke($request->user());

        return response()->json(status: 204);
    }
}
