<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateSetting;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use App\ViewModels\SettingViewModel;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final readonly class SettingController
{
    public function edit(Setting $setting): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => SettingViewModel::fromModel($setting)->toArray(),
        ]);
    }

    public function update(
        UpdateSettingRequest $request,
        Setting $setting,
        UpdateSetting $updateSetting,
    ): RedirectResponse {
        /** @var array{registration?: bool, auto_update_check?: bool} $data */
        $data = $request->validated();

        $updateSetting->handle($setting, $data);

        Inertia::flash('status', __('Settings updated'));

        return redirect(route('admin.settings.edit', absolute: false));
    }
}
