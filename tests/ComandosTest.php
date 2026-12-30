<?php

namespace DynamikaSolucoesWeb\Ia\Tests;

use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;
use DynamikaSolucoesWeb\Ia\Testing\IaDeTeste;
use DynamikaSolucoesWeb\Ia\Tests\Fixtures\AvaliarSugestao;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class ComandosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMockingConsoleOutput();
        config(['ia.avaliacoes' => ['sugestao' => AvaliarSugestao::class]]);
    }

    public function test_testar_confere_os_dois_modelos_e_avisa_se_esta_desligada(): void
    {
        config(['ia.ligada' => false]);
        $ia = IaDeTeste::responder(['testar-conexao' => ['total' => 5]]);

        [$codigo, $saida] = $this->rodar('ia:testar');

        $this->assertSame(0, $codigo);
        $this->assertSame(['claude-haiku-5-5', 'claude-sonnet-5-6'], array_column($ia->enviados, 'modelo'));
        $this->assertStringContainsString('está desligada', $saida);
        $this->assertSame(2, UsoDeIa::where('recurso', 'testar-conexao')->count());
    }

    /** @return array<string, array{int, string}> */
    public static function problemas(): array
    {
        return ['chave' => [401, 'recusou a chave'], 'modelo' => [404, 'não conhece esse modelo'], 'crédito' => [402, 'acabou o crédito'], 'fora do ar' => [529, 'fora do ar'], 'outro' => [400, 'erro 400']];
    }

    #[DataProvider('problemas')]
    public function test_testar_explica_o_problema_sem_mostrar_a_resposta_nem_a_chave(int $status, string $esperado): void
    {
        Http::fake(['*' => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'corpo-do-erro']], $status)]);

        [$codigo, $saida] = $this->rodar('ia:testar');

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString($esperado, $saida);
        $this->assertStringNotContainsString('corpo-do-erro', $saida);
        $this->assertStringNotContainsString('chave-de-teste', $saida);
    }

    public function test_testar_diz_o_que_falta_na_configuracao(): void
    {
        config(['ia.modelos.economico' => null, 'ia.precos' => []]);
        [$codigo, $saida] = $this->rodar('ia:testar');

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('falta o nome do modelo', $saida);
        $this->assertStringContainsString('falta o preço do modelo claude-sonnet-5-6', $saida);
    }

    public function test_avaliar_compara_modelos_e_conta_o_gasto_no_teto_geral(): void
    {
        IaDeTeste::responder(['sugerir-servico' => fn (string $m, string $modelo) => ['servicos' => [$modelo === 'claude-sonnet-5-6' && str_contains($m, 'carnê') ? 'iptu' : 'poda']]]);

        [$codigo, $saida] = $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--modelo' => ['claude-haiku-5-5', 'claude-sonnet-5-6'], '--sim' => true, '--detalhes' => true]);

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('1 de 2 (50%)', $saida);
        $this->assertStringContainsString('2 de 2 (100%)', $saida);
        $this->assertStringContainsString('anthropic:claude-haiku-5-5 | Perdi o carnê: errou: {"servicos":["poda"]}', $saida);
        $this->assertStringContainsString('US$ 0,4000', $saida);
        $this->assertSame(4, UsoDeIa::where('recurso', 'avaliacao:sugestao')->whereNull('instituicao_id')->count());
        $this->assertGreaterThan(0, $this->ia()->gastoDoMesEmDolares());
    }

    public function test_avaliar_passa_quando_atinge_a_meta_mesmo_com_a_ia_desligada(): void
    {
        config(['ia.ligada' => false]);
        IaDeTeste::responder(['sugerir-servico' => ['servicos' => ['poda', 'iptu']]]);

        $this->assertSame(0, $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--sim' => true])[0]);
    }

    public function test_avaliar_nao_gasta_sem_confirmacao(): void
    {
        $ia = IaDeTeste::responder([]);

        [$codigo, $saida] = $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--no-interaction' => true]);

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('2 casos em 1 modelo(s): até US$', $saida);
        $ia->nadaEnviado();
    }

    public function test_avaliar_outro_fornecedor_usa_a_chave_dele_e_nunca_a_principal(): void
    {
        $ia = IaDeTeste::responder(['sugerir-servico' => ['servicos' => ['poda', 'iptu']]]);
        config(['ia.precos' => [...config('ia.precos'), 'modelo-x' => ['entrada' => 1, 'saida' => 1]]]);
        $opcoes = ['avaliacao' => 'sugestao', '--modelo' => ['openai:modelo-x'], '--sim' => true];

        $this->assertStringContainsString('Falta a chave do fornecedor openai', $this->rodar('ia:avaliar', $opcoes)[1]);
        $ia->nadaEnviado();

        config(['ia.chaves_para_avaliar.openai' => 'chave-da-openai']);
        $this->assertSame(0, $this->rodar('ia:avaliar', $opcoes)[0]);
        $this->assertSame(['chave-da-openai'], array_values(array_unique(array_column($ia->enviados, 'chave'))));
    }

    public function test_avaliar_para_no_primeiro_erro_que_nao_adianta_repetir(): void
    {
        Http::fake(['*' => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'x']], 401)]);

        [$codigo, $saida] = $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--modelo' => ['claude-haiku-5-5', 'claude-sonnet-5-6'], '--sim' => true]);

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('interrompida', $saida);
        Http::assertSentCount(1);
    }

    public function test_avaliar_para_quando_acaba_o_saldo(): void
    {
        config(['ia.teto_mensal' => 0]);
        $ia = IaDeTeste::responder([]);

        $this->assertStringContainsString('sem saldo', $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--sim' => true])[1]);
        $ia->nadaEnviado();
    }

    public function test_avaliar_continua_depois_de_uma_falha_passageira(): void
    {
        $vez = 0;
        IaDeTeste::responder(['sugerir-servico' => function () use (&$vez) {
            return ++$vez === 1 ? new \RuntimeException('x') : ['servicos' => ['iptu']];
        }]);

        $this->assertStringContainsString('1 de 2 (50%)', $this->rodar('ia:avaliar', ['avaliacao' => 'sugestao', '--sim' => true])[1]);
    }

    public function test_avaliacao_desconhecida_mostra_as_que_existem(): void
    {
        $this->assertStringContainsString('sugestao', $this->rodar('ia:avaliar')[1]);
    }

    /** @return array{int, string} */
    private function rodar(string $comando, array $opcoes = []): array
    {
        $codigo = Artisan::call($comando, $opcoes);

        return [$codigo, preg_replace('/\s+/u', ' ', Artisan::output())];
    }
}
