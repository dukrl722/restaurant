<?php

declare(strict_types = 1);

namespace Database\Seeders;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(PostBalanceEntry $postBalanceEntry): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Contas de teste só são criadas em ambiente local.');

            return;
        }

        User::factory()->admin()->create(['name' => 'Administração', 'email' => 'admin@example.com']);
        User::factory()->attendant()->create(['name' => 'Atendente de teste', 'email' => 'atendente@example.com']);
        $customer = User::factory()->create(['name' => 'Cliente de teste', 'email' => 'cliente@example.com']);
        $postBalanceEntry->handle($customer, EntryType::Credit, 10000, 'Créditos adicionados', 'Saldo de teste');

        $this->call(DemoMenuSeeder::class);
    }
}
