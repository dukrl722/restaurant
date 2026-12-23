<?php

declare(strict_types = 1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Description('Envia um e-mail de teste na hora, para conferir a configuração')]
#[Signature('mail:test {email : Quem recebe a mensagem}')]
class SendTestMail extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Informe um e-mail válido.');

            return self::FAILURE;
        }

        try {
            Mail::raw('Se você recebeu esta mensagem, o envio de e-mails está funcionando.', function (Message $message) use ($email): void {
                $message->to($email)->subject('Teste de envio: ' . config()->string('app.name'));
            });
        } catch (Throwable $e) {
            report($e);
            $this->error('O envio falhou: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Mensagem entregue ao servidor de e-mail (' . config()->string('mail.default') . "). Confira a caixa de {$email}, inclusive o spam.");

        return self::SUCCESS;
    }
}
