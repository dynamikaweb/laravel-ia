<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use Illuminate\Database\Eloquent\Model;

class PoliticaPadrao implements PoliticaDaIa
{
    public function liberada(string $recurso, ?Model $instituicao): bool
    {
        return false;
    }

    public function tetoMensalEmDolares(Model $instituicao): float
    {
        return (float) config('ia.teto_padrao_da_instituicao');
    }
}
