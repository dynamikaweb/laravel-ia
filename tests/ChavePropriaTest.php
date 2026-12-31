<?php

namespace DynamikaSolucoesWeb\Ia\Tests;

use DynamikaSolucoesWeb\Ia\Contracts\CredenciaisDaInstituicao;
use DynamikaSolucoesWeb\Ia\Credencial;
use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Events\TetoDaIaAtingido;
use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;
use DynamikaSolucoesWeb\Ia\Testing\IaDeTeste;
use DynamikaSolucoesWeb\Ia\Tests\Fixtures\Instituicao;
use DynamikaSolucoesWeb\Ia\Tests\Fixtures\Simplificar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\Http;

class ChavePropriaTest extends TestCase
{
    public function test_usa_a_chave_e_o_modelo_da_instituicao_e_as_outras_ficam_com_a_geral(): void
    {
        $a = $this->instituicao();
        $b = $this->instituicao();
        $this->comChave($a);
        $ia = IaDeTeste::responder(['simplificar' => ['texto' => 'ok']]);

        $this->assertTrue($this->pedir($a)->pronta());
        $this->assertTrue($this->pedir($b)->pronta());

        $this->assertSame([['chave-da-instituicao', 'claude-sonnet-5-6'], ['chave-de-teste', 'claude-haiku-5-5']], array_map(fn (array $e) => [$e['chave'], $e['modelo']], $ia->enviados));
        $this->assertSame([true, false], UsoDeIa::orderBy('id')->get()->pluck('chave_propria')->all());
    }

    public function test_recurso_avancado_usa_o_segundo_modelo_e_sem_ele_o_primeiro(): void
    {
        $a = $this->instituicao();
        $ia = IaDeTeste::responder(['simplificar' => ['texto' => 'ok']]);
        $avancado = new class('Um pedido comum') extends Simplificar
        {
            public function nivel(): NivelDoModelo
            {
                return NivelDoModelo::AVANCADO;
            }
        };

        foreach (['claude-sonnet-5-6', null] as $modeloAvancado) {
            $this->comChave($a, new Credencial('anthropic', 'claude-haiku-5-5', 'chave-da-instituicao', $modeloAvancado));
            $this->assertTrue($this->pedir($a)->pronta());
            $this->assertTrue($this->ia()->pedir($avancado, $a, Sigilo::PESSOAL)->pronta());
        }

        $this->assertSame(['claude-haiku-5-5', 'claude-sonnet-5-6', 'claude-haiku-5-5', 'claude-haiku-5-5'], array_column($ia->enviados, 'modelo'));
    }

    public function test_gasto_com_chave_propria_fica_fora_do_teto_geral(): void
    {
        config(['ia.teto_mensal' => 0]);
        $a = $this->instituicao();
        $this->comChave($a);
        IaDeTeste::responder(['simplificar' => ['texto' => 'ok']]);

        $this->assertTrue($this->ia()->disponivel('simplificar', $a));
        $this->assertTrue($this->pedir($a)->pronta());
        $this->assertGreaterThan(0, $this->ia()->gastoDoMesEmDolares($a));
        $this->assertSame(0.0, $this->ia()->gastoDoMesEmDolares());
        $this->assertSame(SituacaoDaResposta::SEM_SALDO, $this->pedir($this->instituicao())->situacao);
    }

    public function test_teto_da_instituicao_vale_para_a_chave_propria(): void
    {
        Event::fake([TetoDaIaAtingido::class]);
        $a = $this->instituicao(teto: 0);
        $this->comChave($a);
        $ia = IaDeTeste::responder([]);

        $this->assertSame(SituacaoDaResposta::SEM_SALDO, $this->pedir($a)->situacao);
        $ia->nadaEnviado();
        Event::assertDispatchedTimes(TetoDaIaAtingido::class, 1);
        Event::assertDispatched(TetoDaIaAtingido::class, fn (TetoDaIaAtingido $e) => $e->chavePropria && $e->instituicao->is($a));
    }

    public function test_chave_propria_que_falha_nao_passa_para_a_geral(): void
    {
        $a = $this->instituicao();
        $this->comChave($a);
        Http::fake(['*' => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'x']], 401)]);

        $this->assertSame(SituacaoDaResposta::FALHOU, $this->pedir($a)->situacao);
        Http::assertSentCount(1);
        $this->assertSame('chave-da-instituicao', Http::recorded()->last()[0]->header('x-api-key')[0]);
    }

    public function test_testar_confere_a_chave_sem_depender_de_estar_ligada_nem_do_teto(): void
    {
        config(['ia.ligada' => false, 'ia.teto_mensal' => 0]);
        $a = $this->instituicao(teto: 0, ia: false);
        $ia = IaDeTeste::responder(['testar-conexao' => ['total' => 5]]);

        $this->assertTrue($this->ia()->testar(new Credencial('anthropic', 'claude-sonnet-5-6', 'nova'), $a)['ok']);
        $this->assertTrue($this->ia()->testar(new Credencial('anthropic', 'claude-haiku-5-5', 'geral'))['ok']);

        $this->assertSame(['nova', 'geral'], array_column($ia->enviados, 'chave'));
        $this->assertSame([[$a->id, true], [null, false]], UsoDeIa::orderBy('id')->get()->map(fn (UsoDeIa $u) => [$u->instituicao_id, $u->chave_propria])->all());
    }

    public function test_testar_explica_a_recusa(): void
    {
        Http::fake(['*' => Http::response(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'corpo-do-erro']], 401)]);

        $r = $this->ia()->testar(new Credencial('anthropic', 'claude-haiku-5-5', 'errada'));

        $this->assertSame(['ok' => false, 'mensagem' => 'o fornecedor recusou a chave.'], $r);
    }

    #[DataProvider('recusas')]
    public function test_testar_diz_o_motivo_da_recusa(string $fornecedor, string $modelo, string $mensagem, string $esperado): void
    {
        Http::fake(['*' => Http::response(['error' => ['type' => 'invalid_request_error', 'message' => $mensagem]], 400)]);

        $this->assertStringContainsString($esperado, $this->ia()->testar(new Credencial($fornecedor, $modelo, 'chave-de-teste'))['mensagem']);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function recusas(): array
    {
        return [
            'chave sem workspace' => ['anthropic', 'claude-haiku-5-5', 'This API key is not scoped to a workspace, so this request must include the anthropic-workspace-id header.', 'escolhendo um workspace'],
            'conta sem crédito' => ['anthropic', 'claude-haiku-5-5', 'Your credit balance is too low to access the Anthropic API.', 'acabou o crédito'],
            'chave errada no Gemini' => ['gemini', 'claude-haiku-5-5', 'API key not valid. Please pass a valid API key.', 'recusou a chave'],
            'motivo desconhecido' => ['anthropic', 'claude-haiku-5-5', 'max_tokens: too small for sk-ant-api03-abc_DEF', 'erro 400. Resposta dele: max_tokens: too small for ***'],
        ];
    }

    private function pedir(Instituicao $instituicao): RespostaDeIa
    {
        return $this->ia()->pedir(new Simplificar('Um pedido comum'), $instituicao, Sigilo::PESSOAL);
    }

    private function comChave(Instituicao $dona, Credencial $credencial = new Credencial('anthropic', 'claude-sonnet-5-6', 'chave-da-instituicao')): void
    {
        $this->app->bind(CredenciaisDaInstituicao::class, fn () => new class($dona, $credencial) implements CredenciaisDaInstituicao
        {
            public function __construct(private Instituicao $dona, private Credencial $credencial)
            {
            }

            public function propria(Model $instituicao): ?Credencial
            {
                return $instituicao->is($this->dona) ? $this->credencial : null;
            }
        });
    }
}
