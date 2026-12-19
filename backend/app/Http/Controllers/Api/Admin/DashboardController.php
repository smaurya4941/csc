<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\InquirySummaryResource;
use App\Models\BlogPost;
use App\Models\Inquiry;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $latest = Inquiry::query()->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get();

        return response()->json(['data' => [
            'new_inquiries' => Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count(),
            'total_inquiries' => Inquiry::query()->count(),
            // "Active" means effectively public: the service and its category are both active.
            'active_services' => Service::query()->public()->count(),
            'published_blogs' => BlogPost::query()->published()->count(),
            'latest_inquiries' => InquirySummaryResource::collection($latest)->resolve(),
        ]]);
    }
}
