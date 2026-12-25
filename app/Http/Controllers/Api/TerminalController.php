<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TerminalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $terminals = $request->user()
            ->terminals()
            ->where('terminals.empresa_id', $request->user()->empresa_id)
            ->where('terminals.active', true)
            ->orderBy('terminals.name')
            ->get([
                'terminals.id',
                'terminals.name',
                'terminals.latitude',
                'terminals.longitude',
                'terminals.radius_meters',
                'terminals.maximum_accuracy_meters',
            ]);

        return response()->json([
            'terminals' => $terminals,
        ]);
    }
}
