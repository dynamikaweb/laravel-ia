<?php

namespace DynamikaSolucoesWeb\Ia\Tests;

use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use DynamikaSolucoesWeb\Ia\IaServiceProvider;
use DynamikaSolucoesWeb\Ia\Services\IaService;
use DynamikaSolucoesWeb\Ia\Tests\Fixtures\Instituicao;
use DynamikaSolucoesWeb\Ia\Tests\Fixtures\PoliticaDaInstituicao;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Ai\AiServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->criarTabelas();
    }

    protected function getPackageProviders($app): array
    {
        return [AiServiceProvider::class, IaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'database.default' => 'testing',
            'cache.default' => 'array',
            'ia.ligada' => true,
            'ia.chave' => 'chave-de-teste',
            'ia.modelos' => ['economico' => 'claude-haiku-5-5', 'avancado' => 'claude-sonnet-5-6'],
            'ia.precos' => [
                'claude-haiku-5-5' => ['entrada' => 0.10, 'saida' => 0.50, 'ate_tokens' => 100_000],
                'claude-sonnet-5-6' => ['entrada' => 2, 'saida' => 10, 'cache_lido' => 0.10],
            ],
            'ia.teto_mensal' => 50,
        ]);
        $app->bind(PoliticaDaIa::class, PoliticaDaInstituicao::class);
    }

    protected function ia(): IaService
    {
        return $this->app->make(IaService::class);
    }

    protected function instituicao(float $teto = 5, bool $ia = true): Instituicao
    {
        return Instituicao::create(['teto' => $teto, 'ia' => $ia]);
    }

    private function criarTabelas(): void
    {
        Schema::create('instituicoes', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->float('teto');
            $tabela->boolean('ia');
        });
        Schema::create('ia_usos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('instituicao_id')->nullable()->constrained('instituicoes')->nullOnDelete();
            $tabela->string('recurso', 60);
            $tabela->string('fornecedor', 40);
            $tabela->string('modelo', 100);
            $tabela->boolean('chave_propria')->default(false);
            $tabela->string('situacao', 20);
            $tabela->unsignedInteger('tokens_entrada')->nullable();
            $tabela->unsignedInteger('tokens_saida')->nullable();
            $tabela->unsignedInteger('tokens_cache')->nullable();
            $tabela->unsignedBigInteger('custo_micros');
            $tabela->unsignedInteger('duracao_ms')->nullable();
            $tabela->nullableMorphs('quem');
            $tabela->timestamp('created_at')->nullable()->index();
            $tabela->index(['instituicao_id', 'created_at']);
        });
    }
}
