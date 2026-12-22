# LEIA-ME — Regras de trabalho no backend

Leia antes de alterar app/, routes/, database/, config/ ou bootstrap/. Prioridade: solicitação explícita atual → ../ai-rules.md → este arquivo, [architecture.md](architecture.md) e [coding-standards.md](coding-standards.md) → implementação existente.

## Arquitetura confirmada

- API Laravel 11 (api-red-devils); frontend separado (app-red-devils) consome HTTP.
- Rotas em routes/api.php com prefixo /api e route model binding.
- Fluxo: rota → middleware → Form Request (→ DTO) → Controller → Service → Model → Resource/JSON.
- Contextos: Pelada (`App\Services\Pelada`) e Championship (`App\Services\Championship`).
- Não há Repository, Policy ou Gate (decisão: sem ponto de variação real).

## Convenções obrigatórias

1. Escrita/gestão apenas em `App\Http\Controllers\Admin`, sob `auth:sanctum` + `admin`.
2. Toda validação em Form Request (`app/Http/Requests/<Contexto>`); nenhuma validação inline.
3. Regra de negócio no Service; regra violada lança `BusinessRuleException` (nunca `abort()` em Service).
4. Use route model binding; o 404 pt-BR é centralizado em bootstrap/app.php.
5. Serialização reaproveitável via Resource; preserve os contratos já consumidos pelo frontend.
6. Paginação em novas listagens (`Controller::perPage`).
7. Mensagens ao usuário em português.
8. Gravações multi-registro em `DB::transaction` dentro do Service.
9. Player e Pelada usam SoftDeletes; nunca `forceDelete` sem autorização.
10. `MatchPlayer.result` é obrigatório e única fonte de resultado; `is_winner` é derivado.
11. Não execute migrations destrutivas nem use dados de produção em testes.
12. Leia o context em ../feature-index.md e a [matriz](matriz-dependencias.md) antes de mudar regra ou persistência.

## Formatos de resposta e erros

Erros sempre `{message, error}` (+ `errors` em validação). Status: 422 validação/regra, 401 sem autenticação, 403 sem permissão, 404 recurso, 409 conflito de votante, 429 bloqueio, 500 genérico sem detalhes internos (fora de `APP_DEBUG`). Detalhes em [architecture.md](architecture.md#fluxo-de-erros).

## Migrations

- Preserve migrations aplicadas; evolua com nova migration aditiva.
- MySQL obrigatório (há `ALTER TABLE ... MODIFY`); SQLite não suporta todas.
- O banco não impõe todas as relações compostas de mesmo campeonato; os Services validam.
- Não registre tokens, PINs, hashes ou credenciais em documentação.

## Verificações de alteração

Antes de concluir: rota, Form Request, controller, Service, Model, migration, Resource, frontend consumidor e testes. Rode `docker compose exec app php vendor/bin/phpunit` (requer banco `laravel_testing`; `phpunit.xml` habilita `CHAMPIONSHIPS_ENABLED`). Atualize o context e a matriz quando regra, contrato ou efeito colateral mudar.
