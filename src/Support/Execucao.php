<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDoUso;
use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RecursoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

/** @internal */
class Execucao
{
    public function __construct(private Saldo $saldo, private ClienteDeIa $cliente)
    {
    }

    public function custoMaximo(RecursoDeIa $recurso, Sigilo $sigilo, ModeloEscolhido $modelo): int
    {
        return $modelo->preco->maximo($this->agente($recurso, $this->dadosPessoais($recurso, $sigilo))->bytes(), $recurso->limiteDaResposta());
    }

    public function executar(RecursoDeIa $recurso, Sigilo $sigilo, ModeloEscolhido $modelo, int $segundos, string $etiqueta, ?Model $instituicao = null, ?Model $quem = null, bool $chavePropria = false, bool $comTeto = true): Resultado
    {
        if ($sigilo === Sigilo::SIGILOSO) {
            return $this->semChamada(SituacaoDaResposta::SIGILOSA);
        }

        $preco = $modelo->preco;
        $dadosPessoais = $this->dadosPessoais($recurso, $sigilo);
        $agente = $this->agente($recurso, $dadosPessoais);

        if (mb_strlen($agente->mensagem) > $recurso->limiteDoPedido() || ! $preco->atende($agente->bytes())) {
            return $this->semChamada(SituacaoDaResposta::GRANDE_DEMAIS);
        }

        $uso = $this->saldo->reservar($preco->maximo($agente->bytes(), $recurso->limiteDaResposta()), [
            'recurso' => $etiqueta,
            'fornecedor' => $modelo->fornecedor,
            'modelo' => $modelo->nome,
            'quem_type' => $quem?->getMorphClass(),
            'quem_id' => $quem?->getKey(),
        ], $instituicao, $chavePropria, $comTeto);

        if (! $uso) {
            return $this->semChamada(SituacaoDaResposta::SEM_SALDO);
        }

        $inicio = hrtime(true);

        try {
            $resposta = $this->cliente->chamar($agente, $modelo->fornecedor, $modelo->chave, $modelo->nome, $segundos);
        } catch (Throwable $e) {
            $uso->update(['situacao' => SituacaoDoUso::FALHOU, 'duracao_ms' => $this->milissegundos($inicio)] + (FalhaDaChamada::semCobranca($e) ? ['custo_micros' => 0] : []));

            throw $e;
        }

        $situacao = $this->situacao($resposta, $agente);
        $this->fechar($uso, $situacao, $resposta, $preco, $this->milissegundos($inicio));
        $this->saldo->avisarSePerto($instituicao, $chavePropria);

        if ($situacao !== SituacaoDoUso::PRONTO) {
            return new Resultado(new RespostaDeIa(SituacaoDaResposta::FALHOU), $uso);
        }

        $dados = $this->semMarcacao($resposta->structured);

        return new Resultado(new RespostaDeIa(SituacaoDaResposta::PRONTA, $dadosPessoais?->devolver($dados) ?? $dados), $uso);
    }

    private function semChamada(SituacaoDaResposta $situacao): Resultado
    {
        return new Resultado(new RespostaDeIa($situacao));
    }

    private function dadosPessoais(RecursoDeIa $recurso, Sigilo $sigilo): ?DadosPessoais
    {
        return $sigilo === Sigilo::PUBLICO ? null : new DadosPessoais($recurso->ocultar());
    }

    private function agente(RecursoDeIa $recurso, ?DadosPessoais $dadosPessoais): AgenteDoRecurso
    {
        return new AgenteDoRecurso($recurso, $dadosPessoais);
    }

    private function situacao(StructuredAgentResponse $resposta, AgenteDoRecurso $agente): SituacaoDoUso
    {
        return match ($resposta->steps->last()?->finishReason) {
            FinishReason::Length => SituacaoDoUso::CORTADO,
            FinishReason::ContentFilter => SituacaoDoUso::RECUSADO,
            FinishReason::Stop => ConferenciaDoFormato::confere($resposta->structured, $agente->formato()) ? SituacaoDoUso::PRONTO : SituacaoDoUso::FORA_DO_FORMATO,
            default => SituacaoDoUso::FORA_DO_FORMATO,
        };
    }

    private function fechar(UsoDeIa $uso, SituacaoDoUso $situacao, StructuredAgentResponse $resposta, Preco $preco, int $duracao): void
    {
        $tokens = $resposta->usage;

        $uso->update([
            'situacao' => $situacao,
            'tokens_entrada' => $tokens->inputTokens,
            'tokens_saida' => $tokens->outputTokens,
            'tokens_cache' => $tokens->cacheReadInputTokens ?? 0,
            'duracao_ms' => $duracao,
        ] + ($tokens->totalTokens() > 0 ? ['custo_micros' => $preco->custo($tokens)] : []));
    }

    private function semMarcacao(array $dados): array
    {
        array_walk_recursive($dados, function (mixed &$valor) {
            if (is_string($valor)) {
                $valor = trim(preg_replace('/<\/?[a-z!][^<>]*>/iu', '', $valor));
            }
        });

        return $dados;
    }

    private function milissegundos(int $inicio): int
    {
        return intdiv(hrtime(true) - $inicio, 1_000_000);
    }
}
