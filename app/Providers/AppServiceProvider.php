<?php

namespace App\Providers;

use App\Caching\StaticWarmExtras;
use Illuminate\Support\ServiceProvider;
use Statamic\Console\Commands\StaticWarm;
use Statamic\Facades\CP\Nav;
use Statamic\Fieldtypes;
use Vigilance\Vigilance;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        StaticWarm::hook('additional', function ($urls, $next) {
            return $next($urls->merge((new StaticWarmExtras)->handle()));
        });

        // add vigilance to the tools navigation (only when it's installed)
        Nav::extend(function ($nav) {
            if (! class_exists(Vigilance::class)) {
                return;
            }

            $nav->create('Vigilance')
                ->section('Tools')
                ->url('/'.config('vigilance.path', 'vigilance'))
                ->icon('chart-monitoring-indicator')
                ->attributes(['target' => '_blank']);
        });

        Fieldtypes\Bard::setDefaultButtons([
            'h2',
            'h3',
            'bold',
            'italic',
            'unorderedlist',
            'orderedlist',
            'removeformat',
            'anchor',
        ]);
    }
}
