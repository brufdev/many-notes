<?php

declare(strict_types=1);

namespace App\Actions;

use App\Events\SettingUpdatedEvent;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

final readonly class UpdateSetting
{
    /** @param array{registration?: bool, auto_update_check?: bool} $attributes */
    public function handle(Setting $setting, array $attributes): void
    {
        $setting->update($attributes);

        if (!$setting->auto_update_check) {
            Cache::forget('app:latest_version');
        }

        // Broadcast events
        broadcast(new SettingUpdatedEvent())->toOthers();
    }
}
