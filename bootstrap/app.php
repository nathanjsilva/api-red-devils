<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureChampionshipsEnabled;
use App\Models;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$isApiRequest = fn (Request $request): bool => $request->expectsJson() || $request->is('api/*');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'championships.enabled' => EnsureChampionshipsEnabled::class,
        ]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureChampionshipsEnabled::class);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($isApiRequest) {
        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'message' => 'Os dados enviados são inválidos.',
                'error' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return response()->json([
                'message' => 'Não autenticado.',
                'error' => $e->getMessage(),
            ], 401);
        });

        // Route model binding / findOrFail: 404 com mensagem em português por model.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApiRequest) {
            $missing = $e->getPrevious();
            if (! $missing instanceof ModelNotFoundException || ! $isApiRequest($request)) {
                return null;
            }

            $message = match ($missing->getModel()) {
                Models\Player::class => 'Jogador não encontrado.',
                Models\Pelada::class => 'Pelada não encontrada.',
                Models\MatchPlayer::class => 'Registro não encontrado.',
                Models\Championship::class => 'Campeonato não encontrado.',
                Models\ChampionshipTeam::class => 'Equipe não encontrada.',
                Models\ChampionshipPlayer::class => 'Participante não encontrado.',
                Models\ChampionshipMatch::class => 'Partida não encontrada.',
                Models\ChampionshipMatchEvent::class => 'Evento não encontrado.',
                Models\ChampionshipAwardCategory::class => 'Categoria não encontrada.',
                Models\ChampionshipVoter::class => 'Votante não encontrado.',
                Models\User::class => 'Usuário não encontrado.',
                default => 'Recurso não encontrado.',
            };

            return response()->json(['message' => $message, 'error' => $message], 404);
        });

        $exceptions->render(function (\Throwable $e, Request $request) use ($isApiRequest) {
            if (! $isApiRequest($request)) {
                return null;
            }

            $statusCode = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $isServerError = $statusCode >= 500;
            $message = $isServerError
                ? 'Ocorreu um erro interno no servidor.'
                : ($e->getMessage() ?: 'Erro na requisição.');

            return response()->json([
                'message' => $message,
                // 5xx nunca expõe detalhes internos (driver, SQL, filesystem) fora do modo debug.
                'error' => $isServerError && ! config('app.debug') ? $message : $e->getMessage(),
            ], $statusCode);
        });
    })->create();
