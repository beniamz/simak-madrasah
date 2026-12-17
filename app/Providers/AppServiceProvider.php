<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Listeners\HandleAuthEvents;
use App\Models\AuditLog;
use App\Models\SchoolSetting;
use App\Models\SystemSetting;
use App\Models\User;
use App\Observers\SchoolSettingObserver;
use App\Observers\UserObserver;
use App\Policies\AuditLogPolicy;
use App\Policies\RolePolicy;
use App\Policies\SchoolSettingPolicy;
use App\Policies\SystemSettingPolicy;
use App\Policies\UserPolicy;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        // Super Admin memiliki akses penuh melalui Gate::before,
        // kecuali aturan eksplisit seperti larangan menghapus diri sendiri atau audit log.
        Gate::before(function (User $user, string $ability): ?bool {
            if (in_array($ability, ['forceDelete', 'create', 'update', 'delete'], true)) {
                return null;
            }

            return $user->hasRole(UserRole::SuperAdmin->value) ? true : null;
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(SchoolSetting::class, SchoolSettingPolicy::class);
        Gate::policy(SystemSetting::class, SystemSettingPolicy::class);

        User::observe(UserObserver::class);
        SchoolSetting::observe(SchoolSettingObserver::class);

        Event::subscribe(HandleAuthEvents::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
