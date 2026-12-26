<?php

declare(strict_types = 1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Description('Send a test email right away to check the configuration')]
#[Signature('mail:test {email : Who receives the message}')]
class SendTestMail extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email.');

            return self::FAILURE;
        }

        try {
            Mail::raw('If you received this message, email delivery is working.', function (Message $message) use ($email): void {
                $message->to($email)->subject('Delivery test: ' . config()->string('app.name'));
            });
        } catch (Throwable $e) {
            report($e);
            $this->error('Delivery failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Message handed to the mail server (' . config()->string('mail.default') . "). Check the inbox of {$email}, including spam.");

        return self::SUCCESS;
    }
}
