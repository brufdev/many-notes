<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Str;

final readonly class CreateDemoUser
{
    public function handle(): User
    {
        $code = Str::lower(Str::random(8));

        return app(CreateUser::class)->handle([
            'name' => 'Demo ' . Str::upper(Str::substr($code, 0, 4)),
            'email' => $code . '@demo.invalid',
            'password' => Str::password(32),
        ]);
    }
}
