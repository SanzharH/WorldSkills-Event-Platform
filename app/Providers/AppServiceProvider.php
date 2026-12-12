<?php

namespace App\Providers;

use App\Models\Event;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Tenant isolation: an organizer can only ever resolve their own
        // events. Anything else is a 404, so foreign events are not even
        // revealed to exist. Every nested resource is loaded through it.
        Route::bind('event', function (string $value) {
            return Event::where('organizer_id', Auth::id())->findOrFail($value);
        });
    }
}
