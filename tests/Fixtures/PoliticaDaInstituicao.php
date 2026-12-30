<?php

namespace DynamikaSolucoesWeb\Ia\Tests\Fixtures;

use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use Illuminate\Database\Eloquent\Model;

class PoliticaDaInstituicao implements PoliticaDaIa
{
    public function liberada(string $recurso, ?Model $instituicao): bool
    {
        return (bool) $instituicao?->ia;
    }

    public function tetoMensalEmDolares(Model $instituicao): float
    {
        return $instituicao->teto;
    }
}
