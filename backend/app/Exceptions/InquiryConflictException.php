<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** HTTP 409 with a machine-readable code the frontend can branch on. */
class InquiryConflictException extends Exception
{
    public const POLICY_CHANGED = 'privacy_policy_changed';

    public const SUBMISSION_CONFLICT = 'submission_conflict';

    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public static function policyChanged(): self
    {
        return new self(self::POLICY_CHANGED, 'The privacy policy has been updated. Please review it and submit again.');
    }

    public static function submissionConflict(): self
    {
        return new self(self::SUBMISSION_CONFLICT, 'This submission could not be processed. Please review your details and try again.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->errorCode], 409);
    }
}
