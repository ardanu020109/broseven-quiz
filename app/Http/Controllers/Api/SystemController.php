<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * SEMENTARA: dipakai untuk pengetesan Fase 1-2.
 * Hapus controller ini dan route-nya sebelum deployment.
 */
class SystemController extends Controller
{
    public function ping(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $database = true;
        } catch (Throwable $e) {
            $database = false;
        }

        return response()->json([
            'app' => config('app.name'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'database' => $database,
            'time' => now()->toIso8601String(),
        ]);
    }

    public function rolePing(Request $request): JsonResponse
    {
        $role = $request->user()->role;

        return response()->json([
            'message' => "Akses backend berhasil sebagai {$role->label()}.",
            'role' => $role->value,
        ]);
    }
}
