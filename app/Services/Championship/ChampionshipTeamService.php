<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\ChampionshipTeam;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Nome e brasão das equipes do campeonato. */
class ChampionshipTeamService
{
    private const CREST_DISK = 'public';

    private const CREST_DIRECTORY = 'championship-crests';

    public function __construct(private readonly ChampionshipAuditService $audit) {}

    public function rename(ChampionshipTeam $team, string $name): ChampionshipTeam
    {
        BusinessRuleException::when(! $team->championship->isDraft(), 'Times só podem ser alterados antes do início.');

        $team->update(['name' => $name]);
        $this->audit->record($team->championship_id, 'team.updated', $team, ['name' => $name]);

        return $team->fresh();
    }

    public function replaceCrest(ChampionshipTeam $team, UploadedFile $crest): ChampionshipTeam
    {
        BusinessRuleException::when($team->championship->isFinished(), 'O campeonato já foi encerrado.');

        $this->deleteCrestFile($team);
        $team->update(['crest_path' => $crest->store(self::CREST_DIRECTORY, self::CREST_DISK)]);
        $this->audit->record($team->championship_id, 'team.crest.updated', $team);

        return $team->fresh();
    }

    public function removeCrest(ChampionshipTeam $team): ChampionshipTeam
    {
        $this->deleteCrestFile($team);
        $team->update(['crest_path' => null]);
        $this->audit->record($team->championship_id, 'team.crest.removed', $team);

        return $team->fresh();
    }

    public function crestExists(ChampionshipTeam $team): bool
    {
        return $team->crest_path && Storage::disk(self::CREST_DISK)->exists($team->crest_path);
    }

    private function deleteCrestFile(ChampionshipTeam $team): void
    {
        if ($team->crest_path) {
            Storage::disk(self::CREST_DISK)->delete($team->crest_path);
        }
    }
}
