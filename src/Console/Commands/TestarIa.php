<?php

namespace DynamikaSolucoesWeb\Ia\Console\Commands;

use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Recursos\TestarConexao;
use DynamikaSolucoesWeb\Ia\Support\Execucao;
use DynamikaSolucoesWeb\Ia\Support\FalhaDaChamada;
use DynamikaSolucoesWeb\Ia\Support\ModeloEscolhido;
use Illuminate\Console\Command;
use Throwable;

class TestarIa extends Command
{
    protected $signature = 'ia:testar';

    protected $description = 'Faz um pedido pequeno a cada modelo configurado para conferir chave, preço e saldo';

    public function handle(Execucao $execucao): int
    {
        $certo = true;

        foreach (NivelDoModelo::cases() as $nivel) {
            $problema = $this->problema($execucao, $modelo = ModeloEscolhido::doNivel($nivel), $detalhe);
            $certo = $certo && ! $problema;
            $nome = "{$nivel->value} ({$modelo->fornecedor}, " . ($modelo->nome ?: 'sem modelo') . ')';
            $problema ? $this->components->error("{$nome}: {$problema}") : $this->components->info("{$nome}: respondeu. {$detalhe}");
        }

        if (! config('ia.ligada')) {
            $this->components->warn('A IA está desligada (IA_LIGADA). Os sistemas não vão usá-la até ligar.');
        }

        return $certo ? self::SUCCESS : self::FAILURE;
    }

    private function problema(Execucao $execucao, ModeloEscolhido $modelo, ?string &$detalhe): ?string
    {
        if ($falta = $modelo->falta()) {
            return "falta {$falta}.";
        }

        try {
            $resultado = $execucao->executar(new TestarConexao, Sigilo::PUBLICO, $modelo, (int) config('ia.tempo_na_fila'), 'testar-conexao');
        } catch (Throwable $e) {
            return FalhaDaChamada::explicacao($e);
        }

        if ($resultado->resposta->pronta()) {
            $detalhe = sprintf('%d ms, US$ %s.', $resultado->uso->duracao_ms, number_format($resultado->uso->custo_micros / 1_000_000, 6, ',', '.'));

            return $resultado->resposta['total'] === 5 ? null : 'respondeu, mas a conta veio errada. Tente outro modelo.';
        }

        return $resultado->resposta->situacao === SituacaoDaResposta::SEM_SALDO
            ? 'sem saldo no teto mensal geral (ia.teto_mensal).'
            : 'a resposta veio ' . str_replace('_', ' ', $resultado->uso?->situacao->value ?? $resultado->resposta->situacao->value) . '.';
    }
}
