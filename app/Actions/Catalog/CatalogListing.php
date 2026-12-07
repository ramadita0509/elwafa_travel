<?php

namespace App\Actions\Catalog;

use App\Enums\CatalogProductType;
use App\Models\CatalogProduct;
use Illuminate\Support\Facades\Storage;

/**
 * Lists Tiket Group, Paket LA and Visa products for a group size.
 * Prices are per pax and drop as the group grows.
 */
class CatalogListing
{
    /** @var list<int> */
    public const array PAX_TIERS = [5, 10, 30, 50, 100];

    /** @var array<int, float> */
    private const array TIER_DISCOUNTS = [5 => 1.0, 10 => 0.97, 30 => 0.94, 50 => 0.92, 100 => 0.9];

    /** @var array<string, array<string, string>> */
    public const array REGIONS = [
        'group' => ['asia' => 'Asia', 'afrika' => 'Afrika', 'umroh' => 'Tiket Umroh'],
        'paket-la' => ['mesir' => 'Mesir', 'turki' => 'Turki', 'abu-dhabi-dubai' => 'Abu Dhabi - Dubai', 'doha' => 'Doha', 'asia' => 'Asia'],
    ];

    /** @var array<string, string> */
    private const array STOCK_PHOTOS = [
        'umroh' => '/images/umroh/makkah.jpg',
        'group:asia' => '/images/destinations/kuala-lumpur.jpg',
    ];

    /**
     * Active products a group of the given size can book, priced per pax for that size.
     *
     * @return list<array<string, mixed>>
     */
    public function handle(CatalogProductType $type, ?string $region = null, ?int $pax = null): array
    {
        return CatalogProduct::query()
            ->active()
            ->where('type', $type)
            ->when($region !== null, fn ($query) => $query->where('region', $region))
            ->when($pax !== null, fn ($query) => $query->where('min_pax', '<=', $pax))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CatalogProduct $product): array => $this->present($product, $pax))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function present(CatalogProduct $product, ?int $pax = null): array
    {
        $tier = $this->tierFor($pax ?? $product->min_pax);

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'type' => $product->type->value,
            'region' => $product->region,
            'region_name' => self::REGIONS[$product->type->value][$product->region] ?? str($product->region)->headline()->value(),
            'title' => $product->title,
            'subtitle' => $product->subtitle,
            'badge' => $product->badge,
            'image_url' => $this->imageUrl($product),
            'itinerary' => $product->itinerary ?? [],
            'meta' => $product->highlights ?? [],
            'includes' => $product->includes ?? [],
            'description' => $product->description,
            'min_pax' => $product->min_pax,
            'price_per_pax' => $this->priceFor($product, $tier),
            'original_price' => $product->original_price,
            'processing_days' => $product->processing_days,
            'estimated_finish' => $product->processing_days === null ? null : today()->addDays($product->processing_days)->translatedFormat('j F Y'),
            'validity' => $product->validity,
            'visa_kind' => $product->visa_kind,
            'needs_appointment' => $product->needs_appointment,
            'needs_physical_passport' => $product->needs_physical_passport,
            'faqs' => $product->faqs ?? [],
            'price_tier' => $tier,
            'tier_prices' => collect(self::PAX_TIERS)
                ->filter(fn (int $paxTier): bool => $paxTier >= $this->tierFor($product->min_pax))
                ->map(fn (int $paxTier): array => ['pax' => $paxTier, 'price' => $this->priceFor($product, $paxTier)])
                ->values()
                ->all(),
        ];
    }

    /**
     * Paket LA destinations for the home page, each with its cheapest package.
     *
     * @return list<array{slug: string, name: string, package_count: int, starting_price: int, image_url: string|null}>
     */
    public function paketLaDestinations(): array
    {
        $packages = collect($this->handle(CatalogProductType::PaketLa));

        return collect(self::REGIONS['paket-la'])
            ->map(fn (string $name, string $slug): array => [
                'slug' => $slug,
                'name' => $name,
                'package_count' => $packages->where('region', $slug)->count(),
                'starting_price' => (int) $packages->where('region', $slug)->min('price_per_pax'),
                'image_url' => $packages->where('region', $slug)->pluck('image_url')->filter()->first(),
            ])
            ->filter(fn (array $destination): bool => $destination['package_count'] > 0)
            ->values()
            ->all();
    }

    /**
     * The uploaded photo, or a stock photo of the destination.
     */
    public function imageUrl(CatalogProduct $product): ?string
    {
        if ($product->image_path !== null) {
            return Storage::disk('public')->url($product->image_path);
        }

        $stockPhoto = self::STOCK_PHOTOS["{$product->type->value}:{$product->region}"] ?? self::STOCK_PHOTOS[$product->region] ?? null;

        return $stockPhoto ?? (is_file(public_path("images/destinations/{$product->region}.jpg")) ? "/images/destinations/{$product->region}.jpg" : null);
    }

    private function tierFor(int $pax): int
    {
        return collect(self::PAX_TIERS)->filter(fn (int $tier): bool => $tier <= $pax)->last() ?? self::PAX_TIERS[0];
    }

    /**
     * The per-pax price for a group of the given size.
     */
    public function pricePerPax(CatalogProduct $product, int $pax): int
    {
        return $this->priceFor($product, $this->tierFor($pax));
    }

    private function priceFor(CatalogProduct $product, int $tier): int
    {
        return (int) round($product->price_per_pax * self::TIER_DISCOUNTS[$tier], -3);
    }
}
