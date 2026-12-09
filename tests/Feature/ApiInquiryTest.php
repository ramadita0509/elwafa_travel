<?php

namespace Tests\Feature;

use App\Enums\CatalogProductType;
use App\Mail\InquiryReceived;
use App\Models\CatalogProduct;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApiInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_options_list_the_destinations_a_visa_inquiry_may_name(): void
    {
        CatalogProduct::factory()->create(['type' => CatalogProductType::Visa, 'region' => 'jepang', 'title' => 'Visa Jepang']);
        CatalogProduct::factory()->inactive()->create(['type' => CatalogProductType::Visa, 'region' => 'korea-selatan']);

        $this->getJson('/api/v1/inquiries/options?type=visa')
            ->assertOk()
            ->assertJsonPath('data.title', 'Visa')
            ->assertJsonPath('data.free_destination', false)
            ->assertJsonPath('data.destinations', [['slug' => 'jepang', 'name' => 'Visa Jepang']])
            ->assertJsonPath('data.pax_options', [5, 10, 30, 50, 100]);
    }

    public function test_a_request_group_inquiry_takes_any_destination(): void
    {
        $this->getJson('/api/v1/inquiries/options?type=request-group')
            ->assertOk()
            ->assertJsonPath('data.free_destination', true)
            ->assertJsonPath('data.destinations', []);
    }

    public function test_an_inquiry_is_stored_and_emailed_to_sales(): void
    {
        Mail::fake();
        config(['mail.inquiry_to' => 'sales@elwafa.test']);

        $this->postJson('/api/v1/inquiries', [
            'type' => 'paket-la',
            'destination' => 'Mesir',
            'name' => 'Siti Aminah',
            'phone' => '081234567890',
            'pax' => 30,
        ])->assertCreated();

        $inquiry = Inquiry::sole();
        $this->assertSame('Mesir', $inquiry->destination);
        $this->assertSame(30, (int) $inquiry->pax);
        Mail::assertSent(InquiryReceived::class, fn (InquiryReceived $mail): bool => $mail->hasTo('sales@elwafa.test') && $mail->inquiry->is($inquiry));
    }

    public function test_an_inquiry_for_an_unlisted_destination_is_refused_with_422(): void
    {
        $this->postJson('/api/v1/inquiries', [
            'type' => 'paket-la',
            'destination' => 'Antartika',
            'name' => 'Siti Aminah',
            'phone' => '081234567890',
            'pax' => 30,
        ])->assertUnprocessable()->assertJsonValidationErrors(['destination' => 'Tujuan tidak tersedia. Pilih dari daftar.']);

        $this->assertDatabaseEmpty('inquiries');
    }

    public function test_an_empty_inquiry_lists_the_required_fields(): void
    {
        $this->postJson('/api/v1/inquiries', ['type' => 'request-group'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'destination' => 'Tujuan wajib diisi.',
                'name' => 'Nama wajib diisi.',
                'phone' => 'Nomor WhatsApp wajib diisi.',
                'pax' => 'Jumlah pax wajib diisi.',
            ]);
    }
}
