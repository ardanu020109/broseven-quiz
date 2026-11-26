<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ActivityLog::query()->with('user:id,name');

        if ($user->isTeacher()) {
            // Teacher: aktivitas dirinya dan student miliknya.
            $studentIds = User::query()->students()->where('teacher_id', $user->id)->select('id');

            $query->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('user_id', $studentIds));
        } elseif (! $user->isSuperadmin()) {
            // Student: ditambahkan pada fase Student.
            return response()->json(['data' => []]);
        }

        $logs = $query->latest('created_at')->latest('id')->limit(10)->get();

        return response()->json(['data' => ActivityLogResource::collection($logs)->resolve()]);
    }
}
