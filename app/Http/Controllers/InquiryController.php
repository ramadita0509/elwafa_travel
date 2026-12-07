<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CatalogProductType;
use App\Mail\InquiryReceived;
use App\Models\CatalogProduct;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    private const PAX = CatalogListing::PAX_TIERS;

    private const TITLES = [
        'group' => 'Tiket Group',
        'paket-la' => 'Paket LA',
        'visa' => 'Visa',
        'request-group' => 'Request Ticket Group',
    ];

    public function show(Request $request): Response
    {
        $type = $request->route('type');
        $slug = $request->route('slug');
        $destination = null;

        if ($type !== 'request-group') {
            $destination = self::destinations($type)[$slug] ?? abort(404);
        }

        return Inertia::render('Inquiry/Create', [
            'type' => $type,
            'destination' => $destination,
            'title' => self::TITLES[$type],
            'paxOptions' => self::PAX,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TITLES))],
            'destination' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'pax' => ['required', 'integer', 'min:1', 'max:1000'],
            'travel_date' => ['nullable', 'date', 'after_or_equal:today'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'destination.required' => 'Tujuan wajib diisi.',
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.min' => 'Nomor WhatsApp minimal 9 digit.',
            'email.email' => 'Format email tidak valid.',
            'pax.required' => 'Jumlah pax wajib diisi.',
            'pax.integer' => 'Jumlah pax harus berupa angka.',
            'pax.min' => 'Jumlah pax minimal 1.',
            'pax.max' => 'Jumlah pax maksimal 1000. Untuk jumlah lebih besar, tulis di catatan.',
            'travel_date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
        ]);

        // Untuk Group / Paket LA, tujuan harus dari daftar resmi.
        if ($data['type'] !== 'request-group') {
            abort_unless(
                in_array($data['destination'], self::destinations($data['type']), true),
                422
            );
        }

        $inquiry = Inquiry::create($data);

        if ($to = config('mail.inquiry_to')) {
            Mail::to($to)->send(new InquiryReceived($inquiry));
        }

        return back();
    }

    /**
     * Destinations a Group, Paket LA or Visa inquiry may name, keyed by slug.
     *
     * @return array<string, string>
     */
    private static function destinations(string $type): array
    {
        if ($type === CatalogProductType::Visa->value) {
            return CatalogProduct::query()->active()->where('type', CatalogProductType::Visa)
                ->pluck('title', 'region')
                ->all();
        }

        return CatalogListing::REGIONS[$type] ?? [];
    }
}
