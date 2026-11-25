<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateWebsiteSettingsRequest;
use App\Services\WebsiteSettingAdminService;
use Illuminate\Http\JsonResponse;

class WebsiteSettingController extends Controller
{
    public function __construct(private readonly WebsiteSettingAdminService $service)
    {
    }

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->service->editable()]);
    }

    public function update(UpdateWebsiteSettingsRequest $request): JsonResponse
    {
        $data = $this->service->update($request->validated());

        return response()->json([
            'message' => 'Pengaturan website berhasil dipublikasikan.',
            'data' => $data,
        ]);
    }
}
