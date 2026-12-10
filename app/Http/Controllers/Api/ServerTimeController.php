<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Date;

class ServerTimeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $serverTime = Date::now('UTC');

        return response()->json([
            'timezone' => 'UTC',
            'iso8601' => $serverTime->format('Y-m-d\TH:i:s\Z'),
            'timestamp' => $serverTime->getTimestamp(),
        ]);
    }
}
