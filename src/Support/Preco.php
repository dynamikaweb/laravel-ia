<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use Laravel\Ai\Responses\Data\TextUsage;

/** @internal */
final readonly class Preco
{
    private const int FOLGA_DE_ENTRADA = 1_000;

    private function __construct(private float $entrada, private float $saida, private float $cacheLido, private float $cacheGravado, private ?int $ateTokens)
    {
    }

    public static function doModelo(string $modelo): ?self
    {
        $preco = config('ia.precos')[$modelo] ?? null;

        if (! is_array($preco) || ($preco['entrada'] ?? 0) <= 0 || ($preco['saida'] ?? 0) <= 0) {
            return null;
        }

        return new self($preco['entrada'], $preco['saida'], $preco['cache_lido'] ?? $preco['entrada'], $preco['cache_gravado'] ?? $preco['entrada'], $preco['ate_tokens'] ?? null);
    }

    public function atende(int $bytes): bool
    {
        return $this->ateTokens === null || $bytes + self::FOLGA_DE_ENTRADA <= $this->ateTokens;
    }

    public function maximo(int $bytes, int $tokensDeSaida): int
    {
        return (int) ceil(($bytes + self::FOLGA_DE_ENTRADA) * max($this->entrada, $this->cacheGravado) + $tokensDeSaida * $this->saida);
    }

    public function custo(TextUsage $uso): int
    {
        return (int) ceil($uso->uncachedInputTokens() * $this->entrada
            + ($uso->cacheReadInputTokens ?? 0) * $this->cacheLido
            + ($uso->cacheWriteInputTokens ?? 0) * $this->cacheGravado
            + $uso->outputTokens * $this->saida);
    }
}
