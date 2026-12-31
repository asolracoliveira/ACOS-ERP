<?php

use App\Modules\Core\Http\Controllers\AttachmentController;
use App\Modules\Core\Http\Controllers\CustomerPrintController;
use App\Modules\Financeiro\Http\Controllers\CardReconciliationReportController;
use App\Modules\OrdemServico\Http\Controllers\ServiceOrderPrintController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/customers/{customer}/print', [CustomerPrintController::class, 'show'])->name('customers.print');
    Route::get('/service-orders/{serviceOrder}/print', [ServiceOrderPrintController::class, 'show'])->name('service-orders.print');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/financeiro/conciliacao-cartoes/relatorio', [CardReconciliationReportController::class, 'download'])->name('card-reconciliations.report');
});
