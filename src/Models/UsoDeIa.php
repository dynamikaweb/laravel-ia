<?php

namespace DynamikaSolucoesWeb\Ia\Models;

use DynamikaSolucoesWeb\Ia\Enums\SituacaoDoUso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UsoDeIa extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $table = 'ia_usos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'situacao' => SituacaoDoUso::class,
            'chave_propria' => 'boolean',
            'tokens_entrada' => 'integer',
            'tokens_saida' => 'integer',
            'tokens_cache' => 'integer',
            'custo_micros' => 'integer',
            'duracao_ms' => 'integer',
        ];
    }

    public function quem(): MorphTo
    {
        return $this->morphTo();
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->startOfMonth()->subMonths(max(1, (int) config('ia.meses_do_registro'))));
    }
}
