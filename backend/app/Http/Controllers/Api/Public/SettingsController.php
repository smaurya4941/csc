<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Resources\Public\SettingsResource;
use App\Models\SiteSetting;

class SettingsController extends PublicController
{
    public function show(): SettingsResource
    {
        return new SettingsResource(SiteSetting::current() ?? abort(404));
    }
}
