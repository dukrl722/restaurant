<?php

declare(strict_types = 1);

use App\Enums\Role;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\BalanceExportController;
use App\Http\Controllers\Admin\CashController;
use App\Http\Controllers\Admin\CustomerBalanceEntryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerDeactivationController;
use App\Http\Controllers\Admin\CustomerImportController;
use App\Http\Controllers\Admin\CustomerImportTemplateController;
use App\Http\Controllers\Admin\CustomerInvitationController;
use App\Http\Controllers\Admin\CustomerReactivationController;
use App\Http\Controllers\Admin\DayClosingController;
use App\Http\Controllers\Admin\DayReopeningController;
use App\Http\Controllers\Admin\EntryController;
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
use App\Http\Controllers\BarcodeController;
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
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/invitation/{token}', [InvitationController::class, 'create'])->name('invitation.create');
    Route::post('/invitation', [InvitationController::class, 'store'])->middleware('throttle:6,1')->name('invitation.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', fn(Request $request) => to_route(match ($request->user()?->role) {
        Role::Admin     => 'admin.menu.edit',
        Role::Attendant => 'admin.reservations.index',
        default         => 'reservations.index',
    }))->name('home');
    Route::delete('/login', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('account.password.update');

    Route::middleware('customer')->group(function (): void {
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservations/week', [WeekReservationController::class, 'create'])->name('reservations.week.create');
        Route::post('/reservations/week', [WeekReservationController::class, 'store'])->name('reservations.week.store');
        Route::get('/reservations/{reservation}/edit', [ReservationController::class, 'edit'])->can('update', 'reservation')->name('reservations.edit');
        Route::put('/reservations/{reservation}', [ReservationController::class, 'update'])->can('update', 'reservation')->name('reservations.update');
        Route::post('/reservations/{reservation}/cancellation', [ReservationCancellationController::class, 'store'])->can('update', 'reservation')->name('reservations.cancellation.store');
        Route::get('/barcode', [BarcodeController::class, 'show'])->name('barcode.show');
        Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
        Route::put('/ratings/{item}', [RatingController::class, 'update'])->can('rate', 'item')->name('ratings.update');
        Route::put('/account/alerts', [AlertPreferenceController::class, 'update'])->name('account.alerts.update');
    });

    Route::middleware('staff')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/entries/create', [EntryController::class, 'create'])->name('entries.create');
        Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
        Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/{date}/{meal}/kitchen-sheet', [KitchenSheetController::class, 'show'])->name('kitchen-sheet.show');
        Route::post('/reservations/{reservation}/serving', [ReservationServingController::class, 'store'])->can('serve', 'reservation')->name('reservations.serving.store');
        Route::post('/reservations/{reservation}/serving-reversal', [ReservationServingReversalController::class, 'store'])->can('serve', 'reservation')->name('reservations.serving-reversal.store');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/menu/{date?}/{meal?}', [MenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{date}/{meal}', [MenuController::class, 'update'])->middleware('not-past')->name('menu.update');
        Route::post('/menu/{date}/copies', [MenuCopyController::class, 'store'])->middleware('not-past')->name('menu.copies.store');
        Route::post('/days/{date}/closing', [DayClosingController::class, 'store'])->middleware('not-past')->name('days.closing.store');
        Route::post('/days/{date}/reopening', [DayReopeningController::class, 'store'])->middleware('not-past')->name('days.reopening.store');

        Route::post('/reservations/cancellations', [MealCancellationController::class, 'store'])->name('meal-cancellations.store');
        Route::post('/reservations/{reservation}/cancellation', [AdminReservationCancellationController::class, 'store'])->can('cancelAsRestaurant', 'reservation')->name('reservations.cancellation.store');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales.csv', [SalesExportController::class, 'index'])->name('reports.sales.index');
        Route::get('/reports/balance.csv', [BalanceExportController::class, 'index'])->name('reports.balance.index');

        Route::get('/cash', [CashController::class, 'show'])->name('cash.show');

        Route::get('/settings', [MealSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [MealSettingController::class, 'update'])->name('settings.update');

        Route::get('/team', [MemberController::class, 'index'])->name('team.index');
        Route::get('/team/create', [MemberController::class, 'create'])->name('team.create');
        Route::post('/team', [MemberController::class, 'store'])->name('team.store');
        Route::get('/team/{member}/edit', [MemberController::class, 'edit'])->can('manageMember', 'member')->name('team.edit');
        Route::put('/team/{member}', [MemberController::class, 'update'])->can('manageMember', 'member')->name('team.update');
        Route::post('/team/{member}/deactivation', [MemberDeactivationController::class, 'store'])->can('manageMember', 'member')->name('team.deactivation.store');
        Route::post('/team/{member}/reactivation', [MemberReactivationController::class, 'store'])->can('manageMember', 'member')->name('team.reactivation.store');
        Route::post('/team/{member}/invitation', [MemberInvitationController::class, 'store'])->can('manageMember', 'member')->middleware('throttle:20,1')->name('team.invitation.store');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/imports/create', [CustomerImportController::class, 'create'])->name('customers.imports.create');
        Route::post('/customers/imports', [CustomerImportController::class, 'store'])->name('customers.imports.store');
        Route::get('/customers/import-template', [CustomerImportTemplateController::class, 'show'])->name('customers.import-template.show');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->can('manageCustomer', 'customer')->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->can('manageCustomer', 'customer')->name('customers.update');
        Route::post('/customers/{customer}/deactivation', [CustomerDeactivationController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.deactivation.store');
        Route::post('/customers/{customer}/reactivation', [CustomerReactivationController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.reactivation.store');
        Route::post('/customers/{customer}/invitation', [CustomerInvitationController::class, 'store'])->can('manageCustomer', 'customer')->middleware('throttle:20,1')->name('customers.invitation.store');
        Route::post('/customers/{customer}/balance-entries', [CustomerBalanceEntryController::class, 'store'])->can('manageCustomer', 'customer')->name('customers.balance-entries.store');
    });
});
