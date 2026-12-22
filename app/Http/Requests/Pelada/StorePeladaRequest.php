<?php

namespace App\Http\Requests\Pelada;

class StorePeladaRequest extends PeladaRequest
{
    protected function presence(): string
    {
        return 'required';
    }

    protected function effectiveDateAndDivision(): array
    {
        return [$this->input('date'), $this->input('division')];
    }
}
