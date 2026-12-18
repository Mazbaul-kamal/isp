<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads and writes application settings. Saved values override the defaults
 * in config/settings.php and are cached until the next write.
 */
class SettingsService
{
    private const CACHE_KEY = 'mkodex.settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        return $default ?? config("settings.{$key}");
    }

    /**
     * All settings: defaults merged with saved values (encrypted keys decrypted).
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $defaults = Arr::except((array) config('settings', []), ['_encrypted']);

        $saved = Cache::rememberForever(self::CACHE_KEY, function (): array {
            try {
                if (! Schema::hasTable('settings')) {
                    return [];
                }
            } catch (Throwable) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        foreach ($this->encryptedKeys() as $key) {
            if (! empty($saved[$key])) {
                try {
                    $saved[$key] = Crypt::decryptString($saved[$key]);
                } catch (Throwable) {
                    $saved[$key] = null;
                }
            }
        }

        return $this->loaded = array_merge($defaults, $saved);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, $this->encryptedKeys(), true) && filled($value)) {
                $value = Crypt::encryptString((string) $value);
            }

            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    /**
     * @return list<string>
     */
    private function encryptedKeys(): array
    {
        return config('settings._encrypted', []);
    }
}
