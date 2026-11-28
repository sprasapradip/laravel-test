<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Catch N+1 queries and mass-assignment typos during development.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(8));

        Gate::define('sell-tickets', fn (User $u) => $u->hasRole(Role::Admin, Role::Manager, Role::Counter));
        Gate::define('scan-tickets', fn (User $u) => $u->hasRole(Role::Admin, Role::Manager, Role::Gatekeeper));
        Gate::define('view-reports', fn (User $u) => $u->isSupervisor());
        Gate::define('manage-settings', fn (User $u) => $u->isAdmin());

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('username')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);

        // A gate scanner may legitimately scan a group quickly; cap abuse, not throughput.
        RateLimiter::for('scan', fn (Request $r) => Limit::perMinute(120)->by((string) $r->user()?->id ?: $r->ip()));

        RateLimiter::for('verify', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
    }
}
