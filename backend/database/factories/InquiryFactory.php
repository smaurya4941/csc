<?php

namespace Database\Factories;

use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Inquiry> */
class InquiryFactory extends Factory
{
    protected $model = Inquiry::class;

    public function definition(): array
    {
        return [
            'submission_token' => (string) Str::uuid(),
            'type' => Inquiry::TYPE_GENERAL,
            'full_name' => 'Sample Person',
            'mobile' => '+919876543210',
            'message' => 'Dummy message.',
            'source_path' => '/contact',
            'consent_at' => now(),
            'privacy_policy_version' => 1,
            'status' => Inquiry::STATUS_NEW,
            'status_changed_at' => now(),
        ];
    }
}
