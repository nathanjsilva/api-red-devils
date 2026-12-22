# Arquitetura do sistema

Estado após a revisão arquitetural de 2026-12-21. Para contratos e impactos, consulte [README](README.md), [matriz](matriz-dependencias.md) e [fluxogramas](fluxograma-aplicacao.md). Os padrões de código estão em [coding-standards.md](coding-standards.md).

## Topologia e stack

- **app-red-devils**: SPA Vue 3 (Pinia, Axios, Bootstrap, Chart.js), consome a API via HTTP.
- **api-red-devils**: API REST Laravel 11, PHP 8.2+, Sanctum, MySQL.

Não há jobs, events ou listeners customizados; cache síncrono; brasões no disk `public`.

## Contextos de domínio (DDD leve)

O código é organizado em dois *bounded contexts*. Models continuam em `App\Models` (o log de auditoria grava o FQCN dos models; movê-los quebraria registros históricos).

| Contexto | Agregados / entidades | Services | Requests |
|---|---|---|---|
| **Pelada** | `Player`, `Pelada` (raiz), `MatchPlayer`, `Team`, `GoalPosition` | `App\Services\Pelada\*` | `App\Http\Requests\Pelada\*`, `Statistics\*` |
| **Championship** | `Championship` (raiz), `ChampionshipTeam`, `ChampionshipPlayer`, `ChampionshipMatch`, eventos, participações, odds, prêmios, votos, votantes | `App\Services\Championship\*` | `App\Http\Requests\Championship\*` |
| **Auth** (suporte) | `User` | — | `App\Http\Requests\Auth\*` |

Os contextos se tocam apenas por `ChampionshipPlayer.player_id → Player` e `User.player_id → Player`. Estatísticas de pelada e de campeonato são independentes.

## Camadas e responsabilidades

```text
routes/api.php ─► Middleware ─► Form Request ─► Controller ─► Service ─► Model (Eloquent) ─► MySQL
                                   │ (valida,       │ (orquestra    │ (regras de     │ (estado, relações,
                                   │  monta DTO)    │  HTTP)        │  negócio,      │  invariantes simples
                                   ▼                ▼               │  transações)   │  da própria entidade)
                              DTO readonly     Resource / JSON  ◄───┘
```

| Camada | Pasta | Responsabilidade | Não faz |
|---|---|---|---|
| Rotas | `routes/api.php` | URL, middleware, binding (`{player}`, `{pelada}`, `{championship}`...) | Lógica |
| Middleware | `app/Http/Middleware` | `admin` (perfil), `championships.enabled` (feature flag) | Validação de payload |
| Form Request | `app/Http/Requests/<Contexto>` | Validação sintática, mensagens pt-BR, regras cross-field simples, `toDto()`/helpers de leitura | Persistência, regra de negócio com estado |
| DTO | `app/DTOs/<Contexto>` | Transportar dados validados entre Request e Service (`final readonly`) | Comportamento além de derivações triviais |
| Controller | `app/Http/Controllers[/Admin]` | Receber Request, chamar Service/Model, escolher Resource/status | Regra de negócio, queries complexas |
| Service | `app/Services/<Contexto>` | Regras de negócio, fluxos multi-etapa, transações, agregações | Conhecer `Request`/HTTP; usar `abort()` |
| Model | `app/Models` | Relações, casts, scopes e predicados da própria entidade (`isGoalkeeper()`, `acceptsVotes()`) | Orquestrar outras entidades |
| Enum | `app/Enums` | Valores de domínio fechados (`Division`, `PlayerPosition`) | — |
| Resource | `app/Http/Resources` | Serialização de models (`PlayerSummaryResource`, `GoalPositionResource`...) | Queries |
| Exceção | `app/Exceptions` | `BusinessRuleException` (regra violada → 4xx JSON) e especializações | — |

### Controllers

- `Controller` raiz: leituras públicas (`PlayerController`, `PeladaController`, `TeamController`, `StatisticsController`, `ChampionshipController`), login e votação por PIN (`ChampionshipVoterController`).
- `Admin\*`: toda escrita/gestão, sempre sob `auth:sanctum` + `admin`.
  - Pelada: `PlayerController`, `PeladaController`, `MatchPlayerController`, `TeamController`.
  - Campeonato: `ChampionshipController` (ciclo de vida, fases, odds, prêmios), `ChampionshipRegistrationController` (inscrições e formação), `ChampionshipTeamController` (nome e brasão), `ChampionshipMatchController` (resultado, eventos, participação, odds da partida), `ChampionshipUserController` (vínculo usuário↔jogador), `ChampionshipVoterController` (gestão de votantes).
- Exceção: `ChampionshipController::vote` (voto legado com Sanctum, sem perfil admin) é público autenticado.

### Services

**Pelada** (`App\Services\Pelada`)
- `TeamOrganizerService` — organização manual/automática de times e posições de gol (transacional).
- `PeladaLineupService` — leitura das escalações da pelada (times, posições de gol, jogadores disponíveis e com estatísticas).
- `StatisticsService` — rankings e agregações com cache de 300 s.

**Championship** (`App\Services\Championship`)
- `ChampionshipService` — criação (5 equipes padrão + categorias de prêmio) e início.
- `ChampionshipRegistrationService` — inscrição (limites, Pedra, goleiro por equipe) e formação das equipes.
- `ChampionshipValidationService` — pré-condições de elenco.
- `ChampionshipFixtureService` — 10 jogos de grupo em 5 rodadas.
- `ChampionshipMatchService` — resultado, eventos de gol (recalcula placar), participações/MVP.
- `ChampionshipPlayoffService` — snapshot, semifinais e avanço (challenger final, final, encerramento).
- `ChampionshipStandingsService` — 3/1/0 e desempates.
- `ChampionshipTieBreakerService` — desempate administrativo.
- `ChampionshipStatisticsService` — números do campeonato.
- `ChampionshipOddsService` — Poisson, versões preservadas.
- `ChampionshipAwardService` — categorias, encerramento e publicação de resultados.
- `ChampionshipVotingService` — regras de voto compartilhadas (categoria aberta, elegibilidade, voto único) e registro de votos legados/PIN.
- `ChampionshipVoterService` — cadastro, login por PIN com bloqueio, sessões, revinculação e reset de PIN.
- `ChampionshipTeamService` — nome e brasão das equipes.
- `ChampionshipAuditService` — log de operações administrativas.

Services são classes concretas, injetadas por construtor. Não há interfaces nem Repositories: há uma única implementação de persistência (Eloquent) e nenhum ponto de variação real — introduzi-los seria abstração sem necessidade.

## Padrões de projeto aplicados

| Padrão | Onde | Motivo |
|---|---|---|
| Service Layer | `app/Services/*` | Isola regras de negócio de HTTP |
| DTO | `app/DTOs/*` | Contratos tipados Request → Service |
| Value Object / Enum | `Division` (com dia da semana), `PlayerPosition` | Elimina strings mágicas duplicadas |
| Rich Domain Model | predicados em Models (`Player::isGoalkeeper`, `ChampionshipAwardCategory::acceptsVotes`, `ChampionshipMatch::winnerTeamId`, `ChampionshipVoter::hasActiveSession`) | Regra fica perto do estado |
| Template Method (via herança) | `BusinessRuleException` → `InsufficientGoalkeepersException` etc. | Renderização única de erros de domínio |
| Unit of Work | `DB::transaction` dentro dos Services | Consistência multi-registro |

## Fluxo de erros

`bootstrap/app.php` centraliza o JSON de erro `{message, error}`:

| Origem | Status | Mensagem |
|---|---|---|
| `ValidationException` | 422 | `Os dados enviados são inválidos.` + `errors` |
| `AuthenticationException` | 401 | `Não autenticado.` |
| Model não encontrado (route binding / `findOrFail`) | 404 | Mensagem pt-BR por model (`Jogador não encontrado.`, `Pelada não encontrada.`...) |
| `BusinessRuleException` | 4xx definido na exceção | Mensagem da regra |
| `HttpException` (`abort`) | código da exceção | Mensagem da exceção |
| Demais | 500 | `Ocorreu um erro interno no servidor.` — sem detalhes internos (achado A1 corrigido) |

## Autenticação e autorização

- `POST /api/login` (username + password) emite token Sanctum.
- `/admin/*`: `auth:sanctum` + `AdminMiddleware` (`User::isAdmin()`). Sem Policies/Gates.
- Votação por PIN: token próprio (`X-Championship-Voter-Session`), SHA-256 persistido, validade 12 h, bloqueio de 15 min após 5 PINs errados.

## Persistência, cache e arquivos

- `Player` e `Pelada` usam SoftDeletes (route binding também ignora removidos).
- `MatchPlayer.result` é a única fonte de resultado; `is_winner` é derivado no Resource.
- Estatísticas tradicionais: `Cache::remember` 300 s, sem invalidação na escrita.
- Odds versionadas por `calculation_version`.
- Brasões em `storage/app/public/championship-crests`, servidos por `GET /api/championship-teams/{team}/crest`.

## Testes

Suíte Feature em `tests/Feature` (MySQL `laravel_testing`, ver `phpunit.xml`). Executar no container: `docker compose exec app php artisan test`.

## Pontos de atenção remanescentes

- Resultados de grupo podem ser editados após playoffs; o snapshot permanece.
- Soft delete de jogador inscrito oculta a relação global nas consultas do campeonato.
- `championship_goalkeeper_draws` existe sem endpoint.
- Cache de estatísticas não é invalidado nas escritas.
