<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\CatalogListing;
use App\Actions\Inquiries\SubmitInquiry;
use App\Http\Requests\StoreInquiryRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    private const PAX = CatalogListing::PAX_TIERS;

    private const TITLES = StoreInquiryRequest::TITLES;

    public function show(Request $request): Response
    {
        $type = $request->route('type');
        $slug = $request->route('slug');
        $destination = null;

        if ($type !== 'request-group') {
            $destination = StoreInquiryRequest::destinations($type)[$slug] ?? abort(404);
        }

        return Inertia::render('Inquiry/Create', [
            'type' => $type,
            'destination' => $destination,
            'title' => self::TITLES[$type],
            'paxOptions' => self::PAX,
        ]);
    }

    public function store(StoreInquiryRequest $request, SubmitInquiry $submitInquiry): RedirectResponse
    {
        $submitInquiry->handle($request->validated());

        return back();
    }
}
