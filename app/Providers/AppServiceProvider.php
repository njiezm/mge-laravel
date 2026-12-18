<?php

namespace App\Providers;

use App\Models\Alerte;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\Contrats\SuggestionProvider;
use App\Policies\DossierPolicy;
use App\Support\Reglages;
use App\Temps\SaisieTempsProvider;
use App\Temps\SuiteExpertProvider;
use App\Temps\TempsProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Reglages::class);

        // Planification intelligente : fournisseur de suggestions interchangeable.
        $this->app->bind(SuggestionProvider::class, function ($app) {
            $cle = config('planification.suggestions', 'regles');
            $classe = config("planification.fournisseurs.{$cle}") ?? config('planification.fournisseurs.regles');

            return $app->make($classe);
        });

        // Temps réels : saisie/CSV (actif) ou Suite Expert (désactivé).
        $this->app->bind(TempsProvider::class, function () {
            return config('temps.provider') === 'suite_expert'
                ? new SuiteExpertProvider(config('temps.suite_expert'))
                : new SaisieTempsProvider;
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');
        Paginator::useBootstrapFive();

        Password::defaults(function () {
            $regle = Password::min(12)->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $regle->uncompromised() : $regle;
        });

        Gate::policy(Dossier::class, DossierPolicy::class);
        Gate::define('encadrement', fn (User $u) => $u->actif && $u->estEncadrement());
        Gate::define('admin', fn (User $u) => $u->actif && $u->estAdmin());

        RateLimiter::for('connexion', function (Request $request) {
            $cle = mb_strtolower((string) $request->input('identifiant')).'|'.$request->ip();

            return [Limit::perMinute(5)->by($cle), Limit::perMinute(20)->by($request->ip())];
        });
        RateLimiter::for('mot-de-passe-oublie', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        // Couche IA : chaque appel est facturé sur le compte Anthropic du cabinet.
        RateLimiter::for('ia', fn (Request $request) => Limit::perMinute(6)->by('ia|'.($request->user()?->id ?? $request->ip())));

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $view->with('nbAlertesOuvertes', Alerte::query()->ouvertes()->visiblesPar($user)->count());
        });
    }
}
