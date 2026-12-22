<?php

use App\Http\Controllers\Admin\ChampionshipController as AdminChampionshipController;
use App\Http\Controllers\Admin\ChampionshipMatchController as AdminChampionshipMatchController;
use App\Http\Controllers\Admin\ChampionshipRegistrationController as AdminChampionshipRegistrationController;
use App\Http\Controllers\Admin\ChampionshipTeamController as AdminChampionshipTeamController;
use App\Http\Controllers\Admin\ChampionshipUserController as AdminChampionshipUserController;
use App\Http\Controllers\Admin\ChampionshipVoterController as AdminChampionshipVoterController;
use App\Http\Controllers\Admin\MatchPlayerController as AdminMatchPlayerController;
use App\Http\Controllers\Admin\PeladaController as AdminPeladaController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChampionshipController;
use App\Http\Controllers\ChampionshipVoterController;
use App\Http\Controllers\PeladaController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas públicas
|--------------------------------------------------------------------------
| Parâmetros usam route model binding; o 404 em pt-BR é resolvido em
| bootstrap/app.php. As URLs são o contrato com o frontend.
*/

Route::post('/login', [AuthController::class, 'login']);

Route::get('/players', [PlayerController::class, 'index']);
Route::get('/players/{player}', [PlayerController::class, 'show']);

Route::get('/peladas', [PeladaController::class, 'index']);
Route::get('/peladas/date/{date}', [PeladaController::class, 'byDate']);
Route::get('/peladas/{pelada}', [PeladaController::class, 'show']);

Route::prefix('teams/pelada/{pelada}')->group(function () {
    Route::get('fields', [TeamController::class, 'getTeamFields']);
    Route::get('players-with-statistics', [TeamController::class, 'getPeladaPlayersWithStatistics']);
    Route::get('players', [TeamController::class, 'getPeladaPlayers']);
    Route::get('organized', [TeamController::class, 'getPeladaTeams']);
});

Route::prefix('statistics')->controller(StatisticsController::class)->group(function () {
    Route::get('player/{player}/pelada/{pelada}', 'playerInPelada');
    Route::get('player/{player}/total', 'playerTotalStatistics');
    Route::get('players/overview', 'playersOverview');
    Route::get('players/compare', 'comparePlayers');
    Route::get('players/{player}', 'playerStatistics');
    Route::get('rankings/wins', 'winsRanking');
    Route::get('rankings/goals', 'goalsRanking');
    Route::get('rankings/assists', 'assistsRanking');
    Route::get('rankings/goal-participation', 'goalParticipationRanking');
    Route::get('rankings/goal-participations', 'goalParticipationsRanking');
    Route::get('rankings/win-rate', 'winRateRanking');
    Route::get('rankings/appearances', 'appearancesRanking');
    Route::get('rankings/top-scorer-frequency', 'topScorerFrequencyRanking');
    Route::get('rankings/top-assister-frequency', 'topAssisterFrequencyRanking');
    Route::get('rankings/goalkeepers', 'goalkeepersRanking');
    Route::get('goalkeepers', 'goalkeepers');
    Route::get('goalkeepers/{player}', 'goalkeeperStatistics');
    Route::get('pelada/{pelada}', 'peladaStatistics');
    Route::get('matches/{pelada}', 'matchStatistics');
    Route::get('dashboard', 'dashboard');
    Route::get('evolution', 'evolution');
    Route::get('peladas-per-month', 'peladasPerMonth');
    Route::get('recent-form', 'recentForm');
});

Route::middleware('championships.enabled')->group(function () {
    Route::get('/championships', [ChampionshipController::class, 'index']);
    Route::get('/championships/{championship}', [ChampionshipController::class, 'show']);
    Route::get('/championships/{championship}/awards', [ChampionshipController::class, 'awards']);
    Route::get('/championships/{championship}/statistics', [ChampionshipController::class, 'statistics']);
    Route::get('/championships/{championship}/rankings', [ChampionshipController::class, 'rankings']);
    Route::get('/championship-teams/{team}/crest', [ChampionshipController::class, 'showCrest']);
    Route::middleware('auth:sanctum')->post('/championship-awards/{category}/votes', [ChampionshipController::class, 'vote']);

    Route::get('/championships/{championship}/voting/players', [ChampionshipVoterController::class, 'players']);
    Route::post('/championships/{championship}/voting/voters', [ChampionshipVoterController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/championships/{championship}/voting/session', [ChampionshipVoterController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/championships/{championship}/voting/session', [ChampionshipVoterController::class, 'status']);
    Route::delete('/championships/{championship}/voting/session', [ChampionshipVoterController::class, 'logout']);
    Route::post('/championship-votes/{category}', [ChampionshipVoterController::class, 'vote'])->middleware('throttle:30,1');
});

/*
|--------------------------------------------------------------------------
| Rotas administrativas (auth:sanctum + admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('players', [AdminPlayerController::class, 'store']);
    Route::put('players/{player}', [AdminPlayerController::class, 'update']);
    Route::delete('players/{player}', [AdminPlayerController::class, 'destroy']);

    Route::post('peladas', [AdminPeladaController::class, 'store']);
    Route::put('peladas/{pelada}', [AdminPeladaController::class, 'update']);
    Route::delete('peladas/{pelada}', [AdminPeladaController::class, 'destroy']);

    Route::post('teams/pelada/{pelada}/organize', [AdminTeamController::class, 'organizeManual']);
    Route::post('peladas/{pelada}/organize-teams', [AdminTeamController::class, 'organizeAutomatic']);

    Route::post('match-players', [AdminMatchPlayerController::class, 'store']);
    Route::put('match-players/{matchPlayer}', [AdminMatchPlayerController::class, 'update']);
    Route::delete('match-players/{matchPlayer}', [AdminMatchPlayerController::class, 'destroy']);
    Route::put('peladas/{pelada}/players/{player}/statistics', [AdminMatchPlayerController::class, 'upsertByPlayerAndPelada']);
});

Route::middleware(['championships.enabled', 'auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::post('championships', [AdminChampionshipController::class, 'store']);
    Route::post('championships/{championship}/start', [AdminChampionshipController::class, 'start']);
    Route::post('championships/{championship}/fixtures', [AdminChampionshipController::class, 'generateFixtures']);
    Route::post('championships/{championship}/playoffs', [AdminChampionshipController::class, 'generatePlayoffs']);
    Route::post('championships/{championship}/odds', [AdminChampionshipController::class, 'calculateChampionshipOdds']);
    Route::post('championships/{championship}/standings/tie-breaker', [AdminChampionshipController::class, 'resolveTie']);
    Route::put('championships/{championship}/awards/voting-state', [AdminChampionshipController::class, 'endVoting']);
    Route::post('championships/{championship}/awards/publish', [AdminChampionshipController::class, 'publishAwards']);

    Route::post('championships/{championship}/players', [AdminChampionshipRegistrationController::class, 'registerPlayer']);
    Route::post('championships/{championship}/assignments', [AdminChampionshipRegistrationController::class, 'assignPlayers']);

    Route::put('championship-teams/{team}', [AdminChampionshipTeamController::class, 'update']);
    Route::post('championship-teams/{team}/crest', [AdminChampionshipTeamController::class, 'uploadCrest']);
    Route::delete('championship-teams/{team}/crest', [AdminChampionshipTeamController::class, 'removeCrest']);

    Route::put('championship-matches/{match}', [AdminChampionshipMatchController::class, 'update']);
    Route::post('championship-matches/{match}/events', [AdminChampionshipMatchController::class, 'addEvent']);
    Route::post('championship-matches/{match}/participation', [AdminChampionshipMatchController::class, 'setParticipation']);
    Route::post('championship-matches/{match}/odds', [AdminChampionshipMatchController::class, 'calculateOdds']);
    Route::put('championship-events/{event}', [AdminChampionshipMatchController::class, 'updateEvent']);
    Route::delete('championship-events/{event}', [AdminChampionshipMatchController::class, 'deleteEvent']);

    Route::get('championship-users', [AdminChampionshipUserController::class, 'index']);
    Route::put('championship-users/{user}/player', [AdminChampionshipUserController::class, 'linkPlayer']);

    Route::get('championships/{championship}/voters', [AdminChampionshipVoterController::class, 'index']);
    Route::put('championship-voters/{voter}/player', [AdminChampionshipVoterController::class, 'updatePlayer']);
    Route::put('championship-voters/{voter}/pin', [AdminChampionshipVoterController::class, 'resetPin']);
});
