<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Resources\Admin\SettingsResource;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SettingsController extends AdminController
{
    public function show(): JsonResponse
    {
        return $this->item(new SettingsResource(SiteSetting::current() ?? abort(404)));
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $settings = SiteSetting::query()->whereKey(SiteSetting::SINGLETON_ID)->lockForUpdate()->firstOrFail();
            $data = $request->validated();

            // Page SEO is merged per page; every other array replaces its stored value.
            if (isset($data['page_seo'])) {
                $merged = $settings->page_seo ?? [];
                foreach ($data['page_seo'] as $page => $seo) {
                    $merged[$page] = ['title' => $seo['title'] ?? null, 'description' => $seo['description'] ?? null];
                }
                $data['page_seo'] = $merged;
            }

            foreach (['phones', 'social_links', 'hero_trust_items', 'home_steps', 'statistics', 'testimonials', 'about_values', 'team', 'credentials'] as $list) {
                if (isset($data[$list])) {
                    $data[$list] = array_values($data[$list]);
                }
            }

            $settings->update($data);
        });

        return $this->item(new SettingsResource(SiteSetting::current()));
    }
}
