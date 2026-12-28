<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\Ledger;
use App\Services\Stock;
use App\Support\BranchScope;
use App\Support\CompanyContext;
use App\Support\Navigation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Navigation::class);
        $this->app->scoped(Ledger::class);
        $this->app->scoped(Stock::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers()->symbols()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // "module.action" abilities come from the role; super admins pass everything.
        Gate::before(function (User $user, string $ability) {
            if ($user->is_admin) {
                return true;
            }
            if (str_contains($ability, '.')) {
                [$module, $action] = explode('.', $ability, 2);

                return $user->canDo($module, $action) ?: null;
            }

            return null;
        });

        // Every panel view knows who is looking, for permission checks in the markup.
        View::composer(['admin.*', 'components.admin.*'], fn ($view) => $view->with('me', auth()->user()?->loadMissing('role')));

        View::composer('admin.layout', function ($view) {
            $user = auth()->user()->loadMissing(['role', 'branch']);
            $nav = app(Navigation::class);

            $view->with([
                'me' => $user,
                'navTree' => $nav->tree($user),
                'trail' => $nav->trail($user),
                'currentCompany' => CompanyContext::current(),
                'adminCompanies' => count($user->companyIds()) > 1 ? Company::whereIn('id', $user->companyIds())->orderBy('name')->get(['id', 'name', 'code']) : collect(),
                'adminBranches' => BranchScope::locked() ? collect() : Branch::active()->get(['id', 'name']),
            ]);
        });
    }
}
