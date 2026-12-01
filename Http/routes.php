<?php

Route::group([
    'middleware' => ['web', 'auth', 'roles'],
    'roles' => ['admin'],
    'namespace' => 'Modules\TicketExporter\Http\Controllers'
], function () {
    Route::get('/ticket-exporter', 'ExportController@index')->name('ticketexporter.index');
    Route::post('/ticket-exporter/download', 'ExportController@download')->name('ticketexporter.download');
});
