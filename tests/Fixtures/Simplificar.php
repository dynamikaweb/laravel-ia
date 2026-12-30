<?php

namespace DynamikaSolucoesWeb\Ia\Tests\Fixtures;

use DynamikaSolucoesWeb\Ia\Recursos\RecursoDeIa;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class Simplificar extends RecursoDeIa
{
    /** @param list<string> $nomes */
    public function __construct(private string $texto, private array $nomes = [])
    {
    }

    public function nome(): string
    {
        return 'simplificar';
    }

    public function instrucoes(): string
    {
        return 'Escreva o texto em linguagem simples.';
    }

    public function dados(): array
    {
        return ['texto' => $this->texto];
    }

    public function formato(JsonSchema $schema): array
    {
        return ['texto' => $schema->string()->required()];
    }

    public function ocultar(): array
    {
        return ['nome' => $this->nomes];
    }

    public function limiteDoPedido(): int
    {
        return 2_000;
    }
}
