<?php

use App\Enums\Role;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CreditRequestController as AdminCreditRequestController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\KitchenSheetController;
use App\Http\Controllers\Admin\MealSettingController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReportExportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CreditRequestController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\WeekReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store']);

    Route::get('/recuperar-senha', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/recuperar-senha', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/nova-senha/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/nova-senha', [ResetPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/convite/{token}', [InvitationController::class, 'create'])->name('invitation.show');
    Route::post('/convite', [InvitationController::class, 'store'])->middleware('throttle:6,1')->name('invitation.accept');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', fn (Request $request) => redirect()->route(match ($request->user()->role) {
        Role::Admin => 'admin.menu',
        Role::Attendant => 'admin.reservations',
        Role::Customer => 'reservations',
    }))->name('home');
    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/minha-conta', [AccountController::class, 'edit'])->name('account');
    Route::put('/minha-conta/senha', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password');

    Route::middleware('customer')->group(function () {
        Route::get('/reservar/{date?}', [ReservationController::class, 'index'])->where('date', '\d{4}-\d{2}-\d{2}')->name('reservations');
        Route::get('/reservar/semana', [WeekReservationController::class, 'create'])->name('reservations.week');
        Route::post('/reservas/semana', [WeekReservationController::class, 'store'])->name('reservations.week.store');
        Route::post('/reservas', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservas/{reservation}/alterar', [ReservationController::class, 'edit'])->name('reservations.edit');
        Route::put('/reservas/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');
        Route::delete('/reservas/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
        Route::get('/creditos', [CreditRequestController::class, 'index'])->name('credits');
        Route::post('/creditos', [CreditRequestController::class, 'store'])->name('credits.store');
        Route::delete('/creditos/{credit}', [CreditRequestController::class, 'destroy'])->name('credits.destroy');
        Route::get('/historico', HistoryController::class)->name('history');
        Route::put('/avaliacoes/{item}', [RatingController::class, 'update'])->name('ratings.update');
        Route::put('/minha-conta/avisos', [AccountController::class, 'updateAlerts'])->name('account.alerts');
    });

    Route::middleware('staff')->prefix('administracao')->name('admin.')->group(function () {
        Route::get('/reservas', [AdminReservationController::class, 'index'])->name('reservations');
        Route::get('/reservas/{date}/{meal}/cozinha', KitchenSheetController::class)->where('date', '\d{4}-\d{2}-\d{2}')->name('reservations.kitchen');
        Route::put('/reservas/{reservation}/servida', [AdminReservationController::class, 'serve'])->name('reservations.serve');
    });

    Route::middleware('admin')->prefix('administracao')->name('admin.')->group(function () {
        Route::where(['date' => '\d{4}-\d{2}-\d{2}'])->group(function () {
            Route::get('/cardapio/{date?}/{meal?}', [MenuController::class, 'edit'])->name('menu');
            Route::put('/cardapio/{date}/{meal}', [MenuController::class, 'update'])->name('menu.update');
            Route::post('/cardapio/{date}/copiar', [MenuController::class, 'copy'])->name('menu.copy');
            Route::put('/dias/{date}', [MenuController::class, 'setClosed'])->name('days.update');
        });

        Route::post('/reservas/cancelar', [AdminReservationController::class, 'cancelMeal'])->name('reservations.cancel-meal');
        Route::post('/reservas/{reservation}/cancelar', [AdminReservationController::class, 'cancel'])->name('reservations.cancel');

        Route::get('/relatorios', ReportController::class)->name('reports');
        Route::get('/relatorios/vendas.csv', [ReportExportController::class, 'sales'])->name('reports.sales');
        Route::get('/relatorios/saldo.csv', [ReportExportController::class, 'entries'])->name('reports.entries');

        Route::get('/precos', [MealSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/precos', [MealSettingController::class, 'update'])->name('settings.update');

        Route::get('/equipe', [TeamController::class, 'index'])->name('team.index');
        Route::get('/equipe/novo', [TeamController::class, 'create'])->name('team.create');
        Route::post('/equipe', [TeamController::class, 'store'])->name('team.store');
        Route::get('/equipe/{member}', [TeamController::class, 'edit'])->name('team.edit');
        Route::put('/equipe/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::put('/equipe/{member}/acesso', [TeamController::class, 'setActive'])->name('team.active');
        Route::post('/equipe/{member}/convite', [TeamController::class, 'invite'])->middleware('throttle:20,1')->name('team.invite');

        Route::get('/creditos', [AdminCreditRequestController::class, 'index'])->name('credits');
        Route::put('/creditos/instrucoes', [AdminCreditRequestController::class, 'updateInstructions'])->name('credits.instructions');
        Route::post('/creditos/{credit}/confirmar', [AdminCreditRequestController::class, 'approve'])->name('credits.approve');
        Route::post('/creditos/{credit}/recusar', [AdminCreditRequestController::class, 'reject'])->name('credits.reject');

        Route::get('/clientes', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/clientes/novo', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/clientes', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/clientes/{customer}', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/clientes/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::put('/clientes/{customer}/acesso', [CustomerController::class, 'setActive'])->name('customers.active');
        Route::post('/clientes/{customer}/saldo', [CustomerController::class, 'adjustBalance'])->name('customers.balance');
        Route::post('/clientes/{customer}/convite', [CustomerController::class, 'invite'])->middleware('throttle:20,1')->name('customers.invite');
    });
});
