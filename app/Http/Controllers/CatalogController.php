<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CatalogProductType;
use App\Http\Requests\StoreCatalogBookingRequest;
use App\Models\CatalogProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tiket Group, Paket LA and Visa listings, filterable by region and group size.
 */
class CatalogController extends Controller
{
    public function __construct(private CatalogListing $listing) {}

    public function paketLa(Request $request, ?string $slug = null): Response
    {
        return $this->render($request, CatalogProductType::PaketLa, 'Land arrangement lengkap: hotel, transportasi, guide, dan tiket wisata.', $slug);
    }

    public function visa(Request $request): Response
    {
        return $this->render($request, CatalogProductType::Visa, 'Pengurusan visa rombongan: kami bantu cek dokumen sampai visa terbit.', null);
    }

    public function show(CatalogProduct $catalogProduct): Response
    {
        abort_unless($catalogProduct->is_active, 404);

        return Inertia::render('Catalog/Show', [
            'product' => $this->listing->present($catalogProduct),
            'typeLabel' => $catalogProduct->type->getLabel(),
        ]);
    }

    private function render(Request $request, CatalogProductType $type, string $description, ?string $slug): Response
    {
        $regions = CatalogListing::REGIONS[$type->value] ?? [];
        abort_if($slug !== null && ! isset($regions[$slug]), 404);

        $pax = $request->integer('pax');
        $pax = $pax >= 1 && $pax <= StoreCatalogBookingRequest::MAX_PAX ? $pax : null;

        return Inertia::render('Catalog/Index', [
            'type' => $type->value,
            'title' => $slug === null ? $type->getLabel() : "{$type->getLabel()} {$regions[$slug]}",
            'description' => $description,
            'regions' => collect($regions)->map(fn (string $name, string $key): array => ['slug' => $key, 'name' => $name])->values(),
            'region' => $slug,
            'pax' => $pax,
            'paxOptions' => CatalogListing::PAX_TIERS,
            'items' => $this->listing->handle($type, $slug, $pax),
        ]);
    }
}
