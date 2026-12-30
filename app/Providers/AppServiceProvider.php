<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('see-board', fn (User $user) => $user->seesBoard());
        Gate::define('see-names', fn (User $user) => $user->seesNames());
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
