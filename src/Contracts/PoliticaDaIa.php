<?php

namespace DynamikaSolucoesWeb\Ia\Contracts;

use Illuminate\Database\Eloquent\Model;

interface PoliticaDaIa
{
    public function liberada(string $recurso, ?Model $instituicao): bool;

    public function tetoMensalEmDolares(Model $instituicao): float;
}
