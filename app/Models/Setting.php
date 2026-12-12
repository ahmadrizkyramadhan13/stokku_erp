<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan key-value terpusat (mis. nomor WhatsApp Owner).
 */
class Setting extends Model
{
    public const OWNER_WHATSAPP = 'owner_whatsapp';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $value = static::where('key', $key)->value('value');

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Nomor WA Owner (format 628...) atau string kosong bila belum diatur. */
    public static function ownerWhatsapp(): string
    {
        return (string) static::getValue(self::OWNER_WHATSAPP, '');
    }
}
