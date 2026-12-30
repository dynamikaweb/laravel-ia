<?php

namespace DynamikaSolucoesWeb\Ia\Recursos;

use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

abstract class RecursoDeIa
{
    abstract public function nome(): string;

    abstract public function instrucoes(): string;

    /** @return array<string, mixed> */
    abstract public function dados(): array;

    /** @return array<string, Type> */
    abstract public function formato(JsonSchema $schema): array;

    public function nivel(): NivelDoModelo
    {
        return NivelDoModelo::ECONOMICO;
    }

    /** @return array<string, list<string|null>> */
    public function ocultar(): array
    {
        return [];
    }

    public function limiteDoPedido(): int
    {
        return 40_000;
    }

    public function limiteDaResposta(): int
    {
        return 2_000;
    }
}
