<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use Illuminate\Support\Str;

/** @internal */
class DadosPessoais
{
    private const string EMAIL = '/[\p{L}\d._%+\-]+@[\p{L}\d\-]+(?:\.[\p{L}\d\-]+)+/u';

    private const string CNPJ = '/(?<![\p{L}\d])[A-Z\d]{2}\.?[A-Z\d]{3}\.?[A-Z\d]{3}\s?\/?\s?[A-Z\d]{4}\s?-?\s?\d{2}(?![\p{L}\d])/iu';

    private const string CNPJ_PONTUADO = '/^[A-Z\d]{2}\.[A-Z\d]{3}\.[A-Z\d]{3}\s?\/\s?[A-Z\d]{4}/i';

    private const string CPF_ROTULADO = '/\bC\.?P\.?F\.?(?!\p{L})\D{0,25}?\K\d{3}[.\s]?\d{3}[.\s]?\d{3}[-–.\s\/]{0,3}\d{2}(?!\d)/iu';

    private const string CPF_PONTUADO = '/(?<!\d)\d{3}\.\d{3}\.\d{3}\s?[-–\/.]?\s?\d{2}(?!\d)/u';

    private const string ONZE_DIGITOS = '/(?<!\d)\d{3}[.\s]?\d{3}[.\s]?\d{3}[-–.\s\/]?\d{2}(?!\d)/u';

    private const string RG_ROTULADO = '/(?:\bR\.?G\.?(?!\p{L})|\bidentidade\b)(?:(?!C\.?P\.?F)\D){0,25}?\K(?:\d{1,3}(?:\.\d{3}){1,3}|\d{5,13})(?:\s?-\s?[\dX])?(?!\d)/iu';

    private const string TELEFONE = '/(?<![\d.\/-])(?:(?:\+?55\s?)?(?:\(0?\d{2}\)|0?\d{2})[\s.\-]?(?:9[\s.]?)?\d{4}[\s.\-]?\d{4}|9[\s.]?\d{4}[\s.\-]\d{4})(?![\d\/])/u';

    private const string CEP = '/(?<![\d.\/-])(?:\d{5}-\d{3}|\d{2}\.\d{3}-\d{3})(?![\d\/-])|\bCEP\b\D{0,5}\K\d{8}(?!\d)/iu';

    private const array LETRAS = ['a' => '[aáàâãä]', 'e' => '[eéèêë]', 'i' => '[iíìîï]', 'o' => '[oóòôõö]', 'u' => '[uúùûü]', 'c' => '[cç]', 'n' => '[nñ]'];

    /** @var array<string, string> */
    private array $marcas = [];

    /** @var array<string, int> */
    private array $contagem = [];

    /** @param array<string, list<string|null>> $conhecidos */
    public function __construct(private readonly array $conhecidos = [])
    {
    }

    public function retirar(mixed $valor): mixed
    {
        return $this->percorrer($valor, $this->retirarDoTexto(...));
    }

    public function devolver(mixed $valor): mixed
    {
        return $this->percorrer($valor, fn (string $texto) => strtr($texto, array_flip($this->marcas)));
    }

    /** @param callable(string): string $trocar */
    private function percorrer(mixed $valor, callable $trocar): mixed
    {
        if (is_string($valor)) {
            return $trocar($valor);
        }

        if (! is_array($valor)) {
            return $valor;
        }

        $novo = [];
        foreach ($valor as $chave => $item) {
            $novo[is_string($chave) ? $trocar($chave) : $chave] = $this->percorrer($item, $trocar);
        }

        return $novo;
    }

    private function retirarDoTexto(string $texto): string
    {
        $texto = $this->trocar(self::EMAIL, 'E-MAIL', mb_scrub($texto));

        foreach ($this->conhecidos as $rotulo => $valores) {
            $valores = array_filter(array_map(fn (?string $v) => trim((string) $v), $valores), fn (string $v) => mb_strlen($v) >= 3);
            usort($valores, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

            foreach ($valores as $valor) {
                $texto = $this->trocar($this->padraoDoConhecido($valor), mb_strtoupper($rotulo), $texto);
            }
        }

        $texto = $this->trocar(self::CNPJ, 'CNPJ', $texto, fn (string $t) => preg_match(self::CNPJ_PONTUADO, $t) || $this->cnpjValido($t));
        $texto = $this->trocar(self::CPF_ROTULADO, 'CPF', $texto);
        $texto = $this->trocar(self::CPF_PONTUADO, 'CPF', $texto);
        $texto = $this->trocar(self::ONZE_DIGITOS, 'CPF', $texto, $this->cpfValido(...));
        $texto = $this->trocar(self::RG_ROTULADO, 'RG', $texto);
        $texto = $this->trocar(self::TELEFONE, 'TELEFONE', $texto);

        return $this->trocar(self::CEP, 'CEP', $texto);
    }

    /** @param ?callable(string): bool $aceita */
    private function trocar(string $padrao, string $rotulo, string $texto, ?callable $aceita = null): string
    {
        return preg_replace_callback($padrao, fn (array $m) => $aceita === null || $aceita($m[0]) ? $this->marca($rotulo, $m[0]) : $m[0], $texto);
    }

    private function marca(string $rotulo, string $valor): string
    {
        return $this->marcas[$valor] ??= sprintf('[%s %d]', $rotulo, $this->contagem[$rotulo] = ($this->contagem[$rotulo] ?? 0) + 1);
    }

    private function padraoDoConhecido(string $valor): string
    {
        $letras = '';

        foreach (mb_str_split(Str::lower($valor)) as $letra) {
            $base = Str::ascii($letra);
            $letras .= self::LETRAS[$base] ?? preg_quote($letra, '/');
        }

        return '/(?<![\p{L}\d])' . preg_replace('/\s+/u', '\s+', $letras) . '(?![\p{L}\d])/iu';
    }

    private function cpfValido(string $texto): bool
    {
        $n = preg_replace('/\D/', '', $texto);

        if (strlen($n) !== 11 || preg_match('/^(\d)\1{10}$/', $n)) {
            return false;
        }

        foreach ([9, 10] as $tamanho) {
            $soma = 0;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += (int) $n[$i] * ($tamanho + 1 - $i);
            }

            if ((int) $n[$tamanho] !== $soma * 10 % 11 % 10) {
                return false;
            }
        }

        return true;
    }

    private function cnpjValido(string $texto): bool
    {
        $n = strtoupper(preg_replace('/[^A-Z\d]/i', '', $texto));

        if (strlen($n) !== 14 || preg_match('/^(\d)\1{13}$/', $n)) {
            return false;
        }

        foreach ([12, 13] as $tamanho) {
            $soma = 0;
            for ($i = $tamanho - 1, $peso = 2; $i >= 0; $i--, $peso = $peso === 9 ? 2 : $peso + 1) {
                $soma += (ord($n[$i]) - 48) * $peso;
            }

            $resto = $soma % 11;
            if ((int) $n[$tamanho] !== ($resto < 2 ? 0 : 11 - $resto)) {
                return false;
            }
        }

        return true;
    }
}
