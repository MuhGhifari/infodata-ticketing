<?php

namespace App\Providers;

use App\Models\Holiday;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Support\Sla\BusinessCalendar;
use App\Support\Sla\SlaCalculator;
use App\View\Composers\SidebarComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SlaCalculator::class, function (): SlaCalculator {
            $hours = config('ticketing.business_hours');
            $hasTables = Schema::hasTable('sla_policies');

            $policies = $hasTables
                ? SlaPolicy::query()->get()->mapWithKeys(fn (SlaPolicy $policy): array => [
                    $policy->priority->value => ['amount' => $policy->amount, 'unit' => $policy->unit],
                ])->all()
                : [];

            $holidays = $hasTables
                ? Holiday::query()->pluck('date')->map(fn ($date): string => $date->format('Y-m-d'))->all()
                : [];

            return new SlaCalculator(
                new BusinessCalendar($hours['start'], $hours['end'], $hours['days'], $holidays, config('app.timezone')),
                $policies,
                (float) config('ticketing.at_risk_ratio'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('login')).'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Terlalu banyak percobaan. Coba lagi dalam '.($headers['Retry-After'] ?? 60).' detik.'])));

        View::composer('partials.sidebar', SidebarComposer::class);
    }
}
