<?php

namespace App\Services\Inquiries;

use App\Exceptions\InquiryConflictException;
use App\Models\Inquiry;
use App\Models\LegalPage;
use App\Models\Service;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persists guest inquiries exactly once per submission token.
 *
 * Order (per API spec): the caller has already validated payload shape; here we
 * (1) match an existing token against the original normalized fields, then
 * (2) run dynamic checks (policy version, service visibility, source page) for
 * new submissions only, and (3) insert, resolving unique-token races by reading
 * the winner back.
 */
class InquiryService
{
    /** Fields compared to decide whether a repeated token is the same submission. */
    private const IDENTITY = ['type', 'full_name', 'mobile', 'email', 'service_id', 'city', 'message', 'source_path', 'privacy_policy_version'];

    /**
     * @param  array<string, mixed>  $data  normalized, validated payload
     * @return array{0: Inquiry, 1: bool} the record and whether it was newly created
     */
    public function submit(array $data): array
    {
        if ($existing = $this->findReplay($data)) {
            return [$existing, false];
        }

        if ($data['privacy_policy_version'] !== LegalPage::privacyPolicyVersion()) {
            throw InquiryConflictException::policyChanged();
        }

        $service = $this->resolveService($data);
        $this->assertSourcePath($data, $service);

        try {
            $inquiry = $this->persist($data);
        } catch (UniqueConstraintViolationException) {
            // Another request with the same token won the race: treat as a replay.
            $winner = $this->findReplay($data);

            if ($winner) {
                return [$winner, false];
            }

            throw InquiryConflictException::submissionConflict();
        }

        return [$inquiry, true];
    }

    /** Insert inside a transaction, revalidating service visibility (shared lock where supported). */
    protected function persist(array $data): Inquiry
    {
        return DB::transaction(function () use ($data) {
            $service = $this->resolveService($data, lock: true);

            return Inquiry::query()->create([
                ...collect($data)->only(self::IDENTITY)->all(),
                'submission_token' => $data['submission_token'],
                'service_name' => $service?->name,
                'consent_at' => now(),
                'status' => Inquiry::STATUS_NEW,
                'status_changed_at' => now(),
            ]);
        });
    }

    /** Existing record for the token: same payload => replay, different => 409. */
    private function findReplay(array $data): ?Inquiry
    {
        $existing = Inquiry::query()->where('submission_token', $data['submission_token'])->first();

        if (! $existing) {
            return null;
        }

        foreach (self::IDENTITY as $field) {
            if ($existing->getAttribute($field) !== ($data[$field] ?? null)) {
                throw InquiryConflictException::submissionConflict();
            }
        }

        return $existing;
    }

    private function resolveService(array $data, bool $lock = false): ?Service
    {
        if ($data['service_id'] === null) {
            return null;
        }

        $query = Service::query()->public()->with('category');

        if ($lock) {
            $query->sharedLock();
        }

        return $query->find($data['service_id']) ?? throw ValidationException::withMessages([
            'service_id' => ['Choose an available service.'],
        ]);
    }

    private function assertSourcePath(array $data, ?Service $service): void
    {
        $expected = match ($data['type']) {
            Inquiry::TYPE_SERVICE => $service?->path(),
            Inquiry::TYPE_CALLBACK => '/',
            default => '/contact',
        };

        if ($data['source_path'] !== $expected) {
            throw ValidationException::withMessages(['source_path' => ['The source page is not valid for this inquiry.']]);
        }
    }
}
