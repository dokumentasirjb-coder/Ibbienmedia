<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Setting::branding(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_name' => ['nullable', 'string', 'max:100'],
            'site_tagline' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ], [
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'favicon.mimes' => 'Format favicon harus ICO, PNG, atau SVG.',
            'favicon.max' => 'Ukuran favicon maksimal 1 MB.',
        ]);

        if (array_key_exists('site_name', $validated) && filled($validated['site_name'])) {
            Setting::setValue('site_name', trim($validated['site_name']));
        }

        if (array_key_exists('site_tagline', $validated) && $validated['site_tagline'] !== null) {
            Setting::setValue('site_tagline', trim($validated['site_tagline']));
        }

        if ($request->boolean('remove_logo')) {
            Setting::setValue('logo_url', null);
        } elseif ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'public');
            Setting::setValue('logo_url', '/storage/'.ltrim($path, '/'));
        }

        if ($request->boolean('remove_favicon')) {
            Setting::setValue('favicon_url', null);
        } elseif ($request->hasFile('favicon')) {
            $path = $request->file('favicon')->store('branding', 'public');
            Setting::setValue('favicon_url', '/storage/'.ltrim($path, '/'));
        }

        return response()->json([
            'message' => 'Pengaturan tampilan berhasil disimpan.',
            'data' => Setting::branding(),
        ]);
    }
}
