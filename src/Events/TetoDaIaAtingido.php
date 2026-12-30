<?php

namespace DynamikaSolucoesWeb\Ia\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

class TetoDaIaAtingido
{
    use Dispatchable;

    public function __construct(public readonly int $percentual, public readonly ?Model $instituicao, public readonly bool $chavePropria = false)
    {
    }
}
