<?php

namespace App\Libraries;

use App\Models\SettingModel;
use Throwable;

/**
 * Cached website settings (kivotec pattern). Usage: setting('phone') or service('settings')->get('phone').
 * Empty values count as "not set", so callers can hide links for details the business has not supplied.
 */
class Settings
{
    private const CACHE_KEY = 'hwfr_settings';

    private ?array $values = null;

    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }
        $cached = cache(self::CACHE_KEY);
        if (is_array($cached)) {
            return $this->values = $cached;
        }

        $values = [];
        try {
            foreach ((new SettingModel())->findAll() as $row) {
                $values[$row['key']] = $row['value'];
            }
            cache()->save(self::CACHE_KEY, $values, 3600);
        } catch (Throwable $e) {
            log_message('error', 'Settings load failed: ' . $e->getMessage());
        }

        return $this->values = $values;
    }

    public function get(string $key, $default = null)
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function flush(): void
    {
        $this->values = null;
        cache()->delete(self::CACHE_KEY);
    }
}
