<?php

namespace DynamikaSolucoesWeb\Ia\Tests\Fixtures;

use DynamikaSolucoesWeb\Ia\Recursos\RecursoDeIa;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class SugerirServico extends RecursoDeIa
{
    /** @param array<string, string> $servicos */
    public function __construct(private string $descricao, private array $servicos)
    {
    }

    public function nome(): string
    {
        return 'sugerir-servico';
    }

    public function instrucoes(): string
    {
        return 'Indique até três serviços da lista que atendem ao caso. Se nenhum atender, devolva a lista vazia.';
    }

    public function dados(): array
    {
        return ['caso' => $this->descricao, 'servicos' => $this->servicos];
    }

    public function formato(JsonSchema $schema): array
    {
        return ['servicos' => $schema->array()->items($schema->string()->enum(array_keys($this->servicos)))->required()];
    }

    public function limiteDaResposta(): int
    {
        return 800;
    }
}
