<?php

namespace App\Http\Requests\Pelada;

class UpdatePeladaRequest extends PeladaRequest
{
    protected function presence(): string
    {
        return 'sometimes';
    }

    protected function effectiveDateAndDivision(): array
    {
        if (! $this->has('date') && ! $this->has('division')) {
            return [null, null];
        }

        $pelada = $this->route('pelada');

        return [$this->input('date', $pelada->date), $this->input('division', $pelada->division)];
    }
}
