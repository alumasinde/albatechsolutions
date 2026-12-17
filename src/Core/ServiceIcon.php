<?php
declare(strict_types=1);

namespace App\Core;

/** Picks a line-icon key for a service, so pages never depend on what is stored in services.icon. */
final class ServiceIcon
{
    public const KEYS = ['monitor', 'zap', 'cart', 'refresh', 'calendar', 'building', 'receipt', 'code', 'file-text', 'id-card', 'file-check', 'briefcase', 'folder-check', 'landmark', 'user-file', 'rocket', 'globe', 'map-pin', 'search', 'shield', 'sparkles', 'mail', 'database', 'activity', 'wrench', 'message', 'headset', 'wifi', 'utensils', 'store'];

    /** First keyword found in the slug/name wins. */
    private const KEYWORDS = [
        'maintenance' => 'wrench', 'email' => 'mail', 'backup' => 'database', 'health-check' => 'activity',
        'whatsapp' => 'message', 'helpdesk' => 'headset', 'network' => 'wifi',
        'landing' => 'zap', 'ecommerce' => 'cart', 'shop' => 'cart', 'redesign' => 'refresh', 'website' => 'monitor',
        'booking' => 'calendar', 'reservation' => 'calendar', 'rental' => 'building', 'property' => 'building',
        'pos' => 'receipt', 'stock' => 'receipt', 'inventory' => 'receipt', 'custom' => 'code', 'software' => 'code',
        'returns-filing' => 'file-text', 'nil' => 'file-text', 'pin' => 'id-card', 'etims' => 'file-check', 'invoice' => 'file-check',
        'annual' => 'folder-check', 'brs' => 'folder-check', 'business-name' => 'briefcase', 'registration' => 'briefcase',
        'ecitizen' => 'landmark', 'good-conduct' => 'landmark', 'sha' => 'landmark', 'ntsa' => 'landmark', 'cv' => 'user-file',
        'start-a-business' => 'rocket', 'launch' => 'rocket', 'domain' => 'globe', 'hosting' => 'globe',
        'google-business' => 'map-pin', 'seo' => 'search', 'care' => 'shield', 'kra' => 'file-text',
    ];

    private const CATEGORY_DEFAULT = ['it' => 'headset', 'website' => 'monitor', 'system' => 'code', 'compliance' => 'file-text', 'bundle' => 'rocket', 'addon' => 'shield'];

    public static function for(array $s): string
    {
        $icon = (string) ($s['icon'] ?? '');
        if (in_array($icon, self::KEYS, true) && $icon !== 'sparkles') {
            return $icon;
        }
        $hay = '-' . strtolower(($s['slug'] ?? '') . '-' . Str::slug((string) ($s['name'] ?? ''))) . '-';
        foreach (self::KEYWORDS as $word => $key) {
            if (str_contains($hay, '-' . $word . '-') || str_contains($hay, '-' . $word)) {
                return $key;
            }
        }
        return self::CATEGORY_DEFAULT[$s['category'] ?? ''] ?? 'sparkles';
    }
}
