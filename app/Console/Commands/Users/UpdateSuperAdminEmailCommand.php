<?php

declare(strict_types=1);

namespace App\Console\Commands\Users;

use App\Actions\GetSuperAdmin;
use App\Actions\UpdateUserEmail;
use App\Concerns\UserEmailValidationRules;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

final class UpdateSuperAdminEmailCommand extends Command
{
    use UserEmailValidationRules;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:update-super-admin-email {email : The new email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update the email of the Super Admin';

    /**
     * Execute the console command.
     */
    public function handle(
        GetSuperAdmin $getSuperAdmin,
        UpdateUserEmail $updateUserEmail,
    ): int {
        $superAdmin = $getSuperAdmin->handle();

        if (!$superAdmin instanceof User) {
            $this->error('There is no Super Admin');

            return self::FAILURE;
        }

        $email = $this->argument('email');
        $validator = Validator::make(['email' => $email], ['email' => $this->userEmailRules($superAdmin->id)]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $updateUserEmail->handle($superAdmin, $email);

        $this->info(sprintf('The Super Admin email is now %s', $email));

        return self::SUCCESS;
    }
}
