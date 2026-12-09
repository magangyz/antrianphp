<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\QueueState;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_ticket_creation_updates_queue_totals_and_returns_padded_number(): void
    {
        $this->postJson('/api/ticket')
            ->assertOk()
            ->assertExactJson(['ticketNumber' => '001']);

        $this->assertDatabaseHas('tickets', [
            'ticket_number' => '001',
            'status' => 'waiting',
        ]);
        $this->assertDatabaseHas('queue_state', [
            'id' => 1,
            'next_number' => 2,
            'total_queue' => 1,
            'remaining_queue' => 1,
        ]);
    }

    public function test_admin_queue_actions_require_an_authenticated_session(): void
    {
        $this->postJson('/api/call-next')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Silakan login sebagai admin terlebih dahulu.']);
    }

    public function test_admin_can_call_next_ticket_and_record_call_event(): void
    {
        $this->postJson('/api/ticket')->assertOk();

        $this->withSession(['admin_logged_in' => true])
            ->postJson('/api/call-next')
            ->assertOk()
            ->assertJsonPath('state.currentQueue', '001')
            ->assertJsonPath('state.processedQueue', 1)
            ->assertJsonPath('state.remainingQueue', 0);

        $this->assertDatabaseHas('call_events', ['queue_number' => '001']);
        $this->assertSame('called', Ticket::query()->value('status'));
        $this->assertSame('001', QueueState::query()->value('current_queue'));
    }

    public function test_calling_next_with_no_waiting_ticket_returns_json_conflict(): void
    {
        $this->withSession(['admin_logged_in' => true])
            ->postJson('/api/call-next')
            ->assertConflict()
            ->assertJson(['error' => 'Tidak ada antrian berikutnya.']);
    }

    public function test_settings_api_keeps_legacy_asset_paths_usable(): void
    {
        AppSetting::query()->updateOrCreate(
            ['setting_key' => 'logo_path'],
            ['setting_value' => '../assets/logo.png']
        );
        AppSetting::query()->updateOrCreate(
            ['setting_key' => 'slides'],
            ['setting_value' => json_encode([['src' => '../uploads/legacy-slide.jpg']])]
        );

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('logoPath', 'assets/logo.png')
            ->assertJsonPath('slides.0.src', '/storage/uploads/legacy-slide.jpg');
    }
}
