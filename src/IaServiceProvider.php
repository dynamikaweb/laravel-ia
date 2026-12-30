<?php

namespace DynamikaSolucoesWeb\Ia;

use DynamikaSolucoesWeb\Ia\Console\Commands\AvaliarIa;
use DynamikaSolucoesWeb\Ia\Console\Commands\TestarIa;
use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use DynamikaSolucoesWeb\Ia\Support\PoliticaPadrao;
use Illuminate\Support\ServiceProvider;

class IaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ia.php', 'ia');
        $this->app->bindIf(PoliticaDaIa::class, PoliticaPadrao::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([TestarIa::class, AvaliarIa::class]);
            $this->publishes([__DIR__ . '/../config/ia.php' => config_path('ia.php')], 'ia-config');
        }
    }
}
