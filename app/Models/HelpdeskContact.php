<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpdeskContact extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'unit',
        'whatsapp',
        'service_hours',
        'description',
        'show_on_login',
        'is_active',
        'order',
    ];

    protected $casts = [
        'show_on_login' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    protected $appends = [
        'whatsapp_url',
    ];

    /**
     * Normalisasi nomor HP/WA Indonesia ke format 62... untuk tautan wa.me.
     */
    public static function formatWaDigits(?string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Bangun URL chat WhatsApp resmi dari nomor tersimpan.
     */
    public static function toWhatsappUrl(?string $phone, ?string $text = null): ?string
    {
        $digits = static::formatWaDigits($phone);
        if (! $digits) {
            return null;
        }

        $url = 'https://wa.me/' . $digits;
        if (! empty($text)) {
            $url .= '?text=' . rawurlencode($text);
        }

        return $url;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        return static::toWhatsappUrl($this->whatsapp);
    }
}
