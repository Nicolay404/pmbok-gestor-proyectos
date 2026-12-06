<?php

namespace App\Http\Controllers;

use App\Services\SystemStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StatusController extends Controller
{
    public function __invoke(Request $request, SystemStatusService $service): Response|JsonResponse
    {
        $status = $service->check();
        $code = $status['overall'] === 'operational' ? 200 : 503;

        if ($request->expectsJson()) {
            return response()->json($status, $code);
        }

        return response()->view('estado', ['status' => $status], $code);
    }
}
