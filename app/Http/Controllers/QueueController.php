<?php

namespace App\Http\Controllers;

use App\Models\CallEvent;
use App\Models\QueueState;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    public function state(): JsonResponse
    {
        return $this->json($this->queueState());
    }

    public function createTicket(): JsonResponse
    {
        $ticketNumber = DB::transaction(function (): string {
            $state = QueueState::query()->lockForUpdate()->find(1);
            if (! $state) {
                abort(503, 'Database antrean belum disiapkan. Jalankan php artisan db:seed.');
            }

            $number = str_pad((string) $state->next_number, 3, '0', STR_PAD_LEFT);
            Ticket::query()->create([
                'ticket_number' => $number,
                'status' => 'waiting',
                'created_at' => now(),
            ]);
            $state->increment('next_number');
            $state->increment('total_queue');
            $state->increment('remaining_queue');

            return $number;
        });

        return $this->json(['ticketNumber' => $ticketNumber]);
    }

    public function callNext(): JsonResponse
    {
        DB::transaction(function (): void {
            $state = QueueState::query()->lockForUpdate()->findOrFail(1);
            $ticket = Ticket::query()
                ->where('status', 'waiting')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $ticket) {
                abort(409, 'Tidak ada antrian berikutnya.');
            }

            $ticket->update(['status' => 'called', 'called_at' => now()]);
            $state->current_queue = $ticket->ticket_number;
            $state->processed_queue++;
            $state->remaining_queue = max(0, $state->remaining_queue - 1);
            $state->save();
            CallEvent::query()->create([
                'queue_number' => $ticket->ticket_number,
                'created_at' => now(),
            ]);
        });

        return $this->json(['state' => $this->queueState()]);
    }

    public function recall(): JsonResponse
    {
        DB::transaction(function (): void {
            $state = QueueState::query()->lockForUpdate()->find(1);
            if (! $state || $state->current_queue === '-') {
                abort(409, 'Belum ada nomor antrian yang dipanggil.');
            }

            CallEvent::query()->create([
                'queue_number' => $state->current_queue,
                'created_at' => now(),
            ]);
        });

        return $this->json(['state' => $this->queueState()]);
    }

    public function recallHistory(Request $request): JsonResponse
    {
        $number = trim((string) $request->input('number', ''));
        if (preg_match('/^[0-9]{1,32}$/', $number) !== 1) {
            return $this->json(['error' => 'Nomor antrean tidak valid.'], 400);
        }

        if (! CallEvent::query()->where('queue_number', $number)->exists()) {
            return $this->json(['error' => 'Nomor tersebut tidak ada di riwayat panggilan.'], 404);
        }

        CallEvent::query()->create([
            'queue_number' => $number,
            'created_at' => now(),
        ]);

        return $this->json(['state' => $this->queueState()]);
    }

    public function reset(): JsonResponse
    {
        DB::transaction(function (): void {
            $state = QueueState::query()->lockForUpdate()->findOrFail(1);
            Ticket::query()->delete();
            CallEvent::query()->delete();
            $state->update([
                'current_queue' => '-',
                'next_number' => 1,
                'total_queue' => 0,
                'processed_queue' => 0,
                'remaining_queue' => 0,
            ]);
        });

        return $this->json(['state' => $this->queueState()]);
    }

    public function updateNote(Request $request): JsonResponse
    {
        $note = trim((string) $request->input('note', ''));
        if (mb_strlen($note) > 2000) {
            return $this->json(['error' => 'Catatan maksimal 2.000 karakter.'], 400);
        }

        QueueState::query()->whereKey(1)->update(['queue_note' => $note]);

        return $this->json(['state' => $this->queueState()]);
    }

    private function queueState(): array
    {
        $state = QueueState::query()->find(1);
        if (! $state) {
            abort(503, 'Data antrean belum disiapkan. Jalankan php artisan db:seed.');
        }

        $events = CallEvent::query()->latest('id')->limit(50)->get()->reverse()->values();

        return [
            'queueList' => Ticket::query()->where('status', 'waiting')->orderBy('id')->pluck('ticket_number'),
            'currentQueue' => (string) $state->current_queue,
            'totalQueue' => (int) $state->total_queue,
            'processedQueue' => (int) $state->processed_queue,
            'remainingQueue' => (int) $state->remaining_queue,
            'queueNote' => (string) $state->queue_note,
            'callEventId' => (int) (CallEvent::query()->max('id') ?? 0),
            'callEvents' => $events->map(static fn (CallEvent $event): array => [
                'id' => (int) $event->id,
                'number' => (string) $event->queue_number,
                'createdAt' => (string) $event->created_at,
            ])->all(),
        ];
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}
