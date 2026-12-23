<?php

namespace Database\Seeders;

use App\Enums\EntryType;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Contas de teste. A senha de todas é "password", definida em UserFactory. */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Contas de teste só são criadas em ambiente local.');

            return;
        }

        User::factory()->admin()->create(['name' => 'Administração', 'email' => 'admin@example.com']);
        User::factory()->attendant()->create(['name' => 'Atendente de teste', 'email' => 'atendente@example.com']);
        $customer = User::factory()->create(['name' => 'Cliente de teste', 'email' => 'cliente@example.com']);
        app(Wallet::class)->post($customer, EntryType::Credit, 10000, 'Créditos adicionados', 'Saldo de teste');

        $this->call(DemoMenuSeeder::class);
    }
}
