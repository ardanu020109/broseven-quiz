<?php

namespace App\Http\Controllers;

use App\Services\WebsiteSettingService;
use Illuminate\Contracts\View\View;

class SpaController extends Controller
{
    public function __invoke(WebsiteSettingService $settings): View
    {
        return view('app', ['site' => $settings->bootstrap()]);
    }
}
