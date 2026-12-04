<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    public function test_guests_can_view_the_company_profile_with_its_contact_details(): void
    {
        config(['elwafa.ppiu_license' => 'PPIU-123', 'elwafa.whatsapp' => '08123456789']);

        $this->get('/profil-perusahaan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('CompanyProfile')
                ->where('company.ppiu_license', 'PPIU-123')
                ->where('company.whatsapp', '08123456789'));
    }
}
