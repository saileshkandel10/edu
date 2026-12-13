<?php

namespace App\Providers;

use App\Support\Site;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        Paginator::defaultView('vendor.pagination.arramedu');

        // Batch 3: header/footer/WhatsApp/enquiry modal read settings and
        // navigation levels/programs from the database on every public page.
        View::composer(
            ['layouts.app', 'components.header', 'components.footer', 'components.whatsapp-button', 'components.enquiry-modal', 'pages.contact'],
            function ($view) {
                $view->with([
                    'siteSettings' => Site::settings(),
                    'navLevels' => Site::levels(),
                    'navPrograms' => Site::programs(),
                    'navSemesters' => Site::semesters(),
                ]);
            }
        );
    }
}
