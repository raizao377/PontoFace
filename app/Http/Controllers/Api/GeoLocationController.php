<?php

namespace App\Http\Controllers\Api;

use App\Domain\Geo\GeofenceResult;
use App\Domain\Geo\GeofenceValidator;
use App\Http\Controllers\Controller;
use App\Models\Geo\BlockedLocationAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoLocationController extends Controller
{
    public function validateLocation(
        Request $request,
        GeofenceValidator $validator,
    ): JsonResponse {
        $terminalPayload = $request->validate([
            'terminal_id' => ['required', 'integer', 'exists:terminals,id'],
        ]);

        $terminal = $request->user()
            ->terminals()
            ->where('terminals.empresa_id', $request->user()->empresa_id)
            ->find($terminalPayload['terminal_id']);

        if ($terminal === null) {
            abort(403, 'Terminal is not available for this user.');
        }

        $payload = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => [
                $terminal->maximum_accuracy_meters !== null ? 'required' : 'nullable',
                'numeric',
                'min:0',
            ],
            'is_mock_location' => ['required', 'boolean'],
        ]);

        $result = ! $terminal->active
            ? new GeofenceResult(false, 0.0, 'terminal_inactive')
            : $validator->validate(
                terminalLatitude: (float) $terminal->latitude,
                terminalLongitude: (float) $terminal->longitude,
                terminalRadiusMeters: (float) $terminal->radius_meters,
                employeeLatitude: (float) $payload['latitude'],
                employeeLongitude: (float) $payload['longitude'],
                maximumAccuracyMeters: $terminal->maximum_accuracy_meters !== null
                    ? (float) $terminal->maximum_accuracy_meters
                    : null,
                actualAccuracyMeters: isset($payload['accuracy_meters'])
                    ? (float) $payload['accuracy_meters']
                    : null,
                isMockLocation: (bool) $payload['is_mock_location'],
            );

        if (! $result->isAllowed) {
            BlockedLocationAttempt::query()->create([
                'user_id' => $request->user()->id,
                'terminal_id' => $terminal->id,
                'latitude' => $payload['latitude'],
                'longitude' => $payload['longitude'],
                'accuracy_meters' => $payload['accuracy_meters'] ?? null,
                'distance_meters' => $result->distanceMeters,
                'reason' => $result->reason,
                'is_mock_location' => $payload['is_mock_location'],
            ]);
        }

        return response()->json([
            'allowed' => $result->isAllowed,
            'reason' => $result->reason,
            'distance_meters' => round($result->distanceMeters, 2),
        ]);
    }
}
