<?php

use App\Http\Controllers\Api\Support\ErpTicketController;
use App\Services\Support\Erp\Http\EnforceErpRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Destek: ERP uç noktası (önek: /api/support/v1)
|--------------------------------------------------------------------------
| ERP kurulumları lisans anahtarı + alan adı ile talep açar, listeler ve yanıtlar. Hepsi POST + JSON'dur; kimlik doğrulama
| lisans sunucusunun kendi çözümleyicisiyle yapılır. Oran sınırı, HTTPS ve gövde sınırı `EnforceErpRequest` ara katmanındadır.
| Sözleşme fikstürleri: tests/Feature/Support/Erp/fixtures.
*/

Route::prefix('support/v1')->middleware(EnforceErpRequest::class)->name('support.erp.')->group(function (): void {
    Route::post('tickets', [ErpTicketController::class, 'store'])->name('tickets.store');
    Route::post('tickets/status', [ErpTicketController::class, 'status'])->name('tickets.status');
    Route::post('tickets/{publicId}/replies', [ErpTicketController::class, 'reply'])->whereAlphaNumeric('publicId')->name('tickets.reply');
    Route::post('tickets/{publicId}/messages', [ErpTicketController::class, 'messages'])->whereAlphaNumeric('publicId')->name('tickets.messages');
});
