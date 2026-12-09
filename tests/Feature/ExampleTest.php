<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_display_page_loads(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('Antrian Sekarang');
    }

    public function test_patient_and_admin_pages_load(): void
    {
        $this->get('/pasien')
            ->assertOk()
            ->assertSee('csrf-token', false)
            ->assertSee('Ambil Nomor Antrian');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Login Admin');
    }
}
