<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function publicSettings(): JsonResponse
    {
        return response()->json([
            'data' => Setting::branding(),
        ]);
    }
}
