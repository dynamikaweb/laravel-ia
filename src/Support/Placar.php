<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;

/** @internal */
class Placar
{
    public int $acertos = 0;

    public int $custo = 0;

    public bool $interrompido = false;

    /** @var list<array{string, string}> */
    public array $falhas = [];

    /** @var list<array{string, array}> */
    public array $erros = [];

    /** @var list<int> */
    private array $tempos = [];

    public function __construct(public readonly string $modelo, public readonly int $total)
    {
    }

    public function respondeu(string $caso, bool $acertou, array $dados, UsoDeIa $uso): void
    {
        $this->somar($uso);
        $acertou ? $this->acertos++ : $this->erros[] = [$caso, $dados];
    }

    public function falhou(string $caso, string $motivo, ?UsoDeIa $uso = null): void
    {
        $this->falhas[] = [$caso, $motivo];

        if ($uso) {
            $this->somar($uso);
        }
    }

    public function taxa(): float
    {
        return $this->acertos / $this->total;
    }

    public function atinge(float $meta): bool
    {
        return ! $this->interrompido && $this->taxa() >= $meta;
    }

    public function custoPorMil(): int
    {
        return $this->tempos ? (int) round($this->custo / count($this->tempos) * 1_000) : 0;
    }

    public function tempoDoMeio(): int
    {
        $tempos = $this->tempos;
        sort($tempos);

        return $tempos[intdiv(count($tempos), 2)] ?? 0;
    }

    public function maisLento(): int
    {
        return $this->tempos ? max($this->tempos) : 0;
    }

    private function somar(UsoDeIa $uso): void
    {
        $this->custo += $uso->custo_micros;
        $this->tempos[] = $uso->duracao_ms;
    }
}
