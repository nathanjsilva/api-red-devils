<?php

namespace Tests\Feature;

use App\Models\MatchPlayer;
use App\Models\Pelada;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Contratos HTTP transversais: 404 em pt-BR via route model binding, 5xx sem
 * vazamento de detalhes, CRUD administrativo e regras dos Form Requests.
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['profile' => 'admin']);
    }

    public function test_missing_models_return_portuguese_not_found_messages(): void
    {
        $this->getJson('/api/players/999999')->assertNotFound()->assertJson(['message' => 'Jogador não encontrado.']);
        $this->getJson('/api/peladas/999999')->assertNotFound()->assertJson(['message' => 'Pelada não encontrada.']);
        $this->getJson('/api/teams/pelada/999999/organized')->assertNotFound()->assertJson(['message' => 'Pelada não encontrada.']);
        $this->getJson('/api/championships/999999')->assertNotFound()->assertJson(['message' => 'Campeonato não encontrado.']);
        $this->actingAs($this->admin(), 'sanctum')
            ->deleteJson('/api/admin/match-players/999999')
            ->assertNotFound()
            ->assertJson(['message' => 'Registro não encontrado.']);
    }

    public function test_soft_deleted_player_is_not_resolved(): void
    {
        $player = Player::factory()->linha()->create();
        $player->delete();

        $this->getJson("/api/players/{$player->id}")->assertNotFound();
    }

    public function test_server_errors_do_not_leak_internal_messages(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/_test/boom', fn () => throw new RuntimeException('SQLSTATE secret detail'));

        $this->getJson('/api/_test/boom')
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Ocorreu um erro interno no servidor.', 'error' => 'Ocorreu um erro interno no servidor.']);
    }

    public function test_admin_player_crud(): void
    {
        $this->actingAs($this->admin(), 'sanctum');

        $id = $this->postJson('/api/admin/players', ['name' => 'Ana', 'nickname' => 'aninha', 'position' => 'linha'])
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/admin/players', ['name' => 'Outra', 'nickname' => 'aninha', 'position' => 'atacante'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nickname', 'position']);

        $this->putJson("/api/admin/players/{$id}", ['nickname' => 'aninha'])->assertOk()->assertJsonPath('data.nickname', 'aninha');
        $this->deleteJson("/api/admin/players/{$id}")->assertOk()->assertJson(['message' => 'Jogador deletado com sucesso.']);
        $this->assertSoftDeleted('players', ['id' => $id]);
    }

    public function test_update_pelada_validates_weekday_against_persisted_division(): void
    {
        $pelada = Pelada::factory()->quinta()->forDate(now()->next(\Carbon\Carbon::THURSDAY)->format('Y-m-d'))->create();

        $this->actingAs($this->admin(), 'sanctum')
            ->putJson("/api/admin/peladas/{$pelada->id}", ['division' => 'sabado'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('division');
    }

    public function test_goalkeeper_statistics_require_goals_conceded(): void
    {
        $pelada = Pelada::factory()->create();
        $goalkeeper = Player::factory()->goleiro()->create();
        $this->actingAs($this->admin(), 'sanctum');

        $this->postJson('/api/admin/match-players', ['player_id' => $goalkeeper->id, 'pelada_id' => $pelada->id, 'result' => 'win'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('goals_conceded');

        $this->putJson("/api/admin/peladas/{$pelada->id}/players/{$goalkeeper->id}/statistics", ['result' => 'win', 'goals_conceded' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('goals_conceded');

        $this->putJson("/api/admin/peladas/{$pelada->id}/players/{$goalkeeper->id}/statistics", ['result' => 'win', 'goals_conceded' => 3])
            ->assertCreated()
            ->assertJsonPath('data.goals_conceded', 3)
            ->assertJsonPath('data.is_winner', true);

        $this->assertSame(1, MatchPlayer::where('pelada_id', $pelada->id)->count());
    }

    public function test_manual_organization_rejects_goalkeepers_in_line_slots(): void
    {
        $pelada = Pelada::factory()->create(['qtd_times' => 2]);
        $goalkeeper = Player::factory()->goleiro()->create();
        $fieldPlayer = Player::factory()->linha()->create();

        $this->actingAs($this->admin(), 'sanctum')
            ->postJson("/api/admin/teams/pelada/{$pelada->id}/organize", [
                'team_assignments' => [['team_number' => 1, 'player_ids' => [$goalkeeper->id, $fieldPlayer->id]]],
            ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Goleiros e jogadores de linha não podem ser misturados entre os slots.')
            ->assertJsonPath('goalkeepers_in_line_slots', [$goalkeeper->id]);
    }

    public function test_manual_organization_returns_lineup(): void
    {
        $pelada = Pelada::factory()->create(['qtd_times' => 2]);
        [$a, $b] = Player::factory()->linha()->count(2)->create();

        $this->actingAs($this->admin(), 'sanctum')
            ->postJson("/api/admin/teams/pelada/{$pelada->id}/organize", [
                'team_assignments' => [
                    ['team_number' => 1, 'player_ids' => [$a->id]],
                    ['team_number' => 2, 'player_ids' => [$b->id]],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('teams.1.team_number', 2)
            ->assertJsonPath('teams.0.players.0.nickname', $a->nickname);

        $this->getJson("/api/teams/pelada/{$pelada->id}/organized")
            ->assertOk()
            ->assertJsonCount(2, 'teams')
            ->assertJsonPath('pelada.id', $pelada->id);
    }

    public function test_login_validates_payload_and_credentials(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => 'secret123']);

        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'secret123'])->assertOk()->assertJsonPath('data.token_type', 'Bearer');
    }
}
