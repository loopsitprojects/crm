<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    const SSCL_RATE = 2.5641;

    protected $fillable = ['key', 'value', 'group'];

    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        if ($setting) {
            return is_numeric($setting->value) ? (float)$setting->value : $setting->value;
        }
        if ($key === 'sscl_rate') {
            return self::SSCL_RATE;
        }
        return $default;
    }

    public static function set($key, $value, $group = 'general')
    {
        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }

    /**
     * The single active seasonal theme: 'none', 'halloween', or 'christmas'.
     * Falls back to the legacy halloween_theme_enabled boolean for installs
     * that haven't saved the new selector yet, so an already-enabled
     * Halloween theme doesn't silently turn off on upgrade.
     */
    public static function activeTheme(): string
    {
        $value = self::get('active_seasonal_theme', null);

        if ($value === null) {
            $legacyEnabled = filter_var(self::get('halloween_theme_enabled', true), FILTER_VALIDATE_BOOLEAN);
            return $legacyEnabled ? 'halloween' : 'none';
        }

        return in_array($value, ['halloween', 'christmas'], true) ? $value : 'none';
    }

    /**
     * Check if Halloween seasonal theme is enabled.
     */
    public static function isHalloweenTheme(): bool
    {
        return self::activeTheme() === 'halloween';
    }

    /**
     * Check if Christmas seasonal theme is enabled.
     */
    public static function isChristmasTheme(): bool
    {
        return self::activeTheme() === 'christmas';
    }

    /**
     * Check if Halloween Ghost Peeking effect is enabled.
     * Requires Halloween seasonal theme to be enabled.
     * Defaults to true (ON).
     */
    public static function isHalloweenGhostPeeking(): bool
    {
        if (!self::isHalloweenTheme()) {
            return false;
        }

        $val = self::get('halloween_ghost_peeking_enabled', true);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Check if Christmas Falling Snow effect is enabled.
     * Requires Christmas seasonal theme to be enabled.
     * Defaults to true (ON).
     */
    public static function isChristmasSnowEnabled(): bool
    {
        if (!self::isChristmasTheme()) {
            return false;
        }

        $val = self::get('christmas_snow_enabled', true);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }
}
