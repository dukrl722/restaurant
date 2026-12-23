<?php

declare(strict_types = 1);

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;

arch('sem chamadas de depuração')->expect(['dd', 'dump', 'ray', 'exit', 'var_dump'])->not->toBeUsed();

arch('env só em config')->expect('env')->not->toBeUsedIn(['App', 'Database']);

arch('models não chamam serviços externos')->expect('App\Models')->not->toUse(Http::class);

arch('actions não dependem de HTTP')->expect('App\Actions')->toHaveMethod('handle')->not->toUse('App\Http');

arch('controllers')->expect('App\Http\Controllers')->toHaveSuffix('Controller')->toExtend(Controller::class)->ignoring(Controller::class);

arch('controllers não chamam controllers')->expect('App\Http\Controllers')->not->toBeUsedIn('App\Http\Controllers')->ignoring(Controller::class);

arch('controllers só têm métodos de recurso')->expect('App\Http\Controllers')
    ->not->toHavePublicMethodsBesides(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

arch('middlewares')->expect('App\Http\Middleware')->toHaveMethod('handle');

arch('form requests estendem FormRequest diretamente')->expect('App\Http\Requests')->toExtend(FormRequest::class)->toHaveSuffix('Request');

arch('regras de validação')->expect('App\Rules')->toImplement(ValidationRule::class);

arch('tipos estritos')->expect('App')->toUseStrictTypes();
