<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Owner-editable settings stored in the database, with defaults from config/shop.php. */
class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = DB::table('settings')->where('key', $key)->first();

        if ($row !== null) {
            return json_decode($row->value, true);
        }

        return config("shop.defaults.$key", $default);
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $out = config('shop.defaults');
        foreach (DB::table('settings')->get() as $row) {
            $out[$row->key] = json_decode($row->value, true);
        }

        return $out;
    }

    public static function set(string $key, mixed $value): void
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        $updated = DB::table('settings')->where('key', $key)->update(['value' => $encoded, 'updated_at' => now()]);
        if ($updated === 0) {
            DB::table('settings')->insert(['key' => $key, 'value' => $encoded, 'updated_at' => now()]);
        }
    }
}
