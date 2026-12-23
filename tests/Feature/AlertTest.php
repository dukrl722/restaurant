<?php

namespace Tests\Feature;

use App\Enums\EntryType;
use App\Enums\Meal;
use App\Models\AlertSetting;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Notifications\DeadlineReminder;
use App\Notifications\LowBalance;
use App\Services\Booking;
use App\Services\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = '2026-12-24';

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(self::DAY.' 08:00:00');
        foreach ([self::DAY, '2026-12-28', '2026-12-29'] as $date) {
            Dish::create(['date' => $date, 'meal' => 'lunch', 'name' => 'Peixe']);
        }
        $this->customer = User::factory()->create();
    }

    private function move(EntryType $type, int $cents): void
    {
        app(Wallet::class)->post($this->customer, $type, $cents, 'x');
    }

    private function book(string ...$dates): void
    {
        $orders = array_map(fn (string $date) => ['date' => CarbonImmutable::parse($date), 'meal' => Meal::Lunch, 'time' => '12:00', 'quantities' => [Dish::where('date', $date)->value('id') => 1]], $dates);
        app(Booking::class)->reserveMany($this->customer, $orders, null, 2200 * count($dates));
    }

    private function wantsReminder(array $changes = []): User
    {
        return tap(User::factory()->create()->forceFill(['deadline_reminder' => true, ...$changes]))->save();
    }

    public function test_low_balance_is_sent_once_until_new_credits_arrive(): void
    {
        $this->move(EntryType::Credit, 8200);
        $this->book('2026-12-28', '2026-12-29', self::DAY);
        Notification::assertSentToTimes($this->customer, LowBalance::class, 1);
        $this->assertStringContainsString('R$ 16,00', (new LowBalance)->toMail($this->customer->fresh())->render()->toHtml());

        // Estorno e nova reserva não repetem o aviso.
        app(Booking::class)->cancel(Reservation::where('date', '2026-12-28')->first());
        $this->book('2026-12-28');
        Notification::assertSentToTimes($this->customer, LowBalance::class, 1);

        $this->move(EntryType::Credit, 5000);
        $this->move(EntryType::Adjustment, -5000);
        Notification::assertSentToTimes($this->customer, LowBalance::class, 2);
    }

    public function test_low_balance_respects_limit_and_preferences(): void
    {
        $this->move(EntryType::Credit, 5200);
        $this->move(EntryType::Adjustment, -2200);
        Notification::assertNothingSent();

        $this->customer->forceFill(['low_balance_alert' => false])->save();
        $this->move(EntryType::Adjustment, -100);
        $this->customer->forceFill(['low_balance_alert' => true, 'active' => false])->save();
        $this->move(EntryType::Adjustment, -100);
        AlertSetting::current()->update(['low_balance_cents' => 0]);
        $this->customer->forceFill(['active' => true])->save();
        $this->move(EntryType::Adjustment, -2800);
        Notification::assertNothingSent();
        $this->assertFalse((new LowBalance)->shouldSend($this->customer->fresh(), 'mail'));
    }

    public function test_reminder_goes_once_to_who_asked_and_has_not_booked(): void
    {
        $target = $this->wantsReminder();
        $others = [$this->customer, $this->wantsReminder(['active' => false]), $this->wantsReminder(['role' => 'admin'])];
        foreach ([null, now()] as $cancelled) {
            $others[] = $user = $this->wantsReminder();
            Reservation::create(['user_id' => $user->id, 'date' => self::DAY, 'meal' => 'lunch', 'time' => '12:00', 'quantity' => 1, 'unit_price_cents' => 2200, 'late_fee_cents' => 0, 'total_cents' => 2200])->forceFill(['cancelled_at' => $cancelled])->save();
        }

        $this->artisan('reservations:remind')->assertSuccessful();
        $this->artisan('reservations:remind')->assertSuccessful();
        Notification::assertSentToTimes($target, DeadlineReminder::class, 1);
        Notification::assertNotSentTo($others, DeadlineReminder::class);

        $reminder = new DeadlineReminder(self::DAY, Meal::Lunch);
        $html = $reminder->toMail($target)->render()->toHtml();
        foreach (['até as 10:00', 'R$ 8,00 a mais', 'seu saldo é de R$ 0,00', '/reservar/'.self::DAY] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertTrue($reminder->shouldSend($target, 'mail'));
        $this->travelTo(self::DAY.' 10:01:00');
        $this->assertFalse($reminder->shouldSend($target, 'mail'));
    }

    public function test_reminder_only_goes_in_the_window_and_when_booking_is_possible(): void
    {
        $this->wantsReminder();
        $run = fn () => $this->artisan('reservations:remind')->assertSuccessful();

        foreach (['07:59:00', '10:00:00', '15:00:00'] as $time) {
            $this->travelTo(self::DAY.' '.$time);
            $run();
        }
        $this->travelTo(self::DAY.' 09:00:00');
        DB::table('closed_days')->insert(['date' => self::DAY]);
        $run();
        DB::table('closed_days')->delete();
        TimeSlot::where('meal', 'lunch')->update(['seats' => 0]);
        $run();
        $this->travelTo('2026-12-25 09:00:00');
        $run();
        Notification::assertNothingSent();

        $this->travelTo('2026-12-28 09:00:00');
        TimeSlot::where('meal', 'lunch')->update(['seats' => 5]);
        $run();
        Notification::assertSentTimes(DeadlineReminder::class, 1);
    }

    public function test_customer_and_admin_change_the_options(): void
    {
        $this->actingAs($this->customer)->get('/minha-conta')->assertInertia(fn (Assert $page) => $page->where('alerts', ['low_balance_alert' => true, 'deadline_reminder' => false, 'low_balance_cents' => 3000, 'reminder_hours' => 2]));
        $this->put('/minha-conta/avisos', ['low_balance_alert' => false, 'deadline_reminder' => true, 'balance_cents' => 999])->assertSessionHasNoErrors();
        $user = $this->customer->fresh();
        $this->assertSame([false, true, 0], [$user->low_balance_alert, $user->deadline_reminder, $user->balance_cents]);
        $this->put('/minha-conta/avisos', ['low_balance_alert' => 'talvez'])->assertSessionHasErrors(['low_balance_alert', 'deadline_reminder']);

        $this->flushSession()->actingAs(User::factory()->admin()->create());
        $this->get('/minha-conta')->assertInertia(fn (Assert $page) => $page->where('alerts', null));
        $this->put('/minha-conta/avisos', ['low_balance_alert' => true, 'deadline_reminder' => true])->assertForbidden();
        $this->put('/administracao/precos', ['alerts' => ['low_balance' => 'x', 'reminder_hours' => 7]])->assertSessionHasErrors(['alerts.low_balance', 'alerts.reminder_hours']);
    }
}
