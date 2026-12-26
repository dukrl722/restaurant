<?php

declare(strict_types = 1);

test('the page opens in the theme chosen in the browser', function (string $theme): void {
    $this->withUnencryptedCookie('theme', $theme)->get(route('login'))->assertOk()->assertSee("data-theme=\"{$theme}\"", false);
})->with(['light', 'dark']);

test('an unknown theme follows the device', function (): void {
    $this->withUnencryptedCookie('theme', 'neon')->get(route('login'))->assertOk()->assertDontSee('data-theme=', false);
});
