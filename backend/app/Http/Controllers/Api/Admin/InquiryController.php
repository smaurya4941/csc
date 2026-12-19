<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\StoreInquiryNoteRequest;
use App\Http\Requests\Admin\UpdateInquiryStatusRequest;
use App\Http\Resources\Admin\InquiryDetailResource;
use App\Http\Resources\Admin\InquiryNoteResource;
use App\Http\Resources\Admin\InquirySummaryResource;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InquiryController extends AdminController
{
    private const ZONE = 'Asia/Kolkata';

    public function index(ListRequest $request): JsonResponse
    {
        $from = $request->validated('date_from');
        $to = $request->validated('date_to');

        $page = Inquiry::query()
            ->when($request->term(), fn ($q, $term) => $this->search($q, $term))
            ->when($request->validated('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->validated('service_id'), fn ($q, $id) => $q->where('service_id', $id))
            ->when($from, fn ($q) => $q->where('created_at', '>=', CarbonImmutable::parse($from, self::ZONE)->startOfDay()->utc()))
            ->when($to, fn ($q) => $q->where('created_at', '<', CarbonImmutable::parse($to, self::ZONE)->addDay()->startOfDay()->utc()))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($request->perPage(), page: $request->page());

        return $this->collection($page, InquirySummaryResource::class);
    }

    public function show(Inquiry $inquiry): JsonResponse
    {
        return $this->item(new InquiryDetailResource($inquiry));
    }

    public function updateStatus(UpdateInquiryStatusRequest $request, Inquiry $inquiry): JsonResponse
    {
        $target = $request->validated('status');

        $conflict = DB::transaction(function () use ($inquiry, $target) {
            $locked = Inquiry::query()->whereKey($inquiry->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === $target) {
                return null; // Repeating the current status is harmless.
            }

            if (! in_array($target, Inquiry::TRANSITIONS[$locked->status] ?? [], true)) {
                return $this->conflict("An inquiry cannot move from {$locked->status} to {$target}.", 'invalid_status_transition');
            }

            $locked->forceFill(['status' => $target, 'status_changed_at' => now()])->save();

            return null;
        });

        return $conflict ?? $this->item(new InquiryDetailResource($inquiry->refresh()));
    }

    public function notes(Request $request, Inquiry $inquiry): JsonResponse
    {
        $page = $inquiry->notes()->with('author')->orderBy('created_at')->orderBy('id')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 20))), page: max(1, (int) $request->query('page', 1)));

        return $this->collection($page, InquiryNoteResource::class);
    }

    public function storeNote(StoreInquiryNoteRequest $request, Inquiry $inquiry): JsonResponse
    {
        $user = $request->user();

        $note = InquiryNote::query()->create([
            'inquiry_id' => $inquiry->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'body' => trim($request->validated('body')),
        ]);

        return $this->item(new InquiryNoteResource($note->load('author')), 201);
    }

    /** Case-insensitive name substring, or mobile (exact when a full number, else digit fragment). */
    private function search($query, string $term)
    {
        $digits = preg_replace('/[\s\-()]/', '', $term);
        $query->where(function ($w) use ($term, $digits) {
            $w->whereRaw("lower(full_name) like ? escape '!'", [mb_strtolower($this->like($term))]);

            if (preg_match('/^(?:\+?91)?([6-9]\d{9})$/', $digits, $m)) {
                $w->orWhere('mobile', '+91'.$m[1]);
            } elseif (preg_match('/^\+?\d{3,}$/', $digits)) {
                $w->orWhereRaw("mobile like ? escape '!'", [$this->like($digits)]);
            }
        });

        return $query;
    }
}
