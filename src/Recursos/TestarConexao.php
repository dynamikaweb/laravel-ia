<?php

namespace DynamikaSolucoesWeb\Ia\Recursos;

use Illuminate\Contracts\JsonSchema\JsonSchema;

/** @internal */
class TestarConexao extends RecursoDeIa
{
    public function nome(): string
    {
        return 'testar-conexao';
    }

    public function instrucoes(): string
    {
        return 'Some os dois números e devolva o total.';
    }

    public function dados(): array
    {
        return ['numeros' => [2, 3]];
    }

    public function formato(JsonSchema $schema): array
    {
        return ['total' => $schema->integer()->required()];
    }
}
