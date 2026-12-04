<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\ApiTokenController;
use App\Http\Controllers\Settings\GeoIpSettingsController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SsoProviderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/preferences');

    Route::get('settings/preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
    Route::put('settings/preferences', [PreferencesController::class, 'update'])->name('preferences.update');

    Route::middleware('admin')->group(function () {
        Route::get('settings/geoip', [GeoIpSettingsController::class, 'edit'])->name('geoip.settings.edit');
        Route::put('settings/geoip', [GeoIpSettingsController::class, 'update'])->name('geoip.settings.update');
        Route::post('settings/geoip/download', [GeoIpSettingsController::class, 'download'])
            ->middleware('throttle:12,1')
            ->name('geoip.settings.download');
        Route::post('settings/geoip/asn/download', [GeoIpSettingsController::class, 'downloadAsn'])
            ->middleware('throttle:12,1')
            ->name('geoip.asn.download');

        Route::get('settings/sso', [SsoProviderController::class, 'index'])->name('sso.providers.index')->middleware('password.confirm');
        Route::put('settings/sso/only', [SsoProviderController::class, 'only'])->name('sso.providers.only');
        Route::post('settings/sso', [SsoProviderController::class, 'store'])->name('sso.providers.store');
        Route::post('settings/sso/{slug}/test', [SsoProviderController::class, 'test'])->name('sso.providers.test');
        Route::put('settings/sso/{provider}', [SsoProviderController::class, 'update'])->name('sso.providers.update');
        Route::delete('settings/sso/{provider}', [SsoProviderController::class, 'destroy'])->name('sso.providers.destroy');
    });

    Route::get('settings/account', [AccountController::class, 'edit'])
        ->name('account.edit');
    Route::put('settings/account', [ProfileController::class, 'update'])
        ->name('account.update');
    Route::delete('settings/account/sign-ins/{identity}', [AccountController::class, 'destroyIdentity'])
        ->name('account.identities.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware('password.confirm')
        ->name('security.edit');

    // Codes by email as a second factor: a code proves the mailbox before they are switched on.
    Route::middleware(['password.confirm', 'throttle:12,1'])->group(function (): void {
        Route::post('settings/security/email-codes', [SecurityController::class, 'sendEmailCode'])->name('security.email-codes.send');
        Route::put('settings/security/email-codes', [SecurityController::class, 'enableEmailCodes'])->name('security.email-codes.enable');
        Route::delete('settings/security/email-codes', [SecurityController::class, 'disableEmailCodes'])->name('security.email-codes.disable');
    });

    Route::get('settings/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('settings/api-tokens', [ApiTokenController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('api-tokens.store');
    Route::delete('settings/api-tokens/{token}', [ApiTokenController::class, 'destroy'])
        ->whereNumber('token')
        ->name('api-tokens.destroy');

    Route::get('settings/profile', fn () => redirect('/settings/account'));

    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth'])->group(function () {
    Route::post('settings/security/two-factor/cancel-setup', [SecurityController::class, 'cancelTwoFactorSetup'])
        ->middleware('throttle:12,1')
        ->name('security.two-factor.cancel-setup');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
});
