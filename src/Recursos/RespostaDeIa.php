<?php

namespace DynamikaSolucoesWeb\Ia\Recursos;

use ArrayAccess;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use LogicException;

/** @implements ArrayAccess<string, mixed> */
final readonly class RespostaDeIa implements ArrayAccess
{
    /** @param array<string, mixed> $dados */
    public function __construct(public SituacaoDaResposta $situacao, public array $dados = [])
    {
    }

    public function pronta(): bool
    {
        return $this->situacao === SituacaoDaResposta::PRONTA;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->dados[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->dados[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('A resposta da IA não pode ser alterada.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('A resposta da IA não pode ser alterada.');
    }
}
