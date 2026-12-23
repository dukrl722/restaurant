<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Menus\CopyMenu;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CopyMenuRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class MenuCopyController extends Controller
{
    public function store(CopyMenuRequest $request, CarbonImmutable $date, CopyMenu $copyMenu): RedirectResponse
    {
        $source = CarbonImmutable::parse($request->string('from')->toString());
        $copied = $copyMenu->handle($source, $date, $request->validated('scope') === 'week');

        return back()->with('status', $copied === 1 ? 'Cardápio copiado para 1 refeição.' : "Cardápio copiado para {$copied} refeições.");
    }
}
