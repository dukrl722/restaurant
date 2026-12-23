<?php

declare(strict_types = 1);

use Illuminate\Support\Facades\Mail;

test('test mail goes only to a valid address', function (): void {
    $this->artisan('mail:test', ['email' => 'errado'])->assertFailed();
    $this->artisan('mail:test', ['email' => 'alguem@example.com'])->assertSuccessful();

    expect(Mail::mailer()->getSymfonyTransport()->messages())->toHaveCount(1);
});

test('a delivery failure is reported', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    $this->artisan('mail:test', ['email' => 'alguem@example.com'])->assertFailed();
});
