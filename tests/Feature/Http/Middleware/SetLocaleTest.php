<?php

declare(strict_types = 1);

use App\Models\User;

test('the browser language is used and remembered for emails', function (string $header, string $locale): void {
    $user = User::factory()->create(['locale' => null]);

    $this->actingAs($user)->withHeader('Accept-Language', $header)->get(route('account.edit'))->assertOk();

    expect(app()->getLocale())->toBe($locale)->and($user->fresh()->preferredLocale())->toBe($locale);
})->with([
    'Brazilian Portuguese'      => ['pt-BR,pt;q=0.9,en;q=0.8', 'pt_BR'],
    'European Portuguese'       => ['pt-PT', 'pt_BR'],
    'Mexican Spanish'           => ['es-MX,en;q=0.5', 'es'],
    'second language supported' => ['fr-FR,es;q=0.8,en;q=0.5', 'es'],
    'unsupported language'      => ['fr-FR', 'en'],
]);

test('guests also see the browser language', function (): void {
    $this->withHeader('Accept-Language', 'es')->get(route('login'))->assertOk();

    expect(app()->getLocale())->toBe('es');
});
