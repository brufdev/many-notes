<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\OAuthLinkTokenController;
use App\Http\Controllers\Admin\PasswordResetTokenController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\DemoRegistrationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\Auth\OAuthLinkConfirmationController;
use App\Http\Controllers\Auth\OAuthLinkController;
use App\Http\Controllers\Auth\OAuthRegistrationController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LinkedAccountController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VaultCollaborationAcceptController;
use App\Http\Controllers\VaultCollaborationController;
use App\Http\Controllers\VaultCollaborationDeclineController;
use App\Http\Controllers\VaultController;
use App\Http\Controllers\VaultEditorApplyTemplateController;
use App\Http\Controllers\VaultEditorSearchController;
use App\Http\Controllers\VaultExportController;
use App\Http\Controllers\VaultImportController;
use App\Http\Controllers\VaultNodeChildrenController;
use App\Http\Controllers\VaultNodeController;
use App\Http\Controllers\VaultNodeDownloadController;
use App\Http\Controllers\VaultNodeImportController;
use App\Http\Controllers\VaultNodeMoveController;
use App\Http\Controllers\VaultSearchController;
use App\Http\Middleware\EnsureDemoIsDisabled;
use App\Http\Middleware\EnsureDemoIsEnabled;
use App\Http\Middleware\EnsureEmailIsConfigured;
use App\Http\Middleware\EnsureLocalAuthIsEnabled;
use App\Http\Middleware\EnsureRegistrationIsEnabled;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('', [DashboardController::class, 'index'])->name('dashboard.index');

    Route::prefix('vaults')->name('vaults.')->group(function (): void {
        Route::get('', [VaultController::class, 'index'])->name('index');
        Route::post('', [VaultController::class, 'store'])->name('store');

        Route::prefix('{vault}')->group(function (): void {
            Route::get('', [VaultController::class, 'show'])->name('show');
            Route::patch('', [VaultController::class, 'update'])->name('update');
            Route::delete('', [VaultController::class, 'destroy'])->name('destroy');
            Route::get('export', VaultExportController::class)->name('export');
        });

        Route::post('import', VaultImportController::class)->name('import');
    });

    Route::prefix('vaults/{vault}')->name('vaults.nodes.')->group(function (): void {
        Route::post('nodes', [VaultNodeController::class, 'store'])->name('store');

        Route::prefix('nodes/{node}')->scopeBindings()->group(function (): void {
            Route::patch('', [VaultNodeController::class, 'update'])->name('update');
            Route::delete('', [VaultNodeController::class, 'destroy'])->name('destroy');
            Route::get('children', VaultNodeChildrenController::class)->name('children');
            Route::get('download', VaultNodeDownloadController::class)->name('download');
            Route::patch('move', VaultNodeMoveController::class)->name('move');
        });

        Route::post('import', VaultNodeImportController::class)->name('import');
    });

    Route::prefix('vaults/{vault}/collaborations')->name('vaults.collaborations.')->group(function (): void {
        Route::post('', [VaultCollaborationController::class, 'store'])
            ->middleware('throttle:invites')
            ->name('store');
        Route::delete('{user}', [VaultCollaborationController::class, 'destroy'])->name('destroy');
        Route::post('accept', VaultCollaborationAcceptController::class)->name('accept');
        Route::post('decline', VaultCollaborationDeclineController::class)->name('decline');
    });

    Route::get('vaults/{vault}/search', VaultSearchController::class)->name('vaults.search');

    Route::prefix('vaults/{vault}/editor')->name('vaults.editor.')->group(function (): void {
        Route::get('search', VaultEditorSearchController::class)->name('search');
        Route::post('templates/{template}/apply', VaultEditorApplyTemplateController::class)->name('templates.apply');
    });

    Route::get('files/{vault}', [FileController::class, 'show'])->name('files.show');

    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])
        ->name('notifications.destroy');

    Route::middleware([EnsureDemoIsDisabled::class])->group(function (): void {
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('password', [PasswordController::class, 'update'])->name('password.update');
    });

    Route::prefix('linked-accounts')->name('linked.accounts.')->group(function (): void {
        Route::get('', [LinkedAccountController::class, 'index'])->name('index');
        Route::post('', [LinkedAccountController::class, 'store'])->name('store');
        Route::delete('{socialAccount}', [LinkedAccountController::class, 'destroy'])->name('destroy');
    });

    Route::middleware([EnsureUserIsAdmin::class])->prefix('admin')->name('admin.')->group(function (): void {
        Route::redirect('', '/admin/settings')->name('index');

        Route::prefix('settings')->name('settings.')->group(function (): void {
            Route::get('', [SettingController::class, 'edit'])->name('edit');
            Route::patch('', [SettingController::class, 'update'])->name('update');
        });

        Route::prefix('users')->name('users.')->group(function (): void {
            Route::get('', [UserController::class, 'index'])->name('index');
            Route::patch('{user}', [UserController::class, 'update'])->name('update');
            Route::post('{user}/password-reset-tokens', [PasswordResetTokenController::class, 'store'])
                ->middleware(EnsureLocalAuthIsEnabled::class)
                ->name('password.reset.tokens.store');

            Route::prefix('{user}/link-tokens')->name('link.tokens.')->scopeBindings()->group(function (): void {
                Route::post('', [OAuthLinkTokenController::class, 'store'])->name('store');
                Route::delete('{oauthLinkToken}', [OAuthLinkTokenController::class, 'destroy'])->name('destroy');
            });
        });
    });

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware('throttle')->prefix('oauth/link/{token}')->name('oauth.link.')->group(function (): void {
    Route::get('', [OAuthLinkController::class, 'create'])->name('create');
    Route::post('', [OAuthLinkController::class, 'store'])->name('store');

    Route::prefix('confirm')->name('confirm.')->group(function (): void {
        Route::get('', [OAuthLinkConfirmationController::class, 'create'])->name('create');
        Route::post('', [OAuthLinkConfirmationController::class, 'store'])->name('store');
        Route::delete('', [OAuthLinkConfirmationController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware(['guest', 'throttle'])->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');

    Route::middleware([EnsureLocalAuthIsEnabled::class])->group(function (): void {
        Route::post('login', [LoginController::class, 'store'])->name('login.store');

        Route::middleware([EnsureRegistrationIsEnabled::class])->group(function (): void {
            Route::get('register', [RegisterController::class, 'create'])->name('register');
            Route::post('register', [RegisterController::class, 'store'])->name('register.store');
        });

        Route::middleware([EnsureEmailIsConfigured::class])->group(function (): void {
            Route::get('forgot-password', [ForgotPasswordController::class, 'create'])
                ->name('forgot.password');
            Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
                ->name('forgot.password.store');
        });

        Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])
            ->name('password.reset');
        Route::post('reset-password/{token}', [ResetPasswordController::class, 'store'])
            ->name('password.reset.store');
    });

    Route::prefix('oauth/registration')->name('oauth.registration.')->group(function (): void {
        Route::get('', [OAuthRegistrationController::class, 'create'])->name('create');
        Route::post('', [OAuthRegistrationController::class, 'store'])->name('store');
        Route::delete('', [OAuthRegistrationController::class, 'destroy'])->name('destroy');
    });

    Route::get('oauth/{provider}', [OAuthController::class, 'create'])->name('oauth');
});

Route::middleware('throttle')->group(function (): void {
    Route::get('oauth/{provider}/callback', [OAuthController::class, 'store'])->name('oauth.store');
});

Route::middleware(['guest', EnsureDemoIsEnabled::class, 'throttle:demo'])->group(function (): void {
    Route::post('demo/registration', [DemoRegistrationController::class, 'store'])->name('demo.registration.store');
});
