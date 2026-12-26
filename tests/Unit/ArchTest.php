<?php

declare(strict_types = 1);

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;

arch('no debugging calls')->expect(['dd', 'dump', 'ray', 'exit', 'var_dump'])->not->toBeUsed();

arch('env is only read in config')->expect('env')->not->toBeUsedIn(['App', 'Database']);

arch('models do not call external services')->expect('App\Models')->not->toUse(Http::class);

arch('actions do not depend on HTTP')->expect('App\Actions')->toHaveMethod('handle')->not->toUse('App\Http');

arch('controllers')->expect('App\Http\Controllers')->toHaveSuffix('Controller')->toExtend(Controller::class)->ignoring(Controller::class);

arch('controllers do not call controllers')->expect('App\Http\Controllers')->not->toBeUsedIn('App\Http\Controllers')->ignoring(Controller::class);

arch('controllers only have resource methods')->expect('App\Http\Controllers')
    ->not->toHavePublicMethodsBesides(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

arch('middlewares')->expect('App\Http\Middleware')->toHaveMethod('handle');

arch('form requests extend FormRequest directly')->expect('App\Http\Requests')->toExtend(FormRequest::class)->toHaveSuffix('Request');

arch('validation rules')->expect('App\Rules')->toImplement(ValidationRule::class);

arch('strict types')->expect('App')->toUseStrictTypes();
