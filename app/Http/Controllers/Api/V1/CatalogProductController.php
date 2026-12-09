<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CatalogProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCatalogBookingRequest;
use App\Models\CatalogProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Paket LA and Visa products for the mobile app, priced per pax for the group size, like the website catalog.
 */
class CatalogProductController extends Controller
{
    public function __construct(private CatalogListing $listing) {}

    /**
     * Menu data for the app: regions per catalog, the group-size tiers and the Paket LA destinations for the home screen.
     */
    public function overview(): JsonResponse
    {
        $regions = fn (string $type): array => collect(CatalogListing::REGIONS[$type])
            ->map(fn (string $name, string $slug): array => ['slug' => $slug, 'name' => $name])
            ->values()
            ->all();

        return response()->json(['data' => [
            'group_regions' => $regions('group'),
            'paket_la_regions' => $regions(CatalogProductType::PaketLa->value),
            'pax_options' => CatalogListing::PAX_TIERS,
            'max_pax' => StoreCatalogBookingRequest::MAX_PAX,
            'paket_la_destinations' => $this->listing->paketLaDestinations(),
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(CatalogProductType::class)],
            'region' => ['nullable', 'string', 'max:50'],
            'pax' => ['nullable', 'integer', 'min:1', 'max:'.StoreCatalogBookingRequest::MAX_PAX],
        ]);

        $type = CatalogProductType::from($validated['type']);

        return response()->json([
            'data' => $this->listing->handle($type, $validated['region'] ?? null, $validated['pax'] ?? null),
        ]);
    }

    public function show(Request $request, CatalogProduct $catalogProduct): JsonResponse
    {
        abort_unless($catalogProduct->is_active, 404);

        $pax = $request->integer('pax');

        return response()->json([
            'data' => $this->listing->present($catalogProduct, $pax >= 1 ? $pax : null),
        ]);
    }
}
