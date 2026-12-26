<?php

declare(strict_types = 1);

use App\Enums\Role;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\BalanceExportController;
use App\Http\Controllers\Admin\CreditInstructionController;
use App\Http\Controllers\Admin\CreditRequestApprovalController;
use App\Http\Controllers\Admin\CreditRequestController as AdminCreditRequestController;
use App\Http\Controllers\Admin\CreditRequestRejectionController;
use App\Http\Controllers\Admin\CustomerBalanceEntryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerDeactivationController;
use App\Http\Controllers\Admin\CustomerInvitationController;
use App\Http\Controllers\Admin\CustomerReactivationController;
use App\Http\Controllers\Admin\DayClosingController;
use App\Http\Controllers\Admin\DayReopeningController;
use App\Http\Controllers\Admin\KitchenSheetController;
use App\Http\Controllers\Admin\MealCancellationController;
use App\Http\Controllers\Admin\MealSettingController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberDeactivationController;
use App\Http\Controllers\Admin\MemberInvitationController;
use App\Http\Controllers\Admin\MemberReactivationController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuCopyController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationCancellationController as AdminReservationCancellationController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ReservationServingController;
use App\Http\Controllers\Admin\ReservationServingReversalController;
use App\Http\Controllers\Admin\SalesExportController;
use App\Http\Controllers\AlertPreferenceController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CreditRequestCancellationController;
use App\Http\Controllers\CreditRequestController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReservationCancellationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\WeekReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/recuperacao-de-senha', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/recuperacao-de-senha', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/nova-senha/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/nova-senha', [ResetPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/convite/{token}', [InvitationController::class, 'create'])->name('invitation.create');
    Route::post('/convite', [InvitationController::class, 'store'])->middleware('throttle:6,1')->name('invitation.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', fn(Request $request) => to_route(match ($request->user()?->role) {
        Role::Admin     => 'admin.menu.edit',
        Role::Attendant => 'admin.reservations.index',
        default         => 'reservations.index',
    }))->name('home');
    Route::delete('/login', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/minha-conta', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/minha-conta/senha', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('account.password.update');

    Route::middleware('customer')->group(function (): void {
        Route::get('/reservas', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('/reservas', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservas/semana', [WeekReservationController::class, 'create'])->name('reservations.week.create');
        Route::post('/reservas/semana', [WeekReservationController::class, 'store'])->name('reservations.week.store');
        Route::get('/reservas/{reservation}/edicao', [ReservationController::class, 'edit'])->can('update', 'reservation')->name('reservations.edit');
        Route::put('/reservas/{reservation}', [ReservationController::class, 'update'])->can('update', 'reservation')->name('reservations.update');
        Route::post('/reservas/{reservation}/cancelamento', [ReservationCancellationController::class, 'store'])->can('update', 'reservation')->name('reservations.cancellation.store');
        Route::get('/creditos', [CreditRequestController::class, 'index'])->name('credits.index');
        Route::post('/creditos', [CreditRequestController::class, 'store'])->name('credits.store');
        Route::post('/creditos/{credit}/cancelamento', [CreditRequestCancellationController::class, 'store'])->can('cancel', 'credit')->name('credits.cancellation.store');
        Route::get('/historico', [HistoryController::class, 'index'])->name('history.index');
        Route::put('/avaliacoes/{item}', [RatingController::class, 'update'])->can('rate', 'item')->name('ratings.update');
        Route::put('/minha-conta/avisos', [AlertPreferenceController::class, 'update'])->name('account.alerts.update');
    });

    Route::middleware('staff')->prefix('administracao')->name('admin.')->group(function (): void {
        Route::get('/reservas', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservas/{date}/{meal}/cozinha', [KitchenSheetController::class, 'show'])->name('kitchen-sheet.show');
        Route::post('/reservas/{reservation}/entrega', [ReservationServingController::class, 'store'])->can('serve', 'reservation')->name('reservations.serving.store');
        Route::post('/reservas/{reservation}/entrega-desfeita', [ReservationServingReversalController::class, 'store'])->can('serve', 'reservation')->name('reservations.serving-reversal.store');
    });

    Route::middleware('admin')->prefix('administracao')->name('admin.')->group(function (): void {
        Route::get('/cardapio/{date?}/{meal?}', [MenuController::class, 'edit'])->name('menu.edit');
        Route::put('/cardapio/{date}/{meal}', [MenuController::class, 'update'])->middleware('not-past')->name('menu.update');
        Route::post('/cardapio/{date}/copias', [MenuCopyController::class, 'store'])->middleware('not-past')->name('menu.copies.store');
        Route::post('/dias/{date}/fechamento', [DayClosingController::class, 'store'])->middleware('not-past')->name('days.closing.store');
        Route::post('/dias/{date}/reabertura', [DayReopeningController::class, 'store'])->middleware('not-past')->name('days.reopening.store');

        Route::post('/reservas/cancelamentos', [MealCancellationController::class, 'store'])->name('meal-cancellations.store');
        Route::post('/reservas/{reservation}/cancelamento', [AdminReservationCancellationController::class, 'store'])->can('cancelAsRestaurant', 'reservation')->name('reservations.cancellation.store');

        Route::get('/relatorios', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/relatorios/vendas.csv', [SalesExportController::class, 'index'])->name('reports.sales.index');
        Route::get('/relatorios/saldo.csv', [BalanceExportController::class, 'index'])->name('reports.balance.index');

        Route::get('/precos', [MealSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/precos', [MealSettingController::class, 'update'])->name('settings.update');

        Route::get('/equipe', [MemberController::class, 'index'])->name('team.index');
        Route::get('/equipe/novo', [MemberController::class, 'create'])->name('team.create');
        Route::post('/equipe', [MemberController::class, 'store'])->name('team.store');
        Route::get('/equipe/{member}/edicao', [MemberController::class, 'edit'])->can('manageMember', 'member')->name('team.edit');
        Route::put('/equipe/{member}', [MemberController::class, 'update'])->can('manageMember', 'member')->name('team.update');
        Route::post('/equipe/{member}/desativacao', [MemberDeactivationController::class, 'store'])->can('manageMember', 'member')->name('team.deactivation.store');
        Route::post('/equipe/{member}/reativacao', [MemberReactivationController::class, 'store'])->can('manageMember', 'member')->name('team.reactivation.store');
        Route::post('/equipe/{member}/convite', [MemberInvitationController::class, 'store'])->can('manageMember', 'member')->middleware('throttle:20,1')->name('team.invitation.store');

        Route::get('/creditos', [AdminCreditRequestController::class, 'index'])->name('credits.index');
        Route::put('/creditos/instrucoes', [CreditInstructionController::class, 'update'])->name('credits.instructions.update');
        Route::post('/creditos/{credit}/confirmacao', [CreditRequestApprovalController::class, 'store'])->can('decide', 'credit')->name('credits.approval.store');
        Route::post('/creditos/{credit}/recusa', [CreditRequestRejectionController::class, 'store'])->can('decide', 'credit')->name('credits.rejection.store');

        Route::get('/clientes', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/clientes/novo', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/clientes', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/clientes/{customer}/edicao', [CustomerController::class, 'edit'])->can('manageCustomer', 'customer')->name('customers.edit');
        Route::put('/clientes/{customer}', [CustomerController::class, 'update'])->can('manageCustomer', 'customer')->name('customers.update');
        Route::post('/clientes/{customer}/desativacao', [CustomerDeactivationController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.deactivation.store');
        Route::post('/clientes/{customer}/reativacao', [CustomerReactivationController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.reactivation.store');
        Route::post('/clientes/{customer}/convite', [CustomerInvitationController::class, 'store'])->can('manageCustomer', 'customer')->middleware('throttle:20,1')->name('customers.invitation.store');
        Route::post('/clientes/{customer}/lancamentos', [CustomerBalanceEntryController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.balance-entries.store');
    });
});
