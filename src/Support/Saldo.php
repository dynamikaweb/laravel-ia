<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDoUso;
use DynamikaSolucoesWeb\Ia\Events\TetoDaIaAtingido;
use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** @internal */
class Saldo
{
    public const string TRAVA = 'ia-saldo';

    private const int MICROS = 1_000_000;

    public function __construct(private PoliticaDaIa $politica)
    {
    }

    /** @param array<string, mixed> $dados */
    public function reservar(int $micros, array $dados, ?Model $instituicao, bool $chavePropria = false, bool $comTeto = true): ?UsoDeIa
    {
        $uso = Cache::lock(self::TRAVA, 30)->block(5, fn () => $comTeto && $this->semSaldo($micros, $instituicao, $chavePropria) ? null : UsoDeIa::create([
            ...$dados,
            'instituicao_id' => $instituicao?->getKey(),
            'chave_propria' => $chavePropria,
            'situacao' => SituacaoDoUso::RESERVADO,
            'custo_micros' => $micros,
        ]));

        if (! $uso) {
            foreach ($this->tetos($instituicao, $chavePropria) as [$dono, $teto]) {
                if ($this->gasto($dono, $chavePropria) + $micros > $teto) {
                    $this->avisar(100, $dono, $chavePropria, $teto);
                }
            }
        }

        return $uso;
    }

    public function avisarSePerto(?Model $instituicao, bool $chavePropria = false): void
    {
        foreach ($this->tetos($instituicao, $chavePropria) as [$dono, $teto]) {
            if ($teto > 0 && $this->gasto($dono, $chavePropria) >= $teto * 0.8) {
                $this->avisar(80, $dono, $chavePropria, $teto);
            }
        }
    }

    public function semSaldo(int $micros, ?Model $instituicao, bool $chavePropria = false): bool
    {
        return array_any($this->tetos($instituicao, $chavePropria), fn (array $t) => $this->gasto($t[0], $chavePropria) + $micros > $t[1]);
    }

    public function gasto(?Model $instituicao, bool $chavePropria = false): int
    {
        return (int) UsoDeIa::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('chave_propria', $chavePropria)
            ->when($instituicao, fn ($q) => $q->where('instituicao_id', $instituicao->getKey()))
            ->sum('custo_micros');
    }

    /** @return list<array{?Model, int}> */
    private function tetos(?Model $instituicao, bool $chavePropria): array
    {
        $tetos = $chavePropria ? [] : [[null, $this->emMicros((float) config('ia.teto_mensal'))]];

        if ($instituicao) {
            $tetos[] = [$instituicao, $this->emMicros($this->politica->tetoMensalEmDolares($instituicao))];
        }

        return $tetos;
    }

    private function emMicros(float $dolares): int
    {
        return (int) round($dolares * self::MICROS);
    }

    private function avisar(int $percentual, ?Model $instituicao, bool $chavePropria, int $teto): void
    {
        $chave = implode(':', ['ia-teto', $instituicao?->getKey() ?? 'geral', $chavePropria ? 'propria' : 'sistema', now()->format('Y-m'), $percentual, $teto]);

        if (Cache::add($chave, true, now()->endOfMonth()->addDay())) {
            TetoDaIaAtingido::dispatch($percentual, $instituicao, $chavePropria);
        }
    }
}
