<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\CatalogListing;
use App\Actions\Inquiries\SubmitInquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInquiryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Quote requests from the mobile app, answered by the sales team over WhatsApp.
 */
class InquiryController extends Controller
{
    /**
     * The form's heading, destination choices and group-size shortcuts for an inquiry type.
     */
    public function options(Request $request): JsonResponse
    {
        $type = $request->validate([
            'type' => ['required', Rule::in(array_keys(StoreInquiryRequest::TITLES))],
        ])['type'];

        $destinations = $type === StoreInquiryRequest::FREE_DESTINATION_TYPE ? [] : StoreInquiryRequest::destinations($type);

        return response()->json(['data' => [
            'type' => $type,
            'title' => StoreInquiryRequest::TITLES[$type],
            'free_destination' => $type === StoreInquiryRequest::FREE_DESTINATION_TYPE,
            'destinations' => collect($destinations)
                ->map(fn (string $name, string $slug): array => ['slug' => $slug, 'name' => $name])
                ->values()
                ->all(),
            'pax_options' => CatalogListing::PAX_TIERS,
        ]]);
    }

    public function store(StoreInquiryRequest $request, SubmitInquiry $submitInquiry): JsonResponse
    {
        $submitInquiry->handle($request->validated());

        return response()->json([
            'message' => 'Terima kasih! Permintaan Anda sudah kami terima dan akan segera kami hubungi via WhatsApp.',
        ], Response::HTTP_CREATED);
    }
}
