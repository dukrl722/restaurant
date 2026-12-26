<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;

test('sales file lists the period without ratings', function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $customer = User::factory()->create(['name' => 'João; "Jão"']);

    foreach (['2026-12-23' => [], '2026-12-01' => ['served_at' => now()], '2026-12-02' => [], '2026-12-03' => ['cancelled_at' => now()], '2026-11-30' => []] as $date => $changes) {
        ReservationItem::factory()->create([
            'reservation_id' => Reservation::factory()->for($customer)->create(['date' => $date, 'quantity' => 2, 'late_fee_cents' => 800, 'total_cents' => 6000, ...$changes]),
            'quantity'       => 2, 'comment' => 'Segredo',
        ]);
    }

    $content = $this->actingAs(User::factory()->admin()->create())->get(route('admin.reports.sales.index', ['from' => '2026-12-01', 'to' => '2026-12-23']))->assertOk()->streamedContent();
    $rows    = array_map(fn(string $line): array => str_getcsv($line, ';', '"', ''), explode("\r\n", rtrim($content)));

    expect($content)->toStartWith("\u{FEFF}")->not->toContain('Segredo')
        ->and(array_column(array_slice($rows, 1), 0))->toBe(['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-23'])
        ->and(array_slice($rows[1], 5, 4))->toBe(['2', '22,00', '16,00', '60,00'])
        ->and($rows[1][3])->toBe('João; "Jão"')
        ->and(array_unique(array_column(array_slice($rows, 1), 9)))->toHaveCount(4);
});
