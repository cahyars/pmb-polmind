<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Tautan grup WhatsApp camaba pada dashboard camaba. Diatur Admin PMB di Master Data > Grup WhatsApp;
 * selama belum pernah diatur, dipakai tautan bawaan di config/pmb.php.
 */
class CamabaWhatsAppGroup
{
    /** Tautan undangan grup, contoh https://chat.whatsapp.com/AbCdEf123456 (boleh diikuti ?mode=...). */
    public const URL_PATTERN = '~^https://chat\.whatsapp\.com/(invite/)?[A-Za-z0-9_-]{10,}/?(\?\S*)?$~D';

    private const URL_KEY = 'camaba.whatsapp_group_url';

    private const ACTIVE_KEY = 'camaba.whatsapp_group_active';

    public static function url(): ?string
    {
        return Setting::get(self::URL_KEY, config('pmb.camaba_whatsapp_group')) ?: null;
    }

    public static function isActive(): bool
    {
        return (bool) Setting::get(self::ACTIVE_KEY, true);
    }

    /**
     * Tautan yang ditampilkan kepada camaba; null bila disembunyikan admin atau belum diisi.
     */
    public static function visibleUrl(): ?string
    {
        return self::isActive() ? self::url() : null;
    }

    public static function save(string $url, bool $active): void
    {
        Setting::put([
            self::URL_KEY => $url,
            self::ACTIVE_KEY => $active ? '1' : '0',
        ]);
    }
}
