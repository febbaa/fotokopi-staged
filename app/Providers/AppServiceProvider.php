<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    /**
     * Matriks hak akses PRD bagian 5. Satu tempat; view/komponen hanya memakai @can / authorize.
     */
    public function boot(): void
    {
        $abilities = [
            'view-reports' => [Role::Owner, Role::Admin],
            'manage-orders' => [Role::Admin, Role::Staff],
            'cancel-order' => [Role::Admin],
            'revert-order-status' => [Role::Admin],
            'manage-master' => [Role::Admin],
            'manage-stock' => [Role::Admin],
            'view-stock' => [Role::Owner, Role::Admin, Role::Staff],
            'manage-users' => [Role::Admin],
        ];

        foreach ($abilities as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->aktif && $user->hasRole(...$roles));
        }
    }
}
