<?php

use App\Livewire\MyProfile;
use Illuminate\Support\Facades\Route;

/*
| My profile (employees and clients), built from the mock (PAGES.profile): details, Change password,
| plus Two-factor authentication, Remembered devices and Recent sign-ins on the same page.
| Changing 2FA asks for the password again inside the page (no separate password.confirm page).
| Appearance (dark mode) and passkeys are not used: the mock is light only and sign-in is username + password.
*/
Route::middleware(['auth', 'usable'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', MyProfile::class)->name('profile.edit');

    // old address of the Security tab: now the 2FA part of My profile ("Must use 2FA" sends people here)
    Route::redirect('settings/security', '/settings/profile#security')->name('security.edit');
});
