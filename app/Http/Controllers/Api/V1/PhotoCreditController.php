<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use Illuminate\Http\JsonResponse;

class PhotoCreditController extends Controller
{
    /**
     * Attribution for the destination photos the app shows, as their licenses (e.g. CC BY) require.
     */
    public function __invoke(): JsonResponse
    {
        $credits = Airport::query()
            ->whereNotNull('photo_path')
            ->whereNotNull('photo_credit')
            ->orderBy('city')
            ->get()
            ->map(fn (Airport $airport): array => [
                'code' => $airport->code,
                'city' => $airport->city,
                'credit' => $airport->photo_credit,
                'source_url' => $airport->photo_source_url,
            ]);

        return response()->json(['data' => $credits]);
    }
}
