<?php

//Route::get('attribute-wise-finishes/{file_type}', [App\Http\Controllers\API\SyncWhatsappQuoteFinishes::class, 'attributeWiseFinishes']);
//Route::get('shipment-services', [App\Http\Controllers\API\SyncWhatsappQuoteFinishes::class, 'getShipmentServices']);
//route::any('ordersss', 'App\Http\Controllers\API\OrderController@order');
//route::any('ordersss2', 'App\Http\Controllers\API\OrderController@order2');
//route::get('exhibitions_view/{id}', 'App\Http\Controllers\ExhibitionController@exhibitions_view');
//
//route::get('exhibitions_api', 'App\Http\Controllers\ExhibitionController@api_browse_api');
//route::get('exhibitions_api_detail/{id}', 'App\Http\Controllers\ExhibitionController@api_exhibition_api');
//route::any('store_exhibition_api', 'App\Http\Controllers\ExhibitionController@api_store_api');
//route::any('get_sale_representative/{exhibition_id}', 'App\Http\Controllers\ExhibitionController@getSaleRepresentative');
//route::post('get/customer_card_data', 'App\Http\Controllers\ExhibitionController@getCustomerCardData');
//route::any('exhibition_dic/{key}', 'App\Http\Controllers\ExhibitionController@ex_dictionary');
//route::get('exhibitions_api_detail_new/{id}', 'App\Http\Controllers\ExhibitionController@api_exhibition_api_new');
//    Route::post('/twilio/voice', [\App\Http\Controllers\API\Flutter\VoiceController::class, 'voice']);
//    Route::post('/app/login', [\App\Http\Controllers\API\UserController::class, 'login'])->name('login');
/*******************************/
/*  Twilio Api Authentication  */
/*******************************/
//Route::middleware(\App\Http\Middleware\CORS::class)->group(function () {
//
//    Route::get('/app/check', [\App\Http\Controllers\API\UserController::class, 'check'])->name('check');
//    Route::group(['middleware' => ['auth:api', 'check_device_token']], function () {
//        Route::post('/app/logout', [\App\Http\Controllers\API\UserController::class, 'logout']);
//        Route::group(['prefix' => '/packing-list'], function () {
//            Route::get('/', [\App\Http\Controllers\API\PackingListCartonController::class, 'index']);
//            Route::get('/read/{id}', [\App\Http\Controllers\API\PackingListCartonController::class, 'show']);
//            Route::get('/create', [\App\Http\Controllers\API\PackingListCartonController::class, 'create']);
//            Route::post('/store', [\App\Http\Controllers\API\PackingListCartonController::class, 'store']);
//        });
//    });
//
//    Route::post('/cartons/update-status', [\App\Http\Controllers\API\PackingListCartonController::class, 'update_status']);
//
//});
//Route::get('tag_change_multiple', [\App\Services\Zoho\ZohoLeadsService::class, 'tag_add_multiple']);
//Route::get('sendleadToZohoLeads', [\App\Services\Zoho\ZohoLeadsService::class, 'sendleadToZohoLeads']);
//Route::get('changeLeadOwner_Exhibition', [\App\Services\Zoho\ZohoLeadsService::class, 'changeLeadOwner_Exhibition']);
//Route::get('/bi-annual-invoice-report', [\App\Http\Controllers\API\OrderController::class, 'biAnnualInvoiceReport']);


//FOR ERP
//Route::any('/uploaddieline', [\App\Http\Controllers\WebhookController::class, 'uploadDieline']);
//Route::any('/update-nfc-file', [\App\Http\Controllers\WebhookController::class, 'updateNFCFile']);
//Route::any('/check/upload-data', [\App\Http\Controllers\WebhookController::class, 'checkFile']);
//Route::any('/check/nfc-file-status', [\App\Http\Controllers\WebhookController::class, 'checkNFCFileStatus']);
//Route::any('/approve/artwork', [\App\Http\Controllers\ApprovePdfController::class, 'approveArtwork']);
//
//Route::any('/commercial-order-products', [App\Http\Controllers\API\CommercialOrderController::class, 'index']);
//
//
//route::any('/view-api/attachment', [\App\Http\Controllers\ApprovePdfController::class, 'attachment']);