<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\StoreInquiryRequest;
use App\Services\Inquiries\InquiryService;
use Illuminate\Http\JsonResponse;

class InquiryController extends PublicController
{
    /** Never echoes submitted values or record identifiers. */
    public function store(StoreInquiryRequest $request, InquiryService $inquiries): JsonResponse
    {
        [, $created] = $inquiries->submit($request->inquiryData());

        return response()->json(
            ['message' => 'Thank you. We will contact you shortly.'],
            $created ? 201 : 200,
        );
    }
}
