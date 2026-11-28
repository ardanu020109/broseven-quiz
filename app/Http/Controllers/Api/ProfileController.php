<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdatePhotoRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use App\Services\ImageStorage;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengaturan akun milik user yang sedang login (semua role).
 * Selalu memakai $request->user(): tidak ada id dari frontend.
 */
class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();

        $user->fill([
            'name' => trim($request->validated('name')),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
        ])->save();

        ActivityLogger::record('profile.updated', "{$user->name} memperbarui profilnya.", $user);

        return new UserResource($user);
    }

    public function updatePassword(UpdatePasswordRequest $request, AccountService $accounts): JsonResponse
    {
        $user = $request->user();

        $user->password = Hash::make($request->validated('password'));
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Keluarkan perangkat lain, pertahankan sesi saat ini.
        $accounts->revokeSessions($user, $request->session()->getId());

        ActivityLogger::record('profile.password_changed', "{$user->name} mengubah password.", $user);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    public function updatePhoto(UpdatePhotoRequest $request): UserResource
    {
        $user = $request->user();
        $old = $user->profile_photo;

        $user->profile_photo = app(ImageStorage::class)->store($request->file('photo'), 'profile-photos', 512);
        $user->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        ActivityLogger::record('profile.photo_updated', "{$user->name} memperbarui foto profil.", $user);

        return new UserResource($user);
    }

    public function destroyPhoto(Request $request): UserResource
    {
        $user = $request->user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->profile_photo = null;
            $user->save();

            ActivityLogger::record('profile.photo_deleted', "{$user->name} menghapus foto profil.", $user);
        }

        return new UserResource($user);
    }
}
