<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;

class ThemeService
{
    public const MODE_LIGHT = 'light';

    public const MODE_DARK = 'dark';

    public const VALID_MODES = [
        self::MODE_LIGHT,
        self::MODE_DARK,
    ];

    public function normalize(?string $mode): string
    {
        $value = strtolower(trim((string) $mode));

        return in_array($value, self::VALID_MODES, true) ? $value : self::MODE_LIGHT;
    }

    public function hasExplicitPreference(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return Setting::where('key', $this->settingKey($user))->exists();
    }

    public function getUserPreference(?User $user): string
    {
        if (! $user) {
            return self::MODE_LIGHT;
        }

        $stored = Setting::get($this->settingKey($user), self::MODE_LIGHT);

        return $this->normalize(is_string($stored) ? $stored : self::MODE_LIGHT);
    }

    public function setUserPreference(User $user, string $mode): string
    {
        $normalized = $this->normalize($mode);
        Setting::set($this->settingKey($user), $normalized, 'user_theme');

        return $normalized;
    }

    protected function settingKey(User $user): string
    {
        return "user_theme_preference:{$user->id}";
    }
}
