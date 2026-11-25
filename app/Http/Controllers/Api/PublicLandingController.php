<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WebsiteSettingService;
use Illuminate\Http\JsonResponse;

class PublicLandingController extends Controller
{
    public function __construct(private readonly WebsiteSettingService $settings)
    {
    }

    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => $this->settings->landing()]);
    }
}
