<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CompanyController extends Controller
{
    /**
     * Contact details shown in the mobile app's company profile and WhatsApp buttons.
     */
    public function __invoke(): JsonResponse
    {
        $whatsapp = config('elwafa.whatsapp');

        return response()->json(['data' => [
            'name' => 'Elwafa Tour & Travel',
            'whatsapp' => $whatsapp,
            'whatsapp_url' => $this->whatsappUrl($whatsapp),
            'email' => config('elwafa.email'),
            'address' => config('elwafa.address'),
            'ppiu_license' => config('elwafa.ppiu_license'),
            'office_hours' => config('elwafa.office_hours'),
        ]]);
    }

    /**
     * Turns a local number like 0812-3456-789 into https://wa.me/628123456789.
     */
    private function whatsappUrl(?string $number): ?string
    {
        $digits = preg_replace('/^0/', '62', preg_replace('/\D+/', '', (string) $number));

        return $digits === '' ? null : "https://wa.me/{$digits}";
    }
}
