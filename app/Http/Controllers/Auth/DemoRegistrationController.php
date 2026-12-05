<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreateDemoUser;
use App\Actions\GetSuperAdmin;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class DemoRegistrationController
{
    public function store(
        Request $request,
        GetSuperAdmin $getSuperAdmin,
        CreateDemoUser $createDemoUser,
    ): RedirectResponse {
        abort_unless($getSuperAdmin->handle() instanceof User, 503, __("The demo isn't ready"));

        $user = $createDemoUser->handle();

        Auth::login($user);

        $request->session()->regenerate();

        $vault = $user->vaults()->first();

        $to = $vault instanceof Vault
            ? route('vaults.show', $vault, absolute: false)
            : route('vaults.index', absolute: false);

        return redirect($to);
    }
}
