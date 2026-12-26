<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\LanguageModelClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\ContentRequest;
use App\Models\ContentVersion;
use App\Models\TargetAudience;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Proveedor de IA real. Las pruebas lo sustituyen con Http::fake().
        $this->app->bind(LanguageModelClient::class, fn () => GeminiClient::fromConfig());
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination');

        // Permisos por rol (autorización). Las rutas usan además el middleware "role".
        Gate::define('manage-profile', fn (User $u) => $u->hasRole(User::MANAGER));
        Gate::define('generate-content', fn (User $u) => $u->hasRole(User::MANAGER, User::CREATOR));
        Gate::define('review-content', fn (User $u) => $u->hasRole(User::MANAGER));
        Gate::define('evaluate-content', fn (User $u) => $u->hasRole(User::EVALUATOR));
        Gate::define('view-research', fn (User $u) => $u->hasRole(User::MANAGER, User::EVALUATOR, User::ADMIN));
        Gate::define('administer', fn (User $u) => $u->hasRole(User::ADMIN));

        // Enlace de rutas limitado a la empresa del usuario: un id de otra empresa responde 404
        // antes de llegar a la validación o al controlador (evita acceso cruzado / IDOR).
        $scoped = function (string $model) {
            return function (string $value) use ($model) {
                $company = auth()->user()?->currentCompany();
                $query = $model::query()->whereKey((int) $value);
                if ($company) {
                    $query->where('company_id', $company->id);
                } elseif (! auth()->user()?->isAdmin()) {
                    abort(404);
                }

                return $query->firstOrFail();
            };
        };
        Route::bind('item', $scoped(CatalogItem::class));
        Route::bind('audience', $scoped(TargetAudience::class));
        Route::bind('campaign', $scoped(Campaign::class));
        Route::bind('contentRequest', $scoped(ContentRequest::class));
        Route::bind('version', function (string $value) {
            $company = auth()->user()?->currentCompany();

            return ContentVersion::query()->whereKey((int) $value)
                ->when($company, fn ($q) => $q->whereHas('contentRequest', fn ($r) => $r->where('company_id', $company->id)))
                ->firstOrFail();
        });

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));

        // Límite de generaciones por usuario para controlar el costo de la API.
        RateLimiter::for('ai-generation', function (Request $r) {
            $key = $r->user()?->id ?: $r->ip();
            $limits = [Limit::perMinute((int) config('services.gemini.requests_per_minute'))->by("minuto:{$key}")];
            if ($r->user()?->email === User::PUBLIC_ACCOUNT_EMAIL) {
                $limits[] = Limit::perDay((int) config('app.public_account_daily_generations'))->by("dia:{$key}");
            }

            return $limits;
        });
    }
}
