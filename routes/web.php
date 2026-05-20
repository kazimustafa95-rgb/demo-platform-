<?php

use App\Models\ManagedContent;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$resolveLandingRoute = function (?User $user): \Illuminate\Http\RedirectResponse {
    if (! $user) {
        return redirect()->route('filament.admin.auth.login');
    }

    if ($user->canAccessPanel(Filament::getPanel('admin'))) {
        return redirect()->route('filament.admin.pages.dashboard');
    }

    return redirect()->route('dashboard');
};

Route::get('/', fn () => $resolveLandingRoute(Auth::user()));

Route::get('/privacy-policy', function () {
    $content = ManagedContent::published()->where('slug', 'privacy-policy')->firstOrFail();
    $other = ManagedContent::published()->where('slug', 'terms-of-service')->first();

    return view('privacy-policy', compact('content', 'other'));
})->name('privacy-policy');

Route::get('/terms-of-service', function () {
    $content = ManagedContent::published()->where('slug', 'terms-of-service')->firstOrFail();
    $other = ManagedContent::published()->where('slug', 'privacy-policy')->first();

    return view('terms-of-service', compact('content', 'other'));
})->name('terms-of-service');

Route::middleware('auth')->get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    if ($user->canAccessPanel(Filament::getPanel('admin'))) {
        return redirect()->route('filament.admin.pages.dashboard');
    }

    return view('dashboard', [
        'user' => $user,
    ]);
})->name('dashboard');
