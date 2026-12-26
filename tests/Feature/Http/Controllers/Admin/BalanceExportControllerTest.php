<?php

declare(strict_types = 1);

use App\Models\BalanceEntry;
use App\Models\User;

test('balance file has the author and neutralizes formulas', function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $admin = User::factory()->admin()->create();
    BalanceEntry::factory()->create(['detail' => '=HYPERLINK("http://x";"y")', 'created_by' => $admin->id]);
    BalanceEntry::factory()->withdrawal()->create(['detail' => ' +1', 'amount_cents' => -1250]);
    BalanceEntry::factory()->create(['created_at' => '2026-12-22 23:59:59']);

    $content = $this->actingAs($admin)->get(route('admin.reports.balance.index', ['from' => '2026-12-23', 'to' => '2026-12-23']))->assertOk()->streamedContent();
    $rows    = array_map(fn(string $line): array => str_getcsv($line, ';', '"', ''), explode("\r\n", rtrim($content)));

    expect($rows)->toHaveCount(3)
        ->and($rows[1][4])->toBe("'=HYPERLINK(\"http://x\";\"y\")")
        ->and($rows[1][7])->toBe($admin->name)
        ->and(array_slice($rows[2], 4, 2))->toBe(["' +1", '-12,50']);
});
