<?php

namespace App\Http\Requests\Public;

use App\Models\Inquiry;
use App\Rules\NoIdentityNumbers;
use App\Support\PublicPath;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInquiryRequest extends FormRequest
{
    /** Every accepted key; anything else (including uploads) is rejected. */
    private const ALLOWED = [
        'submission_token', 'type', 'full_name', 'mobile', 'email', 'service_id', 'city',
        'message', 'source_path', 'consent', 'privacy_policy_version', 'website',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $needsService = in_array($this->input('type'), [Inquiry::TYPE_SERVICE, Inquiry::TYPE_CALLBACK], true);

        return [
            'submission_token' => ['required', 'string', 'uuid'],
            'type' => ['required', 'string', Rule::in(Inquiry::TYPES)],
            'full_name' => ['required', 'string', 'min:2', 'max:100', new NoIdentityNumbers],
            'mobile' => ['required', 'string', 'regex:/^(?:\+91 ?)?[6-9]\d{9}$/'],
            'email' => ['nullable', 'string', 'email', 'max:254', new NoIdentityNumbers],
            'service_id' => [$needsService ? 'required' : 'nullable', 'integer', 'min:1'],
            'city' => ['nullable', 'string', 'max:100', new NoIdentityNumbers],
            'message' => [$this->input('type') === Inquiry::TYPE_GENERAL ? 'required' : 'nullable', 'string', 'max:1000', new NoIdentityNumbers],
            'source_path' => ['required', 'string', 'max:360', function (string $attribute, mixed $value, Closure $fail) {
                if (is_string($value) && PublicPath::normalize($value) === null) {
                    $fail('The source page is not valid.');
                }
            }],
            'consent' => ['required', 'boolean', function (string $attribute, mixed $value, Closure $fail) {
                if ($value !== true) {
                    $fail('Please accept the privacy policy.');
                }
            }],
            'privacy_policy_version' => ['required', 'integer', 'min:1'],
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'consent.required' => 'Please accept the privacy policy.',
            'consent.boolean' => 'Please accept the privacy policy.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // A populated honeypot gets a generic response that does not reveal the trap.
            if (! empty($this->input('website'))) {
                throw new HttpResponseException(response()->json(
                    ['message' => 'Please check your details and try again.'], 422
                ));
            }

            foreach (array_diff(array_keys($this->all()), self::ALLOWED) as $key) {
                $validator->errors()->add((string) $key, 'This field is not accepted.');
            }
        });
    }

    /**
     * Normalized values for storage and replay comparison.
     *
     * @return array<string, mixed>
     */
    public function inquiryData(): array
    {
        $data = $this->validated();

        return [
            'submission_token' => strtolower($data['submission_token']),
            'type' => $data['type'],
            'full_name' => $data['full_name'],
            'mobile' => '+91'.substr(preg_replace('/\D/', '', $data['mobile']), -10),
            'email' => $data['email'] ?? null,
            'service_id' => isset($data['service_id']) ? (int) $data['service_id'] : null,
            'city' => $data['city'] ?? null,
            'message' => $data['message'] ?? null,
            'source_path' => PublicPath::normalize($data['source_path']),
            'privacy_policy_version' => (int) $data['privacy_policy_version'],
        ];
    }
}
