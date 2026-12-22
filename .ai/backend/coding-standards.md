# .ai/backend/coding-standards.md — Padrões de Código PHP/Laravel

Diretrizes obrigatórias para código novo e alterado. A arquitetura está em [architecture.md](architecture.md).

## Princípios

- **SRP**: um controller por recurso/responsabilidade; um service por capacidade de negócio.
- **DIP**: dependências injetadas por construtor (`private readonly`). Nunca `app(...)` dentro de classes da aplicação.
- **Sem abstração especulativa**: não criar interface, Repository ou Factory sem segunda implementação ou ponto de variação real.
- **DRY**: formatação repetida vira Resource; regra repetida vira método de Model/Service; strings de domínio repetidas viram Enum.

## Rotas e Controllers

- Use **route model binding** (`{player}`, `{pelada}`, `{matchPlayer}`, `{championship}`...). O 404 em pt-BR é resolvido em `bootstrap/app.php` (mapa por model). Não escreva `Model::find()` + `if (!$model) return 404`.
- Controllers são finos: recebem Form Request, delegam ao Service (ou Eloquent direto em CRUD trivial) e devolvem Resource/JSON. Sem regra de negócio, sem `DB::transaction`.
- Escrita/gestão sempre em `App\Http\Controllers\Admin`, sob o grupo `auth:sanctum` + `admin`.
- Métodos resourceful (`index`, `show`, `store`, `update`, `destroy`) quando o recurso for CRUD; nomes descritivos caso contrário.
- Novas listagens usam paginação (`$this->perPage($request)`).
- Preserve contratos de resposta existentes (o frontend `app-red-devils` depende deles).

## Form Requests (`app/Http/Requests/<Contexto>`)

- Toda validação de entrada passa por Form Request — nada de `$request->validate()` no controller.
- `authorize()` retorna `true` (autorização é do middleware).
- `rules()` com PHPDoc; `messages()` em pt-BR, sem mensagens órfãs.
- Update usa `sometimes`; todo campo editável precisa estar em `rules()`.
- Regras cross-field simples em `withValidator()`/`after()`. Regras que dependem de estado do agregado (limites, fase do campeonato) ficam no Service.
- Quando o Service precisa de vários campos, exponha `toDto()` no Request.
- `result` de `MatchPlayer` é obrigatório no store (`required|in:win,loss,draw`); `is_winner` nunca é input.

## DTOs (`app/DTOs/<Contexto>`)

- `final readonly class` com construtor promovido e `fromArray(array $validated)`.
- Apenas dados e derivações triviais (`isDraw()`); sem acesso a banco.

## Services (`app/Services/<Contexto>`)

- Recebem Models resolvidos e DTOs; nunca `Request`.
- Regra violada → `throw new BusinessRuleException('Mensagem.', 422)` (ou `BusinessRuleException::when($cond, 'Mensagem.')`). **Não use `abort()` em Services.**
- Gravações multi-registro em `DB::transaction(fn () => ...)`; locks (`lockForUpdate`) dentro da transação.
- Violação de chave única concorrente: `UniqueConstraint::violated($e)` (`App\Support\UniqueConstraint`).

## Models

- `$fillable` explícito; relações como métodos públicos.
- Predicados e cálculos sobre o próprio estado ficam no Model (`isGoalkeeper()`, `acceptsVotes()`, `winnerTeamId()`).
- `Player` e `Pelada` usam SoftDeletes; `withTrashed()` só explicitamente.
- Não mova Models de namespace (FQCN gravado em `championship_audit_logs.auditable_type`).

## Enums (`app/Enums`)

- `Division` (`quinta`, `sabado`, com `weekday()`) e `PlayerPosition` (`linha`, `goleiro`). Use `Rule::enum()` nas validações e `->value` em queries.

## Resources

- Toda serialização reaproveitável passa por `JsonResource` (`PlayerResource`, `PlayerSummaryResource`, `GoalPositionResource`, `PeladaSummaryResource`, ...).
- Datas formatadas explicitamente; relações com `whenLoaded()` usando o mesmo nome do `with()`.
- Campos derivados (`is_winner`, `goal_participation`) calculados, nunca persistidos.

## Migrations

- Nome `YYYY_MM_DD_HHMMSS_descricao.php`; nunca editar migration aplicada.
- Alteração/remoção de coluna com `DB::statement()` (sem `doctrine/dbal`).
- Backfill dentro do `up()` antes de tornar coluna `NOT NULL`.

## Idioma

- Código em inglês; campos de banco existentes mantêm o nome (`qtd_times`, `goleiro_id`).
- Mensagens ao usuário sempre em português.

## Testes

- Feature tests em `tests/Feature`, MySQL de teste (`phpunit.xml`). Rodar: `docker compose exec app php artisan test`.
- Toda mudança de regra ou contrato atualiza/adiciona teste.

## Formatação

- `./vendor/bin/pint` antes de concluir alterações PHP.
