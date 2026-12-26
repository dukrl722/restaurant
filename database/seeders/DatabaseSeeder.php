<?php

declare(strict_types = 1);

namespace Database\Seeders;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(PostBalanceEntry $postBalanceEntry): void
    {
        if (!app()->environment('local', 'testing')) {
            $this->command?->warn('Test accounts are only created in the local environment.');

            return;
        }

        User::factory()->admin()->create(['name' => 'Administrator', 'email' => 'admin@example.com']);
        User::factory()->attendant()->create(['name' => 'Test attendant', 'email' => 'atendente@example.com']);
        $customer = User::factory()->create(['name' => 'Test customer', 'email' => 'cliente@example.com']);
        $postBalanceEntry->handle($customer, EntryType::Credit, 10000, 'Credits added', 'Test balance', paymentMethod: PaymentMethod::None);

        $this->call(DemoMenuSeeder::class);
    }
}
