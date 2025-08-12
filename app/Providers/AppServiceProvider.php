<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Update last login saat user login
    Event::listen(Login::class, function (Login $event) {
    if ($event->user) {
        DB::table('users')
            ->where('id', $event->user->id)
            ->update(['last_login' => now()]);
            }
        });
    }
}