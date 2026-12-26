<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationCancelled;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->travelTo('2026-12-24 10:30:00');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('restaurant cancels one reservation even after the deadline, only once', function (): void {
    $reservation = Reservation::factory()->create(['date' => '2026-12-24', 'late_fee_cents' => 800, 'total_cents' => 3000]);
    $url         = route('admin.reservations.cancellation.store', $reservation);
    $this->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post($url, ['reason' => 'Falta de energia'])->assertSessionHasNoErrors();
    $this->post($url, ['reason' => 'De novo'])->assertSessionHasNoErrors();

    expect($reservation->user->fresh()->balance_cents)->toBe(3000);
    $this->assertDatabaseHas('balance_entries', ['type' => 'refund', 'amount_cents' => 3000, 'created_by' => $this->admin->id]);
    Notification::assertSentToTimes($reservation->user, ReservationCancelled::class, 1);
    Notification::assertSentTo($reservation->user, fn(ReservationCancelled $mail): bool => $mail->reason === 'Falta de energia' && $mail->refundCents === 3000);
});

test('restaurant cancels a whole meal and only that meal, except served ones', function (): void {
    Reservation::factory(2)->create(['date' => '2026-12-24']);
    $kept = [
        Reservation::factory()->served()->create(['date' => '2026-12-24'])->id,
        Reservation::factory()->dinner()->create(['date' => '2026-12-24'])->id,
        Reservation::factory()->create(['date' => '2026-12-25'])->id,
    ];
    $data = ['date' => '2026-12-24', 'meal' => 'lunch', 'reason' => 'Falta de gás'];

    $this->post(route('admin.meal-cancellations.store'), ['meal' => 'brunch'] + $data)->assertSessionHasErrors('meal');
    $this->post(route('admin.meal-cancellations.store'), $data)->assertSessionHasNoErrors();

    expect(Reservation::query()->active()->orderBy('id')->pluck('id')->all())->toBe($kept);
    Notification::assertCount(2);
});

test('past days cannot be cancelled', function (): void {
    $reservation = Reservation::factory()->create(['date' => '2026-12-23']);

    $this->post(route('admin.reservations.cancellation.store', $reservation), ['reason' => 'x'])->assertForbidden();
    $this->post(route('admin.meal-cancellations.store'), ['date' => '2026-12-23', 'meal' => 'lunch', 'reason' => 'x'])->assertSessionHasErrors('date');
    expect($reservation->fresh()->cancelled_at)->toBeNull();
});

test('the customer is told in their own language, not the language of the admin', function (): void {
    $customer    = User::factory()->create(['locale' => 'es']);
    $reservation = Reservation::factory()->for($customer)->create(['date' => '2026-12-24']);

    $this->withHeader('Accept-Language', 'pt-BR')->post(route('admin.reservations.cancellation.store', $reservation), ['reason' => 'x'])->assertSessionHasNoErrors();

    Notification::assertSentTo($customer, fn(ReservationCancelled $mail, array $channels, User $notified, ?string $locale): bool => $locale === 'es' && $mail->reservation === $reservation->title('es'));
    expect($reservation->title('es'))->not->toBe($reservation->title('pt_BR'));
});
