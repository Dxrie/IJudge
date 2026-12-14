<?php

namespace App\Providers;

use App\Models\Problem;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ViewFacade::composer('layouts.app', function (View $view): void {
            if (! auth()->check()) {
                $view->with('quickProblems', collect());

                return;
            }

            $quickProblems = Problem::query()
                ->when(! auth()->user()?->is_admin, fn ($query) => $query->where('is_visible', true))
                ->orderBy('id')
                ->get(['id', 'title', 'slug', 'difficulty', 'is_visible'])
                ->values();

            $view->with('quickProblems', $quickProblems);
        });
    }
}
