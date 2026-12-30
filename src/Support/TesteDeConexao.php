<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Recursos\TestarConexao;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** @internal */
class TesteDeConexao
{
    public function __construct(private Execucao $execucao)
    {
    }

    /** @return array{ok: bool, mensagem: string} */
    public function conferir(ModeloEscolhido $modelo, int $segundos, ?Model $instituicao = null, bool $chavePropria = false, bool $comTeto = true): array
    {
        if ($falta = $modelo->falta()) {
            return $this->problema("falta {$falta}.");
        }

        try {
            $resultado = $this->execucao->executar(new TestarConexao, Sigilo::PUBLICO, $modelo, $segundos, 'testar-conexao', $instituicao, chavePropria: $chavePropria, comTeto: $comTeto);
        } catch (Throwable $e) {
            return $this->problema(FalhaDaChamada::explicacaoDoTeste($e, $modelo->chave));
        }

        if ($resultado->resposta->pronta()) {
            return $resultado->resposta['total'] === 5
                ? ['ok' => true, 'mensagem' => sprintf('respondeu. %d ms, US$ %s.', $resultado->uso->duracao_ms, number_format($resultado->uso->custo_micros / 1_000_000, 6, ',', '.'))]
                : $this->problema('respondeu, mas a conta veio errada. Tente outro modelo.');
        }

        return $this->problema($resultado->resposta->situacao === SituacaoDaResposta::SEM_SALDO
            ? 'sem saldo no teto mensal geral (ia.teto_mensal).'
            : 'a resposta veio ' . str_replace('_', ' ', $resultado->uso?->situacao->value ?? $resultado->resposta->situacao->value) . '.');
    }

    /** @return array{ok: bool, mensagem: string} */
    private function problema(string $mensagem): array
    {
        return ['ok' => false, 'mensagem' => $mensagem];
    }
}
