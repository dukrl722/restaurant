<?php

namespace Tests\Feature\Admin;

use App\Enums\EntryType;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/administracao/relatorios';

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 11:00:00');
        $this->admin = User::factory()->admin()->create(['name' => 'Administração']);
        $this->customer = User::factory()->create(['name' => 'João; "Jão"']);
        $this->actingAs($this->admin);
    }

    /** @return list<list<string>> */
    private function rows(string $url): array
    {
        $content = $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);

        return array_map(fn (string $line) => str_getcsv($line, ';', '"', ''), explode("\r\n", rtrim(substr($content, 3))));
    }

    private function sale(string $date, array $changes = []): void
    {
        Reservation::create([...['user_id' => $this->customer->id, 'date' => $date, 'meal' => 'lunch', 'time' => '12:00', 'quantity' => 2, 'unit_price_cents' => 2200, 'late_fee_cents' => 800, 'total_cents' => 6000], ...$changes])
            ->items()->createMany([['dish_name' => 'Feijão', 'quantity' => 1, 'rating' => 1, 'comment' => 'Segredo'], ['dish_name' => 'Peixe', 'quantity' => 1]]);
    }

    public function test_sales_file_lists_the_period_with_status(): void
    {
        $this->sale('2026-12-23');
        $this->sale('2026-12-01', ['served_at' => now()]);
        $this->sale('2026-12-02');
        $this->sale('2026-12-03', ['cancelled_at' => now()]);
        $this->sale('2026-11-30');

        $rows = $this->rows(self::URL.'/vendas.csv?de=2026-12-01&ate=2026-12-23');
        $this->assertSame(['01/12/2026', 'Almoço', '12:00', 'João; "Jão"', '1× Feijão, 1× Peixe', '2', '22,00', '16,00', '60,00', 'Servida'], $rows[1]);
        $this->assertSame(['Servida', 'Não retirada', 'Cancelada', 'Reservada'], array_column(array_slice($rows, 1), 9));
        $this->assertStringNotContainsString('Segredo', json_encode($rows, JSON_UNESCAPED_UNICODE));
        $this->get(self::URL.'/vendas.csv')->assertDownload('vendas-2026-12-01-a-2026-12-23.csv');
    }

    public function test_balance_file_has_reason_author_and_no_formulas(): void
    {
        $wallet = app(Wallet::class);
        $wallet->post($this->customer, EntryType::Credit, 5000, 'Créditos adicionados', '=HYPERLINK("http://x";"y")', by: $this->admin);
        $wallet->post($this->customer, EntryType::Adjustment, -1250, 'Créditos retirados', ' +1', by: $this->admin);
        $wallet->post($this->customer, EntryType::Refund, 100, 'Reserva cancelada');

        $rows = $this->rows(self::URL.'/saldo.csv?de=2026-12-23&ate=2026-12-23');
        $this->assertSame(['23/12/2026 11:00', 'João; "Jão"', 'Crédito', 'Créditos adicionados', "'=HYPERLINK(\"http://x\";\"y\")", '50,00', '50,00', 'Administração'], $rows[1]);
        $this->assertSame(["' +1", '-12,50', '37,50'], array_slice($rows[2], 4, 3));
        $this->assertSame(['', '1,00', '38,50', ''], array_slice($rows[3], 4));
        $this->assertCount(1, $this->rows(self::URL.'/saldo.csv?de=2026-12-22&ate=2026-12-22'));
    }

    public function test_invalid_period_and_access(): void
    {
        $this->get(self::URL.'/vendas.csv?de=2026-12-10&ate=2026-12-01')->assertSessionHasErrors('ate');
        foreach ([User::factory()->attendant()->create(), $this->customer] as $user) {
            $this->flushSession()->actingAs($user)->get(self::URL.'/vendas.csv')->assertForbidden();
            $this->get(self::URL.'/saldo.csv')->assertForbidden();
        }
    }
}
