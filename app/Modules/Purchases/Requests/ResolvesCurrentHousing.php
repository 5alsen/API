<?php

namespace App\Modules\Purchases\Requests;

use App\Modules\Housing\Services\CurrentHousing;

trait ResolvesCurrentHousing
{
    protected function currentHousingId(): int
    {
        return app(CurrentHousing::class)->membership($this->user())->housing_id;
    }
}
