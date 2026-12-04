<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\PopularDestinations;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DestinationController extends Controller
{
    public function __invoke(PopularDestinations $popularDestinations): JsonResponse
    {
        return response()->json(['data' => $popularDestinations->handle()]);
    }
}
