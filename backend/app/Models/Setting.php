<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $record = static::query()->where('key', $key)->first();

        return $record ? $record->value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }

    public static function branding(): array
    {
        $googleEnabled = filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));

        return [
            'site_name' => static::getValue('site_name', 'Ibbien Media') ?: 'Ibbien Media',
            'site_tagline' => static::getValue('site_tagline', 'Inventaris Alat') ?: 'Inventaris Alat',
            'logo_url' => static::getValue('logo_url'),
            'favicon_url' => static::getValue('favicon_url'),
            'google_login_enabled' => $googleEnabled,
        ];
    }
}
