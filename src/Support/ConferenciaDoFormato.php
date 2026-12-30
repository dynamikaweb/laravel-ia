<?php

namespace DynamikaSolucoesWeb\Ia\Support;

/** @internal */
class ConferenciaDoFormato
{
    /** @param array<string, mixed> $formato */
    public static function confere(mixed $valor, array $formato): bool
    {
        if (isset($formato['anyOf'])) {
            return array_any($formato['anyOf'], fn (array $opcao) => self::confere($valor, $opcao));
        }

        if (isset($formato['enum']) && ! in_array($valor, $formato['enum'], true)) {
            return false;
        }

        $tipos = (array) ($formato['type'] ?? []);

        if ($tipos && ! array_any($tipos, fn (string $tipo) => self::doTipo($valor, $tipo))) {
            return false;
        }

        return match (true) {
            is_string($valor) => self::entre(mb_strlen($valor), $formato['minLength'] ?? null, $formato['maxLength'] ?? null),
            is_int($valor), is_float($valor) => self::entre($valor, $formato['minimum'] ?? null, $formato['maximum'] ?? null),
            is_array($valor) && in_array('object', $tipos, true) => self::confereObjeto($valor, $formato),
            is_array($valor) => self::entre(count($valor), $formato['minItems'] ?? null, $formato['maxItems'] ?? null)
                && array_all($valor, fn (mixed $item) => self::confere($item, $formato['items'] ?? [])),
            default => true,
        };
    }

    /**
     * @param array<string, mixed> $valor
     * @param array<string, mixed> $formato
     */
    private static function confereObjeto(array $valor, array $formato): bool
    {
        $campos = $formato['properties'] ?? [];

        return ! array_diff($formato['required'] ?? [], array_keys($valor))
            && ! array_diff(array_keys($valor), array_keys($campos))
            && array_all($valor, fn (mixed $item, string $campo) => self::confere($item, $campos[$campo]));
    }

    private static function doTipo(mixed $valor, string $tipo): bool
    {
        return match ($tipo) {
            'string' => is_string($valor),
            'integer' => is_int($valor),
            'number' => is_int($valor) || is_float($valor),
            'boolean' => is_bool($valor),
            'null' => $valor === null,
            'array' => is_array($valor) && array_is_list($valor),
            'object' => is_array($valor) && ($valor === [] || ! array_is_list($valor)),
            default => false,
        };
    }

    private static function entre(int|float $valor, int|float|null $minimo, int|float|null $maximo): bool
    {
        return ($minimo === null || $valor >= $minimo) && ($maximo === null || $valor <= $maximo);
    }
}
