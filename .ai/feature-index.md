# .ai/feature-index.md — Índice de Funcionalidades

Para qualquer alteração numa área abaixo, leia o context correspondente em `.ai/backend/contexts/` **antes** de mexer no código. Camadas e padrões: [architecture.md](backend/architecture.md) e [coding-standards.md](backend/coding-standards.md).

| Funcionalidade | Rotas principais (`routes/api.php`) | Controller(s) | Service(s) | Context |
|---|---|---|---|---|
| Autenticação | `POST /login`, `POST /admin/logout`, `GET /admin/me` | `AuthController` (`Auth\LoginRequest`) | — | [auth.md](backend/contexts/auth.md) |
| Jogadores (público) | `GET /players`, `GET /players/{player}` | `PlayerController` | — | [players.md](backend/contexts/players.md) |
| Jogadores (admin) | `POST/PUT/DELETE /admin/players[/{player}]` | `Admin\PlayerController` | — | [players.md](backend/contexts/players.md) |
| Peladas (público) | `GET /peladas`, `GET /peladas/{pelada}`, `GET /peladas/date/{date}` | `PeladaController` | — | [peladas.md](backend/contexts/peladas.md) |
| Peladas (admin) | `POST/PUT/DELETE /admin/peladas[/{pelada}]` | `Admin\PeladaController` | — | [peladas.md](backend/contexts/peladas.md) |
| Times — leitura (público) | `GET /teams/pelada/{pelada}/fields\|players\|players-with-statistics\|organized` | `TeamController` | `Pelada\PeladaLineupService` | [teams.md](backend/contexts/teams.md) |
| Times — organização (admin) | `POST /admin/teams/pelada/{pelada}/organize` (manual), `POST /admin/peladas/{pelada}/organize-teams` (automática) | `Admin\TeamController` | `Pelada\TeamOrganizerService`, `Pelada\PeladaLineupService` | [teams.md](backend/contexts/teams.md) |
| Estatísticas por partida (match-players) | `POST/PUT/DELETE /admin/match-players[/{matchPlayer}]`, `PUT /admin/peladas/{pelada}/players/{player}/statistics` | `Admin\MatchPlayerController` | — | [match-players.md](backend/contexts/match-players.md) |
| Estatísticas e rankings (público) | `GET /statistics/*` | `StatisticsController` (`Statistics\StatisticsFilterRequest`) | `Pelada\StatisticsService` | [statistics.md](backend/contexts/statistics.md) |
| Campeonato — leitura e voto legado | `GET /championships[/{championship}]`, `/awards`, `/statistics`, `/rankings`, brasão, `POST /championship-awards/{category}/votes` | `ChampionshipController` | `ChampionshipService`, `ChampionshipAwardService`, `ChampionshipStatisticsService`, `ChampionshipVotingService` | [championships.md](backend/contexts/championships.md) |
| Campeonato — votação por PIN | `/championships/{championship}/voting/*`, `POST /championship-votes/{category}` | `ChampionshipVoterController` | `ChampionshipVoterService`, `ChampionshipVotingService` | [championships.md](backend/contexts/championships.md) |
| Campeonato — administração | `/admin/championships/*`, `/admin/championship-teams/*`, `/admin/championship-matches/*`, `/admin/championship-events/*`, `/admin/championship-users/*`, `/admin/championship-voters/*` | `Admin\ChampionshipController`, `Admin\ChampionshipRegistrationController`, `Admin\ChampionshipTeamController`, `Admin\ChampionshipMatchController`, `Admin\ChampionshipUserController`, `Admin\ChampionshipVoterController` | demais `App\Services\Championship\*` | [championships.md](backend/contexts/championships.md) |
| Middleware/Permissões admin | grupo `middleware(['auth:sanctum','admin'])->prefix('admin')` | `AdminMiddleware` | — | [admin.md](backend/contexts/admin.md) |

## Namespaces e autorização admin

Toda escrita/gestão fica em `App\Http\Controllers\Admin` e nas rotas `auth:sanctum` + `admin`. Única exceção: o voto legado (`ChampionshipController::vote`) exige apenas `auth:sanctum`. Não infira acesso pelo namespace: confira a rota.

## Services por contexto

- `App\Services\Pelada`: `TeamOrganizerService`, `PeladaLineupService`, `StatisticsService`.
- `App\Services\Championship`: `ChampionshipService`, `ChampionshipRegistrationService`, `ChampionshipValidationService`, `ChampionshipFixtureService`, `ChampionshipMatchService`, `ChampionshipPlayoffService`, `ChampionshipStandingsService`, `ChampionshipTieBreakerService`, `ChampionshipStatisticsService`, `ChampionshipOddsService`, `ChampionshipAwardService`, `ChampionshipVotingService`, `ChampionshipVoterService`, `ChampionshipTeamService`, `ChampionshipAuditService`.

Responsabilidade de cada um em [architecture.md](backend/architecture.md#services).
