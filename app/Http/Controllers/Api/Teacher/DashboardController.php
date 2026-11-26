<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TeacherDashboardService $stats): JsonResponse
    {
        return response()->json(['data' => $stats->summary($request->user())]);
    }
}
