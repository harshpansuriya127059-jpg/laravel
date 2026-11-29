<?php

use App\Http\Controllers\ReservationBillController;
use App\Http\Controllers\TableController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TableController::class, 'index'])->name('tables.index');
Route::get('/tables', fn () => redirect()->route('tables.index'));

Route::get('/tables/create', [TableController::class, 'create'])->name('tables.create');
Route::post('/tables', [TableController::class, 'store'])->name('tables.store');

Route::get('/tables/{id}', [TableController::class, 'show'])->whereNumber('id')->name('tables.show');
Route::get('/tables/{id}/edit', [TableController::class, 'edit'])->whereNumber('id')->name('tables.edit');
Route::put('/tables/{id}', [TableController::class, 'update'])->whereNumber('id')->name('tables.update');
Route::patch('/tables/{id}', [TableController::class, 'update'])->whereNumber('id');

Route::get('/tables/{id}/delete', [TableController::class, 'delete'])->whereNumber('id')->name('tables.delete');
Route::delete('/tables/{id}', [TableController::class, 'destroy'])->whereNumber('id')->name('tables.destroy');

Route::patch('/tables/{id}/status', [TableController::class, 'updateStatus'])->whereNumber('id')->name('tables.status');
Route::post('/tables/{id}/status', [TableController::class, 'updateStatus'])->whereNumber('id');

// Table Reservation & Customer Bill Generation
Route::get('/reserve', [ReservationBillController::class, 'createReservation'])->name('reservations.create');
Route::get('/tables/{id}/reserve', [ReservationBillController::class, 'createReservation'])->whereNumber('id')->name('tables.reserve');
Route::post('/reserve', [ReservationBillController::class, 'storeReservation'])->name('reservations.store');

// Bills Directory & Printable Invoice
Route::get('/bills', [ReservationBillController::class, 'indexBills'])->name('bills.index');
Route::get('/bills/create', [ReservationBillController::class, 'createBill'])->name('bills.create');
Route::post('/bills', [ReservationBillController::class, 'storeBill'])->name('bills.store');
Route::get('/bills/{id}', [ReservationBillController::class, 'showBill'])->whereNumber('id')->name('bills.show');
Route::patch('/bills/{id}/payment', [ReservationBillController::class, 'updatePaymentStatus'])->whereNumber('id')->name('bills.payment');
Route::delete('/bills/{id}', [ReservationBillController::class, 'destroyBill'])->whereNumber('id')->name('bills.destroy');
