<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Resources\Public\LegalPageResource;
use App\Models\LegalPage;

class LegalPageController extends PublicController
{
    public function show(string $slug): LegalPageResource
    {
        abort_unless(in_array($slug, config('prachaar.legal_slugs'), true), 404);

        return new LegalPageResource(LegalPage::query()->where('slug', $slug)->firstOrFail());
    }
}
