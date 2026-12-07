<?php

namespace App\Http\Controllers\Printing;

use App\Enums\Ability;
use App\Services\StoreSettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PrintCalibrationController
{
    public function __invoke(StoreSettingsService $settingsService): View
    {
        Gate::authorize(Ability::ManageStoreSettings->value);

        return view('printing.calibration', ['settings' => $settingsService->current()]);
    }
}
