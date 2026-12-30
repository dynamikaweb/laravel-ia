<?php

namespace DynamikaSolucoesWeb\Ia\Console\Commands;

use DynamikaSolucoesWeb\Ia\Avaliacao\AvaliacaoDeIa;
use DynamikaSolucoesWeb\Ia\Avaliacao\CasoDeAvaliacao;
use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Support\Execucao;
use DynamikaSolucoesWeb\Ia\Support\FalhaDaChamada;
use DynamikaSolucoesWeb\Ia\Support\ModeloEscolhido;
use DynamikaSolucoesWeb\Ia\Support\Placar;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class AvaliarIa extends Command
{
    protected $signature = 'ia:avaliar
        {avaliacao? : Nome da avaliação em ia.avaliacoes}
        {--modelo=* : Modelo, ou fornecedor:modelo. Pode repetir. Sem ele, usa o do recurso}
        {--casos= : Só os primeiros casos}
        {--detalhes : Mostra a resposta dos casos errados}
        {--sim : Não pergunta antes de gastar}';

    protected $description = 'Compara modelos com os casos de uma avaliação. Chama o fornecedor de verdade e gasta';

    public function handle(Execucao $execucao): int
    {
        $nome = (string) $this->argument('avaliacao');
        $classe = config('ia.avaliacoes')[$nome] ?? null;

        if (! $classe) {
            $this->components->error('Avaliações disponíveis: ' . (implode(', ', array_keys(config('ia.avaliacoes'))) ?: 'nenhuma. Registre em ia.avaliacoes.'));

            return self::FAILURE;
        }

        $avaliacao = $this->laravel->make($classe);
        $casos = $this->casos($avaliacao);

        if (! $casos || $avaliacao->sigilo() === Sigilo::SIGILOSO) {
            $this->components->error($casos ? 'Avaliação com conteúdo sigiloso não pode ser feita.' : 'A avaliação não tem casos.');

            return self::FAILURE;
        }

        $modelos = $this->modelos($casos[0]);

        foreach ($modelos as $modelo) {
            if ($falta = $modelo->falta()) {
                $this->components->error("Falta {$falta}.");

                return self::FAILURE;
            }
        }

        $maximo = array_sum(array_map(fn (ModeloEscolhido $m) => array_sum(array_map(fn (CasoDeAvaliacao $c) => $execucao->custoMaximo($c->recurso, $avaliacao->sigilo(), $m), $casos)), $modelos));
        $this->components->info(sprintf('%d casos em %d modelo(s): até US$ %s.', count($casos), count($modelos), $this->dolares($maximo)));

        if (! $this->option('sim') && ! $this->confirm('Fazer os pedidos agora?')) {
            return self::FAILURE;
        }

        $placares = [];

        foreach ($modelos as $modelo) {
            $placares[] = $placar = $this->avaliar($execucao, $avaliacao, $casos, $modelo, $nome);

            if ($placar->interrompido) {
                break;
            }
        }

        return $this->mostrar($placares, $avaliacao->meta());
    }

    /** @return list<CasoDeAvaliacao> */
    private function casos(AvaliacaoDeIa $avaliacao): array
    {
        $casos = [...$avaliacao->casos()];

        return $this->option('casos') === null ? $casos : array_slice($casos, 0, max(1, (int) $this->option('casos')));
    }

    /** @return list<ModeloEscolhido> */
    private function modelos(CasoDeAvaliacao $caso): array
    {
        return array_map(ModeloEscolhido::doTexto(...), array_values(array_unique($this->option('modelo')))) ?: [ModeloEscolhido::doNivel($caso->recurso->nivel())];
    }

    /** @param list<CasoDeAvaliacao> $casos */
    private function avaliar(Execucao $execucao, AvaliacaoDeIa $avaliacao, array $casos, ModeloEscolhido $modelo, string $nome): Placar
    {
        $placar = new Placar("{$modelo->fornecedor}:{$modelo->nome}", count($casos));
        $barra = $this->output->createProgressBar(count($casos));

        foreach ($casos as $caso) {
            try {
                $resultado = $execucao->executar($caso->recurso, $avaliacao->sigilo(), $modelo, (int) config('ia.tempo_na_fila'), Str::limit("avaliacao:{$nome}", 60, ''));
            } catch (Throwable $e) {
                $placar->falhou($caso->nome, FalhaDaChamada::explicacao($e));

                if (FalhaDaChamada::naoAdiantaRepetir($e)) {
                    $placar->interrompido = true;
                    break;
                }

                continue;
            } finally {
                $barra->advance();
            }

            if ($resultado->resposta->situacao === SituacaoDaResposta::SEM_SALDO) {
                $placar->falhou($caso->nome, 'sem saldo no teto mensal geral (ia.teto_mensal).');
                $placar->interrompido = true;
                break;
            }

            $resultado->resposta->pronta()
                ? $placar->respondeu($caso->nome, ($caso->acertou)($resultado->resposta), $resultado->resposta->dados, $resultado->uso)
                : $placar->falhou($caso->nome, 'resposta ' . str_replace('_', ' ', $resultado->uso?->situacao->value ?? $resultado->resposta->situacao->value) . '.', $resultado->uso);
        }

        $barra->clear();

        return $placar;
    }

    /** @param list<Placar> $placares */
    private function mostrar(array $placares, float $meta): int
    {
        $this->table(
            ['Modelo', 'Acertos', 'Sem resposta', 'Custo', 'Por 1.000 usos', 'Tempo do meio', 'Mais lento', 'Meta de ' . round($meta * 100) . '%'],
            array_map(fn (Placar $p) => [
                $p->modelo,
                sprintf('%d de %d (%d%%)', $p->acertos, $p->total, floor($p->taxa() * 100)),
                count($p->falhas),
                'US$ ' . $this->dolares($p->custo),
                'US$ ' . $this->dolares($p->custoPorMil()),
                $p->tempoDoMeio() . ' ms',
                $p->maisLento() . ' ms',
                match (true) {
                    $p->interrompido => 'interrompida',
                    $p->atinge($meta) => 'atingida',
                    default => 'não atingida',
                },
            ], $placares),
        );

        foreach ($placares as $placar) {
            foreach ($placar->falhas as [$caso, $motivo]) {
                $this->line("{$placar->modelo} | {$caso}: {$motivo}");
            }

            foreach ($placar->erros as [$caso, $dados]) {
                $this->line("{$placar->modelo} | {$caso}: errou" . ($this->option('detalhes') ? ': ' . json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''));
            }
        }

        return array_all($placares, fn (Placar $p) => $p->atinge($meta)) ? self::SUCCESS : self::FAILURE;
    }

    private function dolares(int $micros): string
    {
        return number_format($micros / 1_000_000, 4, ',', '.');
    }
}
