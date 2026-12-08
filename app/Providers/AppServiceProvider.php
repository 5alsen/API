<?php

namespace App\Providers;

use App\Modules\Categories\Models\Category;
use App\Modules\Categories\Policies\CategoryPolicy;
use App\Modules\Housing\Models\Housing;
use App\Modules\Housing\Policies\HousingPolicy;
use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Members\Policies\HousingMemberPolicy;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Policies\PurchasePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Gate::policy(Housing::class, HousingPolicy::class);
        Gate::policy(HousingMember::class, HousingMemberPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Purchase::class, PurchasePolicy::class);

        Route::bind('purchase', function (string $value) {
            $user = auth()->user();

            if ($user === null) {
                abort(401);
            }

            $housingId = app(CurrentHousing::class)->membership($user)->housing_id;

            return Purchase::query()->forHousing($housingId)->whereKey($value)->firstOrFail();
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $username = Str::lower((string) $request->input('username'));

            return Limit::perMinute(10)->by($username.'|'.$request->ip());
        });
    }
}
