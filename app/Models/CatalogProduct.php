<?php

namespace App\Models;

use App\Enums\CatalogProductType;
use Database\Factories\CatalogProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A Paket LA or Visa product sold per pax to a group.
 */
class CatalogProduct extends Model
{
    /** @use HasFactory<CatalogProductFactory> */
    use HasFactory;

    /**
     * The visa kinds an admin can choose from.
     *
     * @var list<string>
     */
    public const array VISA_KINDS = ['Visa kertas/stiker', 'Visa elektronik'];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'region',
        'slug',
        'title',
        'subtitle',
        'badge',
        'image_path',
        'itinerary',
        'highlights',
        'includes',
        'description',
        'min_pax',
        'price_per_pax',
        'original_price',
        'processing_days',
        'validity',
        'visa_kind',
        'needs_appointment',
        'needs_physical_passport',
        'faqs',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CatalogProductType::class,
            'highlights' => 'array',
            'includes' => 'array',
            'min_pax' => 'integer',
            'price_per_pax' => 'integer',
            'original_price' => 'integer',
            'processing_days' => 'integer',
            'needs_appointment' => 'boolean',
            'needs_physical_passport' => 'boolean',
            'faqs' => 'array',
            'itinerary' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CatalogProduct $product): void {
            if (blank($product->slug)) {
                $base = str($product->title)->slug()->value();
                $slug = $base;
                $suffix = 2;

                while (static::query()->where('slug', $slug)->whereKeyNot($product->getKey())->exists()) {
                    $slug = "{$base}-{$suffix}";
                    $suffix++;
                }

                $product->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<CatalogProduct>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
