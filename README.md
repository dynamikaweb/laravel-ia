dynamikasolucoesweb/laravel-ia
==============================

IA para sistemas Laravel com sigilo, retirada de dados pessoais, teto de gasto e registro de uso, sobre o [`laravel/ai`](https://github.com/laravel/ai).

> **Versão inicial (0.x):** ainda pode mudar e **não foi testada com um fornecedor de verdade**, só com respostas simuladas. Antes de ligar em um sistema, rode `ia:testar`.

Requer PHP 8.3+, Laravel 12.62+ ou 13.15+ e um cache com trava (Redis, banco, Memcached ou arquivo). As telas, a fila e os e-mails ficam no sistema.

## Instalação

```bash
composer require dynamikasolucoesweb/laravel-ia
php artisan vendor:publish --tag=ia-config
```

O pacote não cria tabelas. A migration do sistema:

```php
Schema::create('ia_usos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('instituicao_id')->nullable()->constrained('instituicoes')->nullOnDelete();
    $table->string('recurso', 60);
    $table->string('fornecedor', 40);
    $table->string('modelo', 100);
    $table->boolean('chave_propria')->default(false);
    $table->string('situacao', 20);
    $table->unsignedInteger('tokens_entrada')->nullable();
    $table->unsignedInteger('tokens_saida')->nullable();
    $table->unsignedInteger('tokens_cache')->nullable();
    $table->unsignedBigInteger('custo_micros');
    $table->unsignedInteger('duracao_ms')->nullable();
    $table->nullableMorphs('quem');
    $table->timestamp('created_at')->nullable()->index();
    $table->index(['instituicao_id', 'created_at']);
});
```

Não publique as migrations do `laravel/ai`: elas guardam conversas. Para a limpeza, agende `model:prune` com `UsoDeIa`.

## Configuração

Preços em dólares por milhão de tokens. **Modelo sem preço não é usado.**

```php
'precos' => [
    'nome-do-modelo' => ['entrada' => 0.10, 'saida' => 0.50, 'cache_lido' => 0.01, 'ate_tokens' => 100_000],
],
'teto_mensal' => 50,
```

`cache_lido`, `cache_gravado` e `ate_tokens` são opcionais. `ate_tokens` recusa o pedido que cairia na faixa mais cara.

O sistema diz o que está liberado e o teto de cada instituição. Sem isso, nada é liberado:

```php
$this->app->bind(PoliticaDaIa::class, PoliticaDaInstituicao::class);
```

Use `bind`, não `singleton`, por causa do modo worker (Octane).

**Chave da própria instituição (opcional).** O sistema diz qual é, e nulo usa a chave geral:

```php
$this->app->bind(CredenciaisDaInstituicao::class, ChavesDasInstituicoes::class);

public function propria(Model $instituicao): ?Credencial
{
    return new Credencial('gemini', 'nome-do-modelo', $chave);
}
```

Um quarto valor, opcional, é o modelo dos recursos de nível `AVANCADO`, do mesmo fornecedor, porque a chave é uma só. Sem ele, o primeiro atende aos dois níveis.

Com chave própria, vale só o teto da instituição: o gasto não entra no teto geral. Se a chave própria falhar, o pedido falha; nunca passa para a chave geral. A chave geral (`ia.ligada`) e a `PoliticaDaIa` continuam valendo.

## Uso

O recurso estende `RecursoDeIa` (exemplos em `tests/Fixtures`) e o Service pede:

```php
$resposta = $this->ia->pedir(new Simplificar($texto, [$interessado->nome]), $instituicao, Sigilo::PESSOAL, $agente);

return $resposta->pronta() ? $resposta['texto'] : null;
```

| `Sigilo` | O que acontece |
|---|---|
| `PUBLICO` | Vai como está |
| `PESSOAL` | Vai sem CPF, RG, CNPJ, e-mail, telefone, CEP e o que `ocultar()` informar |
| `SIGILOSO` | Não vai, e o texto nem é lido |

- `pedir` não lança erro: confira `pronta()` ou `situacao`.
- `naFila: true` usa o tempo longo. O Job é do sistema e leva só o id do registro.
- `testar(new Credencial(...), $instituicao)` faz um pedido pequeno e devolve `ok` e `mensagem`, sem conferir o teto. Serve para o botão de teste da tela. Confere só o primeiro modelo: para o segundo, chame de novo com ele no lugar do primeiro.
- `disponivel()` diz se o botão deve aparecer; `gastoDoMesEmDolares()` serve para a tela de gasto.
- **Não chame dentro de uma transação do banco:** a reserva do saldo se perde.
- A resposta é texto sem HTML, mas continua sendo de fora: a tela escapa como sempre.

O evento `TetoDaIaAtingido` sai uma vez por mês em 80% e outra quando um pedido é recusado por falta de saldo (100). `instituicao` nula é o teto geral. Se o teto mudar no mês, os avisos valem de novo para o novo valor.

## Limites conhecidos

- **A retirada de dados não pega tudo.** Passam nome de terceiro, apelido, endereço, PIS, CNH e número de cartão. De `ocultar()`, sai só o texto igual ao informado.
- Imagem e PDF ainda não podem ser enviados.
- A reserva do saldo é maior que o custo real, de propósito. Com teto muito baixo, um pedido grande pode ser recusado mesmo cabendo.
- Se o fornecedor pedir para esperar, o `laravel/ai` tenta mais uma vez: o pior caso é duas vezes o tempo limite mais 10 segundos.
- Não há troca automática de fornecedor, para o texto não ir a quem não está no contrato.
- A reserva em pedidos simultâneos ainda não foi testada em processos separados.

## Conferir a configuração

```bash
php artisan ia:testar
```

Faz um pedido pequeno a cada modelo configurado e diz o que está errado: chave, modelo, preço, crédito ou saldo. Funciona com a IA ainda desligada, mas precisa de `teto_mensal` maior que zero.

## Comparar modelos

O sistema escreve os casos, inventados ou sem dado de pessoa, e registra a classe:

```php
class AvaliarSugestao extends AvaliacaoDeIa
{
    public function casos(): iterable
    {
        yield new CasoDeAvaliacao('árvore', new SugerirServico('Caiu uma árvore', self::SERVICOS), fn (RespostaDeIa $r) => in_array('poda', $r['servicos'], true));
    }
}
```

```php
'avaliacoes' => ['sugestao' => AvaliarSugestao::class],
```

```bash
php artisan ia:avaliar sugestao --modelo=anthropic:modelo-a --modelo=openai:modelo-b
```

Mostra acertos, custo e tempo de cada modelo, e se atingiu a `meta()` (90% se não for mudada). **Gasta de verdade:** mostra o custo máximo e pergunta antes, e conta no teto geral. `--casos=5` faz só os primeiros, `--detalhes` mostra a resposta errada e `--sim` não pergunta.

Outro fornecedor precisa da própria chave (`IA_CHAVE_ANTHROPIC`, `IA_CHAVE_OPENAI` ou `IA_CHAVE_GEMINI`) e do preço do modelo.

## Opções do fornecedor

Vão em toda chamada àquele fornecedor. O raciocínio dos modelos GPT-6, por exemplo, conta no limite e no tempo da resposta:

```php
'opcoes_do_fornecedor' => ['openai' => ['reasoning' => ['effort' => 'low']]],
```

Na OpenAI, o pacote sempre desliga o `store`: a resposta não fica guardada para consulta. Os registros de uso indevido dela seguem a política da OpenAI.

## Testes no sistema

```php
$ia = IaDeTeste::responder(['simplificar' => ['texto' => 'Pronto.']]);
// ...
$ia->naoEnviou('529.982.247-25');
```

As travas continuam valendo; só a chamada é trocada. Recurso sem resposta combinada volta como `FALHOU`.

## Testes do pacote

```bash
composer install
vendor/bin/phpunit
```

Nenhum teste usa a internet.
