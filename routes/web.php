<?php

use App\Http\Controllers\UsCustomers\UsCustomerOrderController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController;
use App\Services\Zoho\ZohoAuthService;
use App\Services\Zoho\ZohoUserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsCustomers\UsCustomerController;
use App\Http\Controllers\PendingRequestController;
use App\Http\Controllers\PendingRequestMobileController;
use App\Http\Controllers\ResponsiveController;
use App\Http\Controllers\AllReportController;
use App\Http\Controllers\Twilio\TwilioController;
use App\Http\Controllers\Twilio\TokenController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\Twilio\TwilioReportsController;
use App\Http\Controllers\ApprovePdfController;
use App\Http\Controllers\ArtworkProofController;
use App\Http\Controllers\ArtworkProofV3Controller;
use App\Http\Controllers\Admin\ZohoSignOAuthController;
use App\Http\Controllers\DocuSealController;
use Illuminate\Http\Request;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\Auth\CustomAuthController;
use App\Http\Controllers\InvoiceController;

use App\Http\Controllers\SheetController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Http\Controllers\OrderRefExportController;
use App\Http\Controllers\AdminSettingController;
use App\Http\Controllers\CustomQuoteController;
use App\Http\Controllers\PendingDielineController;
use App\Http\Controllers\SampleRequestController;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\RequestChangeShipmentController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\InvoicePaymentHeadController;
use App\Http\Controllers\PaymentChaseController;
use App\Http\Controllers\WorkOrderTrackerController;
use App\Http\Controllers\ImpUrlController;
use App\Http\Controllers\DieBoardController;
use App\Http\Controllers\FollowUpQuoteController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController;
use App\Http\Controllers\FacilityWiseOrderController;
use App\Http\Controllers\FacilityWiseOrderOrganogramController;
use App\Http\Controllers\TrackingDashboardController;
// use App\Http\Controllers\OrganogramController;
use App\Http\Controllers\UsCustomers\PackingListOrdersByMonthController;
use App\Http\Controllers\UsCustomers\CustomerProductionProductsReportController;
use App\Http\Controllers\UsCustomers\Bak8dProductionOrdersReportController;
use App\Http\Controllers\UsCustomers\CustomerAgingReportController;
use App\Http\Controllers\UsCustomers\ProductionPendingLedgerController;
use App\Http\Controllers\ProductFinishManagerController;
use App\Http\Controllers\UsCustomerOrderFinishController;
use App\Http\Controllers\ChineseLayerController;
use App\Http\Controllers\CliqUserController;
use App\Http\Controllers\DuluxOrderPricingController;
use App\Http\Controllers\MaterialBrowseController;
use App\Http\Controllers\OrderFilterBrowseController;
use App\Http\Controllers\WhatsAppApiController;
use Illuminate\Support\Facades\Log;



Route::post('/save-user-entry', function (Request $request) {
    $filePath = storage_path('user_entries.txt');

    // Ensure the file exists
    if (!File::exists($filePath)) {
        File::put($filePath, ""); // Create empty file if it doesn't exist
    }

    // Read the file to check if entry already exists
    $entries = File::lines($filePath)->toArray();

    $existingEntry = "User Name: {$request->user_name}, User ID: {$request->user_id}";

    foreach ($entries as $entry) {
        if (strpos($entry, $existingEntry) !== false) {
            return response()->json(['status' => 'entry_exists']);
        }
    }

    // Append new entry if it doesn't exist
    $newEntry = "{$existingEntry} - Entry added at " . now() . "\n";
    File::append($filePath, $newEntry);

    // Auth::logout();
    return redirect()->route('voyager.login');

    return response()->json(['status' => 'entry_saved']);
});

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Firebase Cloud Messaging: serve SW with config from .env (avoids "Missing projectId" error)
Route::get('/firebase-messaging-sw.js', function () {
    $config = [
        'apiKey' => config('services.firebase.chat.api_key'),
        'authDomain' => config('services.firebase.chat.auth_domain'),
        'projectId' => config('services.firebase.chat.project_id'),
        'storageBucket' => config('services.firebase.chat.storage_bucket'),
        'messagingSenderId' => config('services.firebase.chat.messaging_sender_id'),
        'appId' => config('services.firebase.chat.app_id'),
        'measurementId' => config('services.firebase.chat.measurement_id'),
    ];
    return response()
        ->view('vendor.voyager.firebase-messaging-sw', ['config' => $config])
        ->header('Content-Type', 'application/javascript')
        ->header('Service-Worker-Allowed', '/')
        ->header('Cache-Control', 'public, max-age=3600'); // 1hr – reduces repeated server hits
})->name('firebase.messaging.sw');

// Live Chat FCM service worker
// Route::get('/live-chat-fcm-sw.js', function () {
//     $firebase = config('services.firebase.live_chat', []);

//     $config = [
//         'apiKey' => $firebase['api_key'] ?? '',
//         'authDomain' => $firebase['auth_domain'] ?? '',
//         'projectId' => $firebase['project_id'] ?? '',
//         'storageBucket' => $firebase['storage_bucket'] ?? '',
//         'messagingSenderId' => $firebase['messaging_sender_id'] ?? '',
//         'appId' => $firebase['app_id'] ?? '',
//         'measurementId' => $firebase['measurement_id'] ?? '',
//     ];
//     return response()
//         ->view('vendor.voyager.live-chat-fcm-sw', ['config' => $config])
//         ->header('Content-Type', 'application/javascript')
//         ->header('Service-Worker-Allowed', '/')
//         ->header('Cache-Control', 'no-cache');
// })->name('live-chat.fcm.sw');

Route::get('/test-zoho', [TwilioController::class, 'sms_view2']);


Route::get('clear', function () {
    $commands = ["cache:clear", "optimize:clear"];
    foreach ($commands as $command) {
        Artisan::call($command);
    }
    return 'cache cleared';
});
Route::get('/update-finishes-order', [\App\Http\Controllers\FinishingOptionController::class, 'update_finishes_order']);

//route::get('customer-orders/{order_id}', [UsCustomerOrderPortalController::class, 'show1']);


Route::get('shipcheck', function () {
    \Artisan::call('command:database_backup');
});
Route::get('noquries', function () {
    \Artisan::call('command:quries');
});
Route::get('dueinvoice', function () {
    \Artisan::call('command:invoice');
});
Route::get('queryinfo', function () {
    \Artisan::call('command:info');
});
Route::get('saleanalysis', function () {
    \Artisan::call('command:analysis');
});
Route::get('overdueclient', function () {
    \Artisan::call('command:client');
});
Route::get('activeagents', function () {
    \Artisan::call('command:agents');
});
Route::get('beastagent', function () {
    \Artisan::call('command:beastagent');
});
Route::get('orderform', function () {
    \Artisan::call('command:form');
});

Route::get('dbbackupstatuschange', function () {
    \Artisan::call('command:change_status');
});

Route::get('dbbackup', function () {
    \Artisan::call('command:database_backup');
});



Route::get('/testbackup', [\App\Http\Controllers\TestBackupController::class, 'index']);
Route::get('/nfc/{id}', [\App\Http\Controllers\ContactFormController::class, 'contact_form']);
Route::get('/processing/{id}', [UsCustomerOrderControllerl::class, 'gettype']);


Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->intended(config('voyager.user.redirect', '/admin'));
    }
    return redirect(url('/admin/login'));
});

// Public device location diagnostic (no auth / not under /admin)
Route::get('/check-location', [\App\Http\Controllers\LocationCheckController::class, 'index']);

Route::get('/responsive', [ResponsiveController::class, 'responsive']);
route::get('us-query-to-quotation/{id}', 'App\Http\Controllers\UsQueryToQuotationController@show');

route::get('/exhibitions_view/{id}', 'App\Http\Controllers\ExhibitionController@exhibitions_view');

Route::prefix("pdf")->group(function () {
    Route::post('/approve-v6/{serial}/approve', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'approveArtwork'])->middleware('throttle:5,10')->name('pdf.approval.v6.approve');
    Route::post('/approve-v6/{serial}/request-changes', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'requestChanges'])->middleware('throttle:10,10')->name('pdf.approval.v6.request-changes');
    Route::get('/approve-v6/{serial}/download', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'downloadPDF'])->name('pdf.approval.v6.download');
    Route::get('/approve-v6/source/file', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'getFile'])->name('pdf.approval.v6.file');
    Route::get('/approve-v6/{serial}/signature/{agreement}/status', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'signatureStatus'])->middleware('throttle:30,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v6.signature-status');
    Route::get('/approve-v6/{serial}/signature/{agreement}/return', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'signReturn'])->middleware('throttle:20,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v6.sign-return');
    Route::get('/approve-v6/{serial}/signature/{agreement}/download/{type}', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'signatureDownload'])->middleware('throttle:30,1')->where(['agreement' => '[A-Fa-f0-9]{64}', 'type' => 'signed|certificate'])->name('pdf.approval.v6.signature-download');
    Route::post('/approve-v5/{serial}/approve', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'approveArtwork'])->middleware('throttle:5,10')->name('pdf.approval.v5.approve');
    Route::post('/approve-v5/{serial}/request-changes', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'requestChanges'])->middleware('throttle:10,10')->name('pdf.approval.v5.request-changes');
    Route::get('/approve-v5/{serial}/download', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'downloadPDF'])->name('pdf.approval.v5.download');
    Route::get('/approve-v5/source/file', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'getFile'])->name('pdf.approval.v5.file');
    Route::get('/approve-v5/{serial}/signature/{agreement}/status', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'signatureStatus'])->middleware('throttle:30,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v5.signature-status');
    Route::get('/approve-v5/{serial}/signature/{agreement}/return', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'signReturn'])->middleware('throttle:20,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v5.sign-return');
    Route::get('/approve-v5/{serial}/signature/{agreement}/download/{type}', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'signatureDownload'])->middleware('throttle:30,1')->where(['agreement' => '[A-Fa-f0-9]{64}', 'type' => 'signed|certificate'])->name('pdf.approval.v5.signature-download');
    Route::get('/approve-v4/{serial?}', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'show'])->name('pdf.approval.v4.show');
    Route::post('/approve-v4/{serial}/approve', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'approveArtwork'])->name('pdf.approval.v4.approve');
    Route::post('/approve-v4/{serial}/request-changes', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'requestChanges'])->name('pdf.approval.v4.request-changes');
    Route::get('/approve-v4/{serial}/download', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'downloadPDF'])->name('pdf.approval.v4.download');
    Route::get('/approve-v4/source/file', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'getFile'])->name('pdf.approval.v4.file');
    Route::get('/approve-v4/{serial}/signature/{agreement}/status', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'signatureStatus'])->middleware('throttle:30,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v4.signature-status');
    Route::get('/approve-v4/{serial}/signature/{agreement}/return', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'signReturn'])->middleware('throttle:20,1')->where('agreement', '[A-Fa-f0-9]{64}')->name('pdf.approval.v4.sign-return');
    Route::get('/approve-v4/{serial}/signature/{agreement}/download/{type}', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'signatureDownload'])->middleware('throttle:30,1')->where(['agreement' => '[A-Fa-f0-9]{64}', 'type' => 'signed|certificate'])->name('pdf.approval.v4.signature-download');
    Route::get('/approve-v3/{serial?}', [ArtworkProofV3Controller::class, 'show'])
        ->name('pdf.approval.v3.show');
    Route::post('/approve-v3/{serial}/approve', [ArtworkProofV3Controller::class, 'approveArtwork'])
        ->name('pdf.approval.v3.approve');
    Route::post('/approve-v3/{serial}/request-changes', [ArtworkProofV3Controller::class, 'requestChanges'])
        ->name('pdf.approval.v3.request-changes');
    Route::get('/approve-v3/{serial}/download', [ArtworkProofV3Controller::class, 'downloadPDF'])
        ->name('pdf.approval.v3.download');
    Route::get('/approve-v3/source/file', [ArtworkProofV3Controller::class, 'getFile'])
        ->name('pdf.approval.v3.file');
    Route::get('/approve-v3/{serial}/signature/{agreement}/status', [ArtworkProofV3Controller::class, 'signatureStatus'])
        ->middleware('throttle:30,1')
        ->where('agreement', '[A-Fa-f0-9]{64}')
        ->name('pdf.approval.v3.signature-status');
    Route::get('/approve-v3/{serial}/signature/{agreement}/return', [ArtworkProofV3Controller::class, 'signReturn'])
        ->middleware('throttle:20,1')
        ->where('agreement', '[A-Fa-f0-9]{64}')
        ->name('pdf.approval.v3.sign-return');
    Route::get('/approve-v3/{serial}/signature/{agreement}/download/{type}', [ArtworkProofV3Controller::class, 'signatureDownload'])
        ->middleware('throttle:30,1')
        ->where(['agreement' => '[A-Fa-f0-9]{64}', 'type' => 'signed|certificate'])
        ->name('pdf.approval.v3.signature-download');

    Route::get('/approve-v2/{serial?}', [ArtworkProofController::class, 'show'])
        ->name('pdf.approval.v2.show');
    Route::post('/approve-v2/{serial}/approve', [ArtworkProofController::class, 'approveArtwork'])
        ->name('pdf.approval.v2.approve');
    Route::post('/approve-v2/{serial}/request-changes', [ArtworkProofController::class, 'requestChanges'])
        ->name('pdf.approval.v2.request-changes');
    Route::get('/approve-v2/{serial}/download', [ArtworkProofController::class, 'downloadPDF'])
        ->name('pdf.approval.v2.download');
    Route::get('/approve-v2/source/file', [ArtworkProofController::class, 'getFile'])
        ->name('pdf.approval.v2.file');

    //
    Route::get('/{serial?}', [ApprovePdfController::class, 'pdf']);
    Route::get('/approve/{serial?}', [ApprovePdfController::class, 'approve_pdf']);
    Route::post('/{serial}/change-status', [ApprovePdfController::class, 'change_status']);
    Route::post('/art/approve/{serial}/change-status', [ApprovePdfController::class, 'approveArtwork']);
    Route::get('/download/{serial}', [ApprovePdfController::class, 'downloadPDF'])->name('pdf.download');
    Route::any('/get/file', [ApprovePdfController::class, 'getFile'])->name('get_file');
});


//Route::any('pdf/get/file',[ApprovePdfController::class,'getFile'])->name('get_file');
Route::get('/test-pdf/{serial?}', [ApprovePdfController::class, 'pdf']);
Route::get('/approve-pdf/{serial?}', [ApprovePdfController::class, 'approve_pdf'])->middleware(['secure_tab_link']);
Route::get('/approve-pdf-v2/{serial?}', [ArtworkProofController::class, 'show'])
    ->middleware(['secure_tab_link'])
    ->name('pdf.approval.v2.secure');
Route::get('/generate-pdf-v2-link', [ArtworkProofController::class, 'generatePdfToken'])
    ->name('pdf.approval.v2.generate-link');
Route::get('/approve-pdf-v3/{serial?}', [ArtworkProofV3Controller::class, 'show'])
    ->middleware(['secure_tab_link'])
    ->name('pdf.approval.v3.secure');
Route::get('/generate-pdf-v3-link', [ArtworkProofV3Controller::class, 'generatePdfToken'])
    ->name('pdf.approval.v3.generate-link');
Route::get('/approve-pdf-v4/{serial?}', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'show'])
    ->middleware(['secure_tab_link'])->name('pdf.approval.v4.secure');
Route::get('/generate-pdf-v4-link', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'generatePdfToken'])
    ->name('pdf.approval.v4.generate-link');
Route::get('/approve-pdf-v5/{serial}', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'show'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('pdf.approval.v5.secure');
Route::get('/approve-pdf-v6/{serial}', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'show'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('pdf.approval.v6.secure');
// Open (signed) link: customer-wise orders in production and not yet delivered
Route::get('/customer-production-orders/{customer}', [\App\Http\Controllers\CustomerProductionOrdersController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])
    ->whereNumber('customer')
    ->name('customer.production-orders.public');
// Route::get('/approve-pdf/ok/{serial?}', [ApprovePdfController::class, 'approve_pdf'])->middleware(['secure_tab_link']);
Route::get('/generate-pdf-link', [ApprovePdfController::class, 'generatePdfToken']);
//Route::get('/approve-pdf2/{serial?}', 'App\Http\Controllers\TestingController@approve_pdf2');


route::get('/exhibitions', 'App\Http\Controllers\ExhibitionController@api_browse');
route::get('/exhibition_detail/{id}', 'App\Http\Controllers\ExhibitionController@api_exhibition');
route::any('/store_exhibition', 'App\Http\Controllers\ExhibitionController@api_store');

Route::get('/recording-logs/{id}', 'App\Http\Controllers\Twilio\TwilioController@recording_logs')->name('recording-logs');
Route::get('/download-processing-file/{query_number}', [UsCustomerOrderControllerl::class, 'downloadProcessingFile']);

// Route::get('organogram', [OrganogramController::class, 'index'])->name('organogram');
// Route::get('organogram/data', [OrganogramController::class, 'data'])->name('organogram.data');
// Route::get('organogram/photo/{id}', [OrganogramController::class, 'photo'])->name('organogram.photo');

Route::get('facility-wise-orders/organogram', [FacilityWiseOrderOrganogramController::class, 'index'])
        ->name('facility-wise-orders.organogram');
    Route::get('facility-wise-orders/organogram/data', [FacilityWiseOrderOrganogramController::class, 'data'])
        ->name('facility-wise-orders.organogram.data');


Route::middleware(['url_access_check', "checkRequestMethodAccess"])->prefix('admin')->group(function () {
    // Register before Voyager so logged-in users go to dashboard, not login form.
    Route::get('login', function () {
        if (Auth::check()) {
            return redirect()->intended(config('voyager.user.redirect', '/admin'));
        }
        return view('vendor.voyager.login');
    })->middleware('guest')->name('voyager.login.get');

    // Before Voyager resource so /shipment-tags/v2 and /browse-data are not captured as {id}.
    Route::get('shipment-tags/browse-data', [\App\Http\Controllers\ShipmentTagController::class, 'browseData'])
        ->name('voyager.shipment-tags.browse-data');
    Route::get('shipment-tags/v2', [\App\Http\Controllers\ShipmentTagController::class, 'indexV2'])
        ->name('voyager.shipment-tags.v2');

    Voyager::routes();

    Route::post('profile/timezone', [\App\Http\Controllers\ProfileTimezoneController::class, 'update'])
        ->middleware('admin.user')
        ->name('voyager.profile.timezone');
    Route::get('die-boards/subcategory-labels/{order_sub_category}', [DieBoardController::class, 'subcategoryLabels'])
        ->name('die-boards.subcategory-labels');
    Route::resource('die-boards', DieBoardController::class)->names([
        'index' => 'voyager.die-boards.index',
        'create' => 'voyager.die-boards.create',
        'store' => 'voyager.die-boards.store',
        'show' => 'voyager.die-boards.show',
        'edit' => 'voyager.die-boards.edit',
        'update' => 'voyager.die-boards.update',
        'destroy' => 'voyager.die-boards.destroy',
    ]);


Route::prefix('integrations/docuseal')->group(function () {
    Route::get('/', [DocuSealController::class, 'index'])->name('admin.docuseal.index');
    Route::post('/submissions', [DocuSealController::class, 'send'])->name('admin.docuseal.submissions.store');
    Route::post('/submissions/pdf', [DocuSealController::class, 'sendPdf'])->name('admin.docuseal.submissions.pdf');
    Route::post('/proofs/{serial}', [DocuSealController::class, 'sendProof'])->name('admin.docuseal.proofs.send');
    Route::post('/submissions/{id}/archive', [DocuSealController::class, 'archiveSubmission'])->name('admin.docuseal.submissions.archive');
    Route::post('/templates/{id}/archive', [DocuSealController::class, 'archiveTemplate'])->name('admin.docuseal.templates.archive');
});

Route::prefix('integrations/zoho-sign')->group(function () {
    Route::get('/', [ZohoSignOAuthController::class, 'status'])->name('admin.zoho-sign.status');
    Route::get('/connect', [ZohoSignOAuthController::class, 'connect'])->name('admin.zoho-sign.connect');
    Route::get('/callback', [ZohoSignOAuthController::class, 'callback'])->name('admin.zoho-sign.callback');
    Route::post('/disconnect', [ZohoSignOAuthController::class, 'disconnect'])->name('admin.zoho-sign.disconnect');
    Route::post('/settings', [ZohoSignOAuthController::class, 'saveSettings'])->name('admin.zoho-sign.settings.save');
    Route::post('/settings/import-env', [ZohoSignOAuthController::class, 'importFromEnv'])->name('admin.zoho-sign.settings.import-env');
    Route::post('/clients', [ZohoSignOAuthController::class, 'storeClient'])->name('admin.zoho-sign.clients.store');
    Route::put('/clients/{profile}', [ZohoSignOAuthController::class, 'updateClient'])->name('admin.zoho-sign.clients.update');
    Route::post('/clients/{profile}/activate', [ZohoSignOAuthController::class, 'activateClient'])->name('admin.zoho-sign.clients.activate');
    Route::delete('/clients/{profile}', [ZohoSignOAuthController::class, 'destroyClient'])->name('admin.zoho-sign.clients.destroy');
});

    Route::prefix('follow-up-quotes')->group(function () {
        Route::get('get/data', [FollowUpQuoteController::class, 'data']);
    });

    Route::get('download-last-500-backup', [TwilioController::class, 'downloadLast500Backup']);

    Route::middleware("check_login")->group(function () {

        Route::get('tracking-dashboard', [TrackingDashboardController::class, 'index'])->name('admin.tracking-dashboard');

        Route::get('whatsapp-api', [WhatsAppApiController::class, 'index'])->name('admin.whatsapp-api.index');
        Route::post('whatsapp-api/call', [WhatsAppApiController::class, 'call'])->name('admin.whatsapp-api.call');

        Route::get('materials/data', [MaterialBrowseController::class, 'data'])->name('admin.materials.data');
        Route::post('materials/{id}/tags', [MaterialBrowseController::class, 'saveTags'])->name('admin.materials.tags.save');
        Route::get('materials', [MaterialBrowseController::class, 'browse'])->name('admin.materials.browse');

        Route::prefix('order-filter-browse')->group(function () {
            Route::get('/', [OrderFilterBrowseController::class, 'browse'])->name('admin.order-filter-browse');
            Route::get('/options', [OrderFilterBrowseController::class, 'options'])->name('admin.order-filter-browse.options');
            Route::get('/data', [OrderFilterBrowseController::class, 'data'])->name('admin.order-filter-browse.data');
        });

        Route::prefix('erp-reports/get')->name('admin.erp-reports.')->group(function () {
            Route::get('/summary', [\App\Http\Controllers\ErpReportController::class, 'summary'])->name('summary');
            Route::get('/invoices', [\App\Http\Controllers\ErpReportController::class, 'invoices'])->name('invoices');
            Route::get('/orders', [\App\Http\Controllers\ErpReportController::class, 'orders'])->name('orders');
            Route::get('/top-products', [\App\Http\Controllers\ErpReportController::class, 'topProducts'])->name('top-products');
            Route::get('/top-customers', [\App\Http\Controllers\ErpReportController::class, 'topCustomers'])->name('top-customers');
            Route::get('/export', [\App\Http\Controllers\ErpReportController::class, 'export'])->name('export');
        });

        Route::get('google-sheets/finishing-prices-sync', [\App\Http\Controllers\API\GoogleSheetController::class, 'finishingPricesSheetSyncPage'])
            ->name('admin.google-sheets.finishing-prices-sync');

        Route::get('get-products-by-file-type', [\App\Http\Controllers\FinishingOptionController::class, 'getProductsByFileType']);

        Route::prefix('product-finish-manager')->group(function () {
            Route::get('/', [ProductFinishManagerController::class, 'index'])->name('admin.product-finish-manager.index');
            Route::get('category-data', [ProductFinishManagerController::class, 'categoryData'])->name('admin.product-finish-manager.category-data');
            Route::post('toggle', [ProductFinishManagerController::class, 'toggleFinish'])->name('admin.product-finish-manager.toggle');
            Route::post('sync', [ProductFinishManagerController::class, 'syncProductFinishes'])->name('admin.product-finish-manager.sync');
            Route::post('sync-finish-products', [ProductFinishManagerController::class, 'syncFinishProducts'])->name('admin.product-finish-manager.sync-finish-products');
        });

        Route::get('packing-list-orders-by-month', [PackingListOrdersByMonthController::class, 'index'])
            ->name('admin.packing-list-orders-by-month');

        Route::prefix('us-customer-order-finishes')->group(function () {
            Route::get('/', [UsCustomerOrderFinishController::class, 'index'])->name('admin.us-customer-order-finishes.index');
            Route::get('search-orders', [UsCustomerOrderFinishController::class, 'searchOrders'])->name('admin.us-customer-order-finishes.search-orders');
            Route::get('{orderId}/finishes', [UsCustomerOrderFinishController::class, 'getFinishes'])->name('admin.us-customer-order-finishes.get-finishes');
        });

        Route::prefix('chinese-layers')->group(function () {
            Route::get('/', [ChineseLayerController::class, 'index'])->name('admin.chinese-layers.index');
            Route::get('{layerId}/details', [ChineseLayerController::class, 'getDetails'])->name('admin.chinese-layers.details');
        });

        Route::get('active-customer-list', [\App\Http\Controllers\ActiveCustomerListController::class, 'index'])
            ->name('admin.active-customer-list.index');
        Route::get('active-customer-list/export-csv', [\App\Http\Controllers\ActiveCustomerListController::class, 'exportCsv'])
            ->name('admin.active-customer-list.export-csv');

        Route::get('lead-customers', [\App\Http\Controllers\LeadCustomerController::class, 'index'])
            ->name('admin.lead-customers.index');
        Route::get('lead-customers/matches', [\App\Http\Controllers\LeadCustomerController::class, 'matches'])
            ->name('admin.lead-customers.matches');
        Route::post('lead-customers/assign-exhibition', [\App\Http\Controllers\LeadCustomerController::class, 'assignExhibition'])
            ->name('admin.lead-customers.assign-exhibition');
        Route::get('lead-customers/exhibitions', [\App\Http\Controllers\LeadCustomerController::class, 'exhibitionReport'])
            ->name('admin.lead-customers.exhibitions');
        Route::get('lead-customers/exhibitions/{id}', [\App\Http\Controllers\LeadCustomerController::class, 'exhibitionReportShow'])
            ->name('admin.lead-customers.exhibitions.show');

        Route::get('order-refs-export/csv', [OrderRefExportController::class, 'exportCsv'])
            ->name('admin.order-refs-export.csv');

        Route::get('canada-show-report', [\App\Http\Controllers\CanadaShowReportController::class, 'index'])
            ->name('admin.canada-show-report.index');
        Route::get('canada-show-report/export-csv', [\App\Http\Controllers\CanadaShowReportController::class, 'exportCsv'])
            ->name('admin.canada-show-report.export-csv');

        Route::get('ecomm-lead-conversion-report', [\App\Http\Controllers\EcommLeadConversionReportController::class, 'index'])
            ->name('admin.ecomm-lead-conversion-report.index');
        Route::get('ecomm-lead-conversion-report/export-excel', [\App\Http\Controllers\EcommLeadConversionReportController::class, 'exportExcel'])
            ->name('admin.ecomm-lead-conversion-report.export-excel');

        Route::get('first-time-quotation-report', [\App\Http\Controllers\FirstTimeQuotationReportController::class, 'index'])
            ->name('admin.first-time-quotation-report.index');
        Route::get('first-time-quotation-report/export-csv', [\App\Http\Controllers\FirstTimeQuotationReportController::class, 'exportCsv'])
            ->name('admin.first-time-quotation-report.export-csv');

        Route::get('customer-channel-sales-report', [\App\Http\Controllers\CustomerChannelSalesReportController::class, 'index'])
            ->name('admin.customer-channel-sales-report.index');
        Route::get('customer-channel-sales-report/export-csv', [\App\Http\Controllers\CustomerChannelSalesReportController::class, 'exportCsv'])
            ->name('admin.customer-channel-sales-report.export-csv');

        Route::get('ecom-role-conversion', [\App\Http\Controllers\EcomRoleConversionController::class, 'index'])
            ->name('admin.ecom-role-conversion.index');
        Route::post('ecom-role-conversion/convert', [\App\Http\Controllers\EcomRoleConversionController::class, 'convert'])
            ->name('admin.ecom-role-conversion.convert');
        Route::post('ecom-role-conversion/sync', [\App\Http\Controllers\EcomRoleConversionController::class, 'sync'])
            ->name('admin.ecom-role-conversion.sync');

        Route::get('mylor-bag-price-variance-report', [\App\Http\Controllers\MylorBagPriceVarianceReportController::class, 'index'])
            ->name('admin.mylor-bag-price-variance-report.index');
        Route::get('mylor-bag-price-variance-report/export-csv', [\App\Http\Controllers\MylorBagPriceVarianceReportController::class, 'exportCsv'])
            ->name('admin.mylor-bag-price-variance-report.export-csv');

        Route::get('mylar-bag-production-report', [\App\Http\Controllers\MylarBagProductionReportController::class, 'index'])
            ->name('admin.mylar-bag-production-report.index');
        Route::get('mylar-bag-production-report/export-csv', [\App\Http\Controllers\MylarBagProductionReportController::class, 'exportCsv'])
            ->name('admin.mylar-bag-production-report.export-csv');

        Route::prefix('estimation-ai-dataset')->name('admin.estimation-ai-dataset.')
            ->controller(\App\Http\Controllers\EstimationAiDatasetController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/export-report', 'exportReport')->name('export-report');
                Route::post('/export-quoted-orders-report', 'exportQuotedOrdersReport')->name('export-quoted-orders-report');
                Route::get('/export/customers', 'exportCustomers')->name('export.customers');
                Route::get('/export/sales-reps', 'exportSalesReps')->name('export.sales-reps');
                Route::get('/export/quote-versions', 'exportQuoteVersions')->name('export.quote-versions');
                Route::get('/export/quote-outcomes', 'exportQuoteOutcomes')->name('export.quote-outcomes');
                Route::get('/export/all', 'exportAll')->name('export.all');
            });

        Route::prefix('dulux-order-pricing')->name('admin.dulux-order-pricing.')
            ->controller(DuluxOrderPricingController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/china-ledger', 'chinaLedger')->name('china-ledger');
                Route::post('/china-ledger/data', 'chinaLedgerData')->name('china-ledger.data');
                Route::post('/china-ledger/excel', 'chinaLedgerExcel')->name('china-ledger.excel');
                Route::post('/china-ledger/match-specs', 'chinaLedgerMatchSpecs')->name('china-ledger.match-specs');
                Route::post('/import', 'import')->name('import');
                Route::post('/update-combines', 'updateCombines')->name('update-combines');
                Route::post('/split', 'split')->name('split');
                Route::post('/unsplit', 'unsplit')->name('unsplit');
                Route::post('/update-running-meter', 'updateRunningMeter')->name('update-running-meter');
                Route::post('/reset-running-meter', 'resetRunningMeter')->name('reset-running-meter');
                Route::post('/set-verification', 'setVerification')->name('set-verification');
                Route::get('/download-pricing-data', 'makePricingDataForOrders')->name('download-pricing-data');
                Route::get('/download-pricing-file', 'downloadPricingFile')->name('download-pricing-file');
                Route::get('/{table}/{id}/logs', 'logs')->where(['table' => 'dulux_\d{4}_\d{2}', 'id' => '\d+'])->name('logs');
            });

        Route::get('custom-mylar-bag-queries', [\App\Http\Controllers\API\CustomMylarBagController::class, 'mylarBagQueriesBrowse'])
            ->name('admin.custom-mylar-bag-queries.index');

        Route::get('customer-production-products-report', [CustomerProductionProductsReportController::class, 'index'])
            ->name('admin.customer-production-products-report');
        Route::get('customer-production-products-report/export-csv', [CustomerProductionProductsReportController::class, 'exportCsv'])
            ->name('admin.customer-production-products-report.export-csv');
        Route::get('customer-production-products-report/print-pdf', [CustomerProductionProductsReportController::class, 'printPdf'])
            ->name('admin.customer-production-products-report.print-pdf');
        Route::get('bak8d-production-orders-report', [Bak8dProductionOrdersReportController::class, 'index'])
            ->name('admin.bak8d-production-orders-report');
        Route::get('bak8d-production-orders-report/export-csv', [Bak8dProductionOrdersReportController::class, 'exportCsv'])
            ->name('admin.bak8d-production-orders-report.export-csv');
        Route::get('bak8d-production-orders-report/export-excel', [Bak8dProductionOrdersReportController::class, 'exportExcel'])
            ->name('admin.bak8d-production-orders-report.export-excel');
        Route::get('customer-aging-report', [CustomerAgingReportController::class, 'index'])
            ->name('admin.customer-aging-report');
        Route::get('customer-aging-report/print-pdf', [CustomerAgingReportController::class, 'printPdf'])
            ->name('admin.customer-aging-report.print-pdf');
        Route::get('customer-conversion', [\App\Http\Controllers\CustomerConversionController::class, 'index'])
            ->name('admin.customer-conversion.index');
        Route::get('customer-conversion/previous-assignees', [\App\Http\Controllers\CustomerConversionController::class, 'previousAssignees'])
            ->name('admin.customer-conversion.previous-assignees');
        Route::get('customer-conversion/export-csv', [\App\Http\Controllers\CustomerConversionController::class, 'exportCsv'])
            ->name('admin.customer-conversion.export-csv');
        Route::post('customer-conversion/{customerId}/assign', [\App\Http\Controllers\CustomerConversionController::class, 'assignSaleRep'])
            ->name('admin.customer-conversion.assign');

        Route::get('dispute-customers', [\App\Http\Controllers\UsCustomers\DisputeCustomerController::class, 'index'])
            ->name('admin.dispute-customers.index');
        Route::post('dispute-customers/{id}/resolve', [\App\Http\Controllers\UsCustomers\DisputeCustomerController::class, 'resolve'])
            ->name('admin.dispute-customers.resolve');
        Route::post('dispute-customers/{id}/recheck', [\App\Http\Controllers\UsCustomers\DisputeCustomerController::class, 'recheck'])
            ->name('admin.dispute-customers.recheck');
        Route::post('dispute-customers/{id}/inactive', [\App\Http\Controllers\UsCustomers\DisputeCustomerController::class, 'inactive'])
            ->name('admin.dispute-customers.inactive');
        Route::get('production-pending-ledger', [ProductionPendingLedgerController::class, 'index'])
            ->name('admin.production-pending-ledger');
        Route::get('colorwing-material-stock/orders', [\App\Http\Controllers\ColorwingMaterialStockController::class, 'orders'])
            ->name('admin.colorwing-material-stock.orders');
        Route::get('colorwing-material-stock/order-use', [\App\Http\Controllers\ColorwingMaterialStockController::class, 'orderUse'])
            ->name('admin.colorwing-material-stock.order-use');
        Route::get('colorwing-material-stock/order-plan', [\App\Http\Controllers\ColorwingMaterialStockController::class, 'orderPlan'])
            ->name('admin.colorwing-material-stock.order-plan');
        Route::get('colorwing-material-stock', [\App\Http\Controllers\ColorwingMaterialStockController::class, 'index'])
            ->name('admin.colorwing-material-stock');
        Route::get('colorwing-pending', [\App\Http\Controllers\ProductionController::class, 'colorwingPending'])
            ->name('admin.colorwing-pending');

        Route::get('quote-change-requests', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'index'])
            ->name('voyager.quote-change-requests.index');
        Route::get('quote-change-requests/create/{query}', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'create'])
            ->name('voyager.quote-change-requests.create');
        Route::post('quote-change-requests', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'store'])
            ->name('voyager.quote-change-requests.store');
        Route::get('quote-change-requests/{id}', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'show'])
            ->name('voyager.quote-change-requests.show');
        Route::post('quote-change-requests/{id}/approve', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'approve'])
            ->name('voyager.quote-change-requests.approve');
        Route::post('quote-change-requests/{id}/reject', [\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class, 'reject'])
            ->name('voyager.quote-change-requests.reject');

        Route::post('update-invoice-shipment-service/{invoice_id}/{ups_shipment_service_id}/{invoice_type}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'updateInvoiceShipmentService']);



        Route::post('users/{user_id}/update-color', [\App\Http\Controllers\API\UserController::class, 'updateUserColor']);
        Route::get('user-assign-color-view', [\App\Http\Controllers\API\UserController::class, 'usersAssignColorView']);
        Route::get('user-assign-color-fragments', [\App\Http\Controllers\API\UserController::class, 'usersAssignColorFragments']);


        Route::post('update-show-dimensions/{status}', [UsCustomerOrderControllerl::class, 'updateShowDimension']);
        Route::get('fetch-zoho-contacts', [\App\Http\Controllers\Auth\ZohoController::class, 'fetchZohoContacts']);
        Route::get('pdf/update-designer', [PdfController::class, 'updateDesigner']);
        Route::any('add_diepdf/{id}', [\App\Http\Controllers\PendingDielineController::class, 'add_diepdf']);
        Route::get('die_pdf/{id}', [\App\Http\Controllers\PendingDielineController::class, 'die_pdf']);

        Route::get('/project/{serial}/create', function () {
            return 12;
        });

        Route::any('send-order-in-color-wing/{id}', [\App\Http\Controllers\ColorWingController::class, 'sendOrderColorWing']);
        Route::get('get-order-form-chat/{orderForm}', [\App\Http\Controllers\CommentController::class, 'getOrderFormChat']);
        Route::get('customer-orders-view/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'show']);
        Route::post('get-module-references/{module}', [\App\Http\Controllers\PendingApprovalController::class, 'getModuleReferences']);
        Route::post('get-module-reference-available-statuses/{module}/{module_id}', [\App\Http\Controllers\PendingApprovalController::class, 'getModuleReferenceAvailableStatuses']);

        Route::prefix("pending-approvals")->group(function () {
            Route::get('{id}/multiple-shipment-addresses', [\App\Http\Controllers\PendingApprovalController::class, 'showMultipleShipmentAddresses'])
                ->name('voyager.pending-approvals.multiple-shipment-addresses');
            Route::post('{id}/{status}', [\App\Http\Controllers\PendingApprovalController::class, 'changeStatus']);
            Route::get('{id}/check/approval-status', [\App\Http\Controllers\PendingApprovalController::class, 'checkApprovalStatus']);
            Route::get('{id}/get/address-change-details', [\App\Http\Controllers\PendingApprovalController::class, 'getAddressChangeDetails']);
            Route::get('get/data-table', [\App\Http\Controllers\PendingApprovalController::class, 'getDataTable']);
            Route::get('get/tab-counts', [\App\Http\Controllers\PendingApprovalController::class, 'getTabCounts']);
        });

        // Generic count endpoint for history badges
        Route::get('get-history-count/{type}', [\App\Http\Controllers\PendingApprovalController::class, 'getHistoryCount']);

        Route::prefix("invoice-payments")->group(function () {
            Route::post('update/month', [\App\Http\Controllers\InvoicePaymentController::class, 'updateMonth']);
        });

        Route::prefix("invoice-payment-heads")->group(function () {
            Route::get('get/table-data', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'getTableData']);
        });

        Route::prefix("invoice-weekly-pos")->group(function () {
            Route::get('get/table-data', [\App\Http\Controllers\InvoiceWeeklyPoController::class, 'getTableData']);
            Route::get('download/all', [\App\Http\Controllers\InvoiceWeeklyPoController::class, 'downloadAll']);
            Route::get('{id}/details', [\App\Http\Controllers\InvoiceWeeklyPoController::class, 'getDetails']);
            Route::get('{id}/pdf', [\App\Http\Controllers\InvoiceWeeklyPoController::class, 'showPdf']);
        });

        Route::get('get-menu-list', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getMenuList']);

        Route::post('/change-layout', [\App\Http\Controllers\AllAppController::class, "change_layout"])->name("chang-layout");
        Route::get('/tracking/{id}/edit', 'App\Http\Controllers\UsCustomers\UsShipmentTrackingController@edit_tracking');
        Route::post('/tracking/{packing_id}/update', 'App\Http\Controllers\UsCustomers\UsShipmentTrackingController@update_tracking');
        Route::delete('/us-order-packing-list/delete', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@delete');


        Route::get('/customer-orders/send_for_production/{id}/edit', 'App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController@send_for_production');
        Route::post('/customer-orders/send_for_production_update/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController@send_for_production_update');



        Route::get('/send/commercial/{id}/order', 'App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController@sendCommercialOrder');
        Route::get('/send_combination_production/{combinationid}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController@sendCombinationForProduction');
        Route::get('/user_log/{file}/file_content', [\App\Http\Controllers\UserLogController::class, 'getFileContent']);

        route::get('/paymentlink', [\App\Http\Controllers\stripe\CreatePaymentLinkController::class, 'index']);
        route::post('/createpaymentlink', [\App\Http\Controllers\stripe\CreatePaymentLinkController::class, 'CreatePaymentLink']);


        route::get('/startpdf', [PdfController::class, 'startpdf']);
        route::get('/customer/change_status/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'change_status']);
        route::get('/customer_shipto/change_status/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'change_status2']);
        route::post('/change/dynamic/customer-status', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'changeDynamicStatus']);
        route::get('/get/sale_reps/{customer_id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getSaleRep']);
        route::post('/cahnge/customer/rep', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'changeCustomerRep']);
        Route::get('us-customers/{id}/transfer-owner', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'transferOwnerForm'])
            ->name('admin.us-customers.transfer-owner.form');
        Route::post('us-customers/{id}/transfer-owner', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'transferOwner'])
            ->name('admin.us-customers.transfer-owner');
        Route::get('us-customers/{id}/clone-print247', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'cloneToPrint247Form'])
            ->name('admin.us-customers.clone-print247.form');
        Route::post('us-customers/{id}/clone-print247', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'cloneToPrint247'])
            ->name('admin.us-customers.clone-print247');

        //customer report Routes
        route::get('/customer/{customer_report}/report', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'customerReport']);
        route::get('/getorder/{order_id}/detail', [\App\Http\Controllers\UsCustomers\UsCustomerOrderController::class, 'getOrderDetails']);
        route::get('/get/{user_id}/{phone}/chat', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getUserChat']);
        route::get('/get/shipmet/{us_shipment_tracking}/detail', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getShipmentDetail']);
        route::get('/get/multilinechart/customer/{customer_report}/data/{filter}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getMultiChartData']);


        route::get('/estimatepaymentlink/{id}', [\App\Http\Controllers\estimate\CreatePaymentLinkController::class, 'index']);
        route::post('/estimatecreatepaymentlink', [\App\Http\Controllers\estimate\CreatePaymentLinkController::class, 'CreatePaymentLink']);


        //          Us Customer Order
        route::get('down', [\App\Http\Controllers\SiteDownController::class, 'down']);
        route::any('us-customer-order/create_order', [UsCustomerOrderController::class, 'create_order']);
        route::get('customer-orders/{order_id}/reverse-order', [UsCustomerOrderController::class, 'reverseOrderToPending']);
        route::get('customer-orders/{order_id}/reverse-order-to-qc', [UsCustomerOrderController::class, 'reverseOrderToArtworkQC']);
        route::any('us-customer-order/{id}/download_pdf', [UsCustomerOrderController::class, 'download_pdf']);
        route::post('us-customer-order/share_on_whatsapp/share', [UsCustomerOrderController::class, 'share_on_whatsapp']);
        Route::prefix('us-order-packing-lists')->group(function () {
            Route::get('get/data-table', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'getTableData']);
            Route::post('share_on_whatsapp/share', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'share_on_whatsapp']);
            Route::get('get-packing-lists/{customer_id}', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'getPackingListsForMerge']);
            Route::post('merge', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'mergePackingLists']);
        });
        //    route::get('us-order-packing-lists/{packing_list_id}/{detail_id}/{carton}', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'carton_transaction']);
        //    route::post('us-order-packing-lists/update-carton', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'update_carton_transaction']);

        Route::post('send-to-third-party-notification/{queryId}', [UsCustomerOrderControllerl::class, 'sendToThirdPartyNotification']);

        Route::post('customer-order-view/{id}/approve-by-manager', [UsCustomerOrderPortalController::class, 'approveByManager']);



        Route::prefix("us-estimate-invoice")->group(function () {
            Route::get('get/table-data', 'App\Http\Controllers\UsEstimateInvoiceController@getTableData');
            route::get('order/{id}', 'App\Http\Controllers\UsEstimateInvoiceController@viewOrder');
            route::get('shipping/rate', 'App\Http\Controllers\UsEstimateInvoiceController@shipratecalculate');
            route::get('shipping-calculate-view/{id}', 'App\Http\Controllers\UsEstimateInvoiceController@shipCalculateView');
            Route::any('create_form', 'App\Http\Controllers\UsEstimateInvoiceController@store');
            route::get('{id}/download_pdf', 'App\Http\Controllers\UsEstimateInvoiceController@download_pdf');
            Route::get('{id}/confirm-shipment-address', 'App\Http\Controllers\UsEstimateInvoiceController@confirmShipmentAddress');
            Route::post('{id}/update-shipment-address', 'App\Http\Controllers\UsEstimateInvoiceController@updateShipmentAddress');
            Route::post('{id}/status', 'App\Http\Controllers\UsEstimateInvoiceController@updateStatus');
            Route::post('{id}/shipping-update', 'App\Http\Controllers\UsEstimateInvoiceController@updateShippingPrice');
            Route::post('{id}/shipping-cancel', 'App\Http\Controllers\UsEstimateInvoiceController@cancelShippingCalculate');
        });

        Route::any('create_estimate/{id}/', 'App\Http\Controllers\UsEstimateInvoiceController@createEstimateInvoiceView');
        Route::any('estimate_invoice/{id}/edit', 'App\Http\Controllers\UsEstimateInvoiceController@edit');
        Route::any('create_estimate/{id}/update', 'App\Http\Controllers\UsEstimateInvoiceController@update');
        // Old Invoice Way


        route::get('commercial-invoice/order/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@viewOrder');
        route::get('get-customer-invoices-for-merge/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@getCustomerInvoices');
        route::get('merge_invoice/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@merge_invoice');
        route::post('merge_submit', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@merge_submit');
        route::get('create_work_order/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@create_work_order');
        //        route::get('add_dieline_qc/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@add_dieline_qc');
        route::any('pdf_submit/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@pdf_submit');
        route::any('dieline_submit/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@dieline_submit');
        //        Route::get('/add_oddo/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'add_oddo']);
        Route::post('/oddo_update/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'odd_update']);
        Route::post('/customer-invoice-in-oddo/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'customer_invoice_in_oddo']);
        Route::get("change-address/{type}/{id}", [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'changeAddress']);
        Route::post("change-address-post/{type}/{id}", [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'changeAddressPost']);
        Route::get("destroy-protect/{id}", [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'destroyProtect']);
        Route::post("destroy-protect/{id}", [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'dfcompestroyProtectPost']);
        Route::get('/export_csv_report', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'export_csv_report']);
        Route::get('/qr-code-report', [AllReportController::class, 'qrCodeReport']);
        Route::get('/unique-sizes-report', [AllReportController::class, 'uniqueSizesReport']);
        Route::get('/blister-double-tap-report', [AllReportController::class, 'blisterDoubleTapReport']);
        Route::get('/blister-double-tap-report/export-excel', [AllReportController::class, 'exportBlisterDoubleTapReport']);
        Route::get('/blister-double-tap-report/export-pdf', [AllReportController::class, 'exportBlisterDoubleTapReportPdf']);
        Route::get('/blister-double-tap-report/export-sales-rep-customer-csv', [AllReportController::class, 'exportBlisterSalesRepCustomerCsv']);
        Route::get('get/filters-data', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'getFiltersData']);
        //        Route::get('complete_order_edit/{id}/edit', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'complete_order_edit']);
        Route::post('/commercial-orders/store-work-order/{invoice_id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'pdf_submit_second']);
        //        route::get('odoo-pending-invoices', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@odoo_pending_invoices');
        route::get('/us_estimated_invoice/check/invoice/{invoice_id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@checkInvoiceReceipt');
        Route::post('/user_post_invoice/{id}/update', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'user_post_invoice']);
        route::get('/us_estimated_invoice/change/payment_status/{invoice_id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@changePaymentStatus');
        route::post('/us_estimated_invoice/change/payment_status/{invoice_id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@updatePaymentStatus');
        route::post('/us_estimated_invoice/detail/delete', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@deleteInvoiceDetailPayment');
        Route::get('/add_discount/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@add_discount');
        Route::post('/update_discount/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController@update_discount');


        // New Invoice Way
        Route::prefix("query-account")->group(function () {
            Route::post('{id}/request-for-cancel', [InvoiceController::class, 'requestForCancel']);
            Route::post('{id}/request-cancel-to-accounts', [InvoiceController::class, 'requestCancelToAccounts']);
            Route::get('designs-from-inv-detail/{detail_id}', [InvoiceController::class, 'fetchDesignsFromInvDetail']);
            Route::post('proceed-with-manual-design/{detail_id}', [InvoiceController::class, 'proceedWithManualDesign']);



            Route::post('{id}/approve-merge-invoice', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'approveMergeInvoice']);
            Route::post('{id}/cancel-merge-invoice', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'cancelMergeInvoice']);
            Route::post('{id}/add-discount', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'addDiscount']);
            Route::post('{id}/add-adjustments', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'addAdjustments']);
            Route::post('{id}/remove-adjustments', [\App\Http\Controllers\InvoiceAdjustmentController::class, 'removeFromInvoice']);
            Route::post('{id}/save-odoo-number', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'saveOdooNumber']);
            Route::get('{id}/get-orders-for-removal', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'getOrdersForRemoval']);
            Route::post('{id}/remove-orders', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'removeOrders']);
            Route::get('get/table-data', [\App\Http\Controllers\UsCustomers\UsCustomerOrderAccountController::class, 'getTableData']);
        });

        // Motivational Quotes Routes
        Route::prefix("motivational-quotes")->group(function () {
            Route::get('get/table-data', [\App\Http\Controllers\MotivationalQuotesController::class, 'getTableData']);
            Route::post('{id}/toggle-status', [\App\Http\Controllers\MotivationalQuotesController::class, 'toggleStatus']);
            Route::post('{id}/change-department', [\App\Http\Controllers\MotivationalQuotesController::class, 'changeDepartment']);
        });

        // New Invoice Way
        Route::prefix("request-change-shipments")->group(function () {
            Route::post('{id}/reject', [RequestChangeShipmentController::class, 'reject']);
            //            Route::get('{id}/approve', [RequestChangeShipmentController::class, 'approve']);
        });

        Route::prefix("productions")->group(function () {
            Route::post('{id}/status', 'App\Http\Controllers\ProductionController@updateStatus');
            Route::get('{serial}/upload-artwork', 'App\Http\Controllers\ProductionController@uploadArtwork');
            Route::post('{serial}/attach-file-links', 'App\Http\Controllers\ProductionController@attachFileLinks');
            Route::post('{id}/save-firebase-urls', 'App\Http\Controllers\ProductionController@saveFirebaseUrls');
            Route::get('{id}/order-sku-roll-details', 'App\Http\Controllers\ProductionController@getOrderSkuRollDetails');
            Route::get('{id}/mold-stock-skus', 'App\Http\Controllers\ProductionController@getMoldStockSkus');
            Route::post('{id}/assign-mold-stock', 'App\Http\Controllers\ProductionController@assignMoldStock');
            Route::get('{id}/strip-details', 'App\Http\Controllers\ProductionController@getStripDetails');
            Route::post('{id}/strip-details', 'App\Http\Controllers\ProductionController@saveStripDetails');
            Route::post('{id}/save-colorwing-design-file', 'App\Http\Controllers\ProductionController@saveColorwingDesignFile');
            Route::post('{id}/sync-colorwing-design-skus-file', 'App\Http\Controllers\ProductionController@syncColorwingDesignSkusFile');
            Route::get('get/table-data', 'App\Http\Controllers\ProductionController@getTableData');
            Route::post('{id}/remove-production-files', 'App\Http\Controllers\ProductionController@removeProductionFiles');
            route::post('reverse-qc/{serial}', 'App\Http\Controllers\ProductionController@reverseQC');
            route::get('qc-logs/{id}', 'App\Http\Controllers\ProductionController@getQcLogs');
            Route::post('update-reorder-remarks/{id}', 'App\Http\Controllers\ProductionController@updateReorderRemarks');
            Route::post('approve-reorder/{id}', 'App\Http\Controllers\ProductionController@approveReorderInfo');
            Route::get('{id}/compare-qrs', 'App\Http\Controllers\ProductionController@compareQrs');
            Route::post('{id}/compare-qrs/scan', 'App\Http\Controllers\ProductionController@scanCompareQrs');
            Route::post('{id}/verify-qr', 'App\Http\Controllers\ProductionController@verifyQr');
            Route::post('{id}/request-qr', 'App\Http\Controllers\ProductionController@requestQr');
            Route::post('{id}/colorwing-route', 'App\Http\Controllers\ProductionController@markColorwingRoute');
            Route::post('{id}/clear-colorwing-pending', 'App\Http\Controllers\ProductionController@clearColorwingPending');
        });
        Route::post('/production-approvals/{id}/status', 'App\Http\Controllers\ProductionApprovalController@updateStatus');


        route::post('pdf/upload-file/{id}', 'App\Http\Controllers\ProductionController@upload_file');
        route::post('pdf/remove-production/{pdf_id}/file', 'App\Http\Controllers\ProductionController@removeProductionFile');
        Route::prefix("pdfs")->group(function () {
            Route::get('{id}/approve-v2', [\App\Http\Controllers\ArtworkProofController::class, 'adminLink'])
                ->where('id', '[0-9]+')
                ->name('admin.pdfs.approve-v2');
            Route::get('{id}/approve-v3', [\App\Http\Controllers\ArtworkProofV3Controller::class, 'adminLink'])
                ->where('id', '[0-9]+')
                ->name('admin.pdfs.approve-v3');
            Route::get('{id}/approve-v4', [\App\Http\Controllers\ArtworkProofV4Controller::class, 'adminLink'])
                ->where('id', '[0-9]+')
                ->name('admin.pdfs.approve-v4');
            Route::get('{id}/approve-v6', [\App\Http\Controllers\ArtworkProofV6Controller::class, 'adminLink'])
                ->where('id', '[0-9]+')
                ->name('admin.pdfs.approve-v6');
            Route::get('{id}/approve-v5', [\App\Http\Controllers\ArtworkProofV5Controller::class, 'adminLink'])
                ->where('id', '[0-9]+')
                ->name('admin.pdfs.approve-v5');
            Route::post('{serial}/approve', [PdfController::class, 'approveArtwork']);
            Route::get('{serial}/copy-sku-names', [PdfController::class, 'copySKUNames']);
            Route::post('{serial}/update-copy-sku-names', [PdfController::class, 'updateCopySKUNames']);
            Route::get('downloadFile/{serial}', [PdfController::class, 'downloadFile']);
            Route::post('{serial}/revision', [PdfController::class, 'revision']);
            Route::get('{serial}/preview', [PdfController::class, 'preview']);

            Route::post('{id}/change-status', [PdfController::class, 'updateStatus']);
            Route::get('get-product-finishes/{product_id}', [\App\Http\Controllers\PendingDesignController::class, 'getProductFinishes']);



            Route::post('{serial}/send_to_dieline', 'App\Http\Controllers\PendingDielineController@send_to_dieline');
            Route::post('{serial}/approve-duplicate-cad-no', 'App\Http\Controllers\PendingDielineController@approveDuplicateCadNo');

            Route::get('design-details/{val}', [PdfController::class, 'designDetails']);
            Route::post('{serial}/change-job-status/{status}', [PdfController::class, 'changeJobStatus']);
            Route::get('{id}/spell-check-logs', [PdfController::class, 'getSpellCheckLogs']);




            Route::get('calender/holiday', [PdfController::class, 'calender']);
            Route::post('calender/store', [PdfController::class, 'calender_store']);
            Route::get('get/calender-holiday', [PdfController::class, 'get_calender_holidays']);
            Route::post('share_approve/log', [PdfController::class, 'getShareApproveLog']);
            Route::get('spell-check-logs/{logId}/details', [PdfController::class, 'getSpellCheckLogDetail']);
            Route::get('sendmail/1251', [PdfController::class, 'sendDesigneChangeMail']);
            Route::get('/{id}/approve/sku_names', [PdfController::class, 'getApproveSkuName']);
            Route::post('/{id}/update/skuName', [PdfController::class, 'postApproveSkuName']);
            Route::any('get/data-table', [PdfController::class, 'getDataTable']);
            Route::any('get/tab-data', [PdfController::class, 'getPdfTabData']);
            Route::get('/{pdf_id}/view_order', [PdfController::class, 'getViewOrder']);

            Route::any('update-pdf', 'App\Http\Controllers\API\PDFController@update_pdf');
        });

        Route::any('queryfind/{id}', 'App\Http\Controllers\API\OrderController@queryFind');

        Route::prefix("pending-designs")->group(function () {
            Route::post('{serial}/proceed-to-design', [\App\Http\Controllers\PendingDesignController::class, 'proceedToDesign']);
            //            Route::post('{id}/change-status', [PdfController::class,'updateStatus']);
        });

        Route::get('designer-commission-export', [\App\Http\Controllers\DesignerReportController::class, 'exportCommission'])
            ->name('admin.designer-reports.export-commission');

        Route::get('referrals/{id}/commission-logs/export/csv', [\App\Http\Controllers\ReferralController::class, 'exportCommissionLogsCsv'])->name('admin.referrals.commission-logs.export.csv');
        Route::get('referrals/{id}/commission-logs', [\App\Http\Controllers\ReferralController::class, "getCommissionLogs"]);
        Route::post('referrals/{id}/add-transaction', [\App\Http\Controllers\ReferralController::class, "addReferralTransaction"]);
        Route::delete('referral-commission-logs/{id}', [\App\Http\Controllers\ReferralController::class, "destroyCommissionLog"]);
        Route::post('referral-commission-logs/data/filter', [\App\Http\Controllers\ReferralCommissionLogController::class, 'getData']);
        Route::get('referral-commission-logs/export/csv', [\App\Http\Controllers\ReferralCommissionLogController::class, 'exportCsv'])->name('admin.referral-commission-logs.export.csv');

        route::get('/us-customers/{id}/customer_edit', 'App\Http\Controllers\UsCustomers\UsCustomerController@customer_edit');
        route::get('/customer_outstanding_balance', 'App\Http\Controllers\UsCustomers\UsCustomerController@customer_outstanding_balance');
        Route::get('bd-edit-access', [UsCustomerController::class, 'bdEditAccessIndex']);
        Route::post('bd-edit-access/grant', [UsCustomerController::class, 'grantBdEditAccessBySaleRep']);
        Route::post('bd-edit-access/revoke', [UsCustomerController::class, 'revokeBdEditAccessBySaleRep']);
        route::post('/us-customers/{id}/customer_update', 'App\Http\Controllers\UsCustomers\UsCustomerController@customer_update');
        route::get('/customer_assign_salerep_report', 'App\Http\Controllers\UsCustomers\UsCustomerController@customerSaleRepReport')->name('customer_assign_sale_report');
        route::get('us-customer-quotations/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsCustomerQuoataionController@download_pdf');
        route::any('print247jobcard', 'App\Http\Controllers\JobCards\JobcardController@print247jobcard');
        route::get('/us-exhibition-leads/{exhibition_id}/create', 'App\Http\Controllers\UsCustomers\UsExhibitionLeadsController@create_leads');
        route::get('/us-exhibition-leads/{id}/view', 'App\Http\Controllers\UsCustomers\UsExhibitionLeadsController@view');
        route::post('us-exhibition-leads/{lead_id}/comment', 'App\Http\Controllers\UsCustomers\UsExhibitionLeadsController@comment');
        route::get('us-customer-quotations/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsCustomerQuoataionController@download_pdf');
        route::any('us-customer-quotations/cancel/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerQuoataionController@cancel_quote');

        //    =========================================== End =================================
        //    ===========================================us-customer-ship-to =================================
        route::get('/us-customers/{id}/ship_to_edit', 'App\Http\Controllers\UsCustomers\UsCustomerController@ship_to_edit');
        route::post('/us-customers/{id}/ship_to_update', 'App\Http\Controllers\UsCustomers\UsCustomerController@ship_to_update');
        route::get('/us-customers/{id}/ship_to_view', 'App\Http\Controllers\UsCustomers\UsCustomerController@ship_to_view');
        // Worldwide ship-to v2 (developer only) — separate from legacy ship-to flow
        Route::post('/us-customers/{id}/ship-to-v2', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'storeShipToV2']);
        Route::get('/us-customers/{id}/ship-to-v2/edit', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'editShipToV2']);
        Route::post('/us-customers/{id}/ship-to-v2/update', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'updateShipToV2']);
        Route::get('/ship-to-v2/states', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'shipToV2States']);
        Route::get('/ship-to-v2/cities', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'shipToV2Cities']);
        route::get('/us-customers/{id}/customer_edit', 'App\Http\Controllers\UsCustomers\UsCustomerController@customer_edit');
        route::post('/us-customers/{id}/customer_update', 'App\Http\Controllers\UsCustomers\UsCustomerController@customer_update');

        //    ===========================================us-packing-lists =================================

        route::get('/updatepack/{id}/{ids}', 'App\Http\Controllers\UsCustomers\UsPackingListController@updatepack');
        route::get('/us-packing-lists/{id}/print', 'App\Http\Controllers\UsCustomers\UsPackingListController@print_shipping_marks');
        route::get('/us-order-packing-lists/{id}/print', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@print_shipping_marks');
        route::get('/us-order-packing-lists/{id}/gatepass', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@gatepass');

        route::get('/us-order-packing-lists/{id}/print_view', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@print_view');
        route::get('/us-order-packing-lists/{id}/v2', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@packingListV2');
        route::get('/us-order-packing-lists/{id}/v2/pdf', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@packingListV2Pdf');
        route::any('/us-order-packing-lists-approves/{id}', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@approve');
        route::get('/us-packing-lists/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsPackingListController@download_pdf');
        route::get('/us-order-packing-lists/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@download_pdf');
        route::get('/us-packing-lists/{id}/new_download_pdf', 'App\Http\Controllers\UsCustomers\UsPackingListController@new_download_pdf');
        route::get('/us-order-packing-lists/{id}/cartons-scanning', 'App\Http\Controllers\UsCustomers\UsPackingListController@cartonsScanning');
        route::get('/us-order-packing-lists/{id}/shipment-scanning', 'App\Http\Controllers\UsCustomers\UsPackingListController@shipmentScanning');
        route::delete('/us-order-packing-lists/{id}/cartons', 'App\Http\Controllers\UsCustomers\UsPackingListController@cartons_delete');
        Route::post('us-order-packing-lists/carton/store', [\App\Http\Controllers\API\PackingListCartonController::class, 'store']);
        Route::post('us-order-packing-lists/carton/store-for-gatePass', [\App\Http\Controllers\API\PackingListCartonController::class, 'storeForGatePass']);
        Route::get('packing-list-cartons/carton-detail/{trackingNumber}', [\App\Http\Controllers\PackingListCartonController::class, 'cartonDetail']);

        Route::get('us-order-packing-lists/{id}/gate-out-clear', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'gate_out_clear']);


        route::get('us-customer-invoice/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@download_pdf');

        route::post('general-expenses/{id}/edit_close_form', 'App\Http\Controllers\UsCustomers\GeneralExpenseController@editclose_form');
        //    =========================================== End =================================
        //    ===========================================us-Shipment Tracking =================================

        route::get('/us-shipment-tracking-number/{tracking_number}', 'App\Http\Controllers\UsCustomers\UsShipmentTrackingController@track_shipment');
        route::get('/ups-tracking-details/{tracking_number}', 'App\Http\Controllers\UsCustomers\UsShipmentTrackingController@trackingDetails');
        route::get('/shipping-tracking-report', 'App\Http\Controllers\UsCustomers\UsShipmentTrackingController@shippingTrackingReport');
        //    =========================================== End =================================

        route::get('/sale_return', 'App\Http\Controllers\SaleReturnController@index');
        route::get('/sale_return/create', 'App\Http\Controllers\SaleReturnController@create');
        route::get('/myform/ajax/{id}', 'App\Http\Controllers\SaleReturnController@myformAjax');
        route::get('/myform2/ajax/{id}', 'App\Http\Controllers\SaleReturnController@myformAjax2');
        route::post('/sale_return', 'App\Http\Controllers\SaleReturnController@store');
        route::get('/sale_return/{id}/edit', 'App\Http\Controllers\SaleReturnController@edit');
        route::any('/sale_return/{id}', 'App\Http\Controllers\SaleReturnController@update');
        route::get('/sale_return/{id}', 'App\Http\Controllers\SaleReturnController@show');
        route::any('/bank-ledgers/', 'App\Http\Controllers\BankLedgerController@index');
        route::get('/us-customer-invoice/close_form/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@close_form');
        route::any('/us-customer-invoice/close_form/{id}/close_form_update', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@close_form_update');
        route::get('/transfer', 'App\Http\Controllers\transfercontroller@index');
        route::get('/search_general_expense', [\App\Http\Controllers\SearchGeneralExpenseController::class, 'index']);
        route::post('/search_general_expense', [\App\Http\Controllers\SearchGeneralExpenseController::class, 'store']);
        route::get('/us-customer-invoice/export/csv', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@export_csv');
        route::get('/us-customer-invoice/export/csvexpense', 'App\Http\Controllers\ExpenseHeadController@export_csv');
        route::get('/us-customer-invoice/migrate/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@create_auto');
        Route::post('general-gate-passes/approve', 'App\Http\Controllers\DeliveryManagement\GeneralGatepassController@approve');

        Route::get('general-gate-passes/{id}/print_view', 'App\Http\Controllers\DeliveryManagement\GeneralGatepassController@print_view');
        Route::any('mylar-labour-times/tab-data', [\App\Http\Controllers\MylarLabourTimeController::class, 'getTabData']);
        Route::any('dieline/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@dieline_update');
        Route::any('show_price/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@show_price');
        Route::any('show_price_us_plan/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@show_price_us_plan');


        Route::any('us-customer-quotations/send', 'App\Http\Controllers\UsCustomers\UsCustomerQuoataionController@send_email');
        Route::any('us-customer-invoice/send', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@send_email');
        route::get('us-query-to-quotation/{id}/download_pdf', 'App\Http\Controllers\UsQueryToQuotationController@download_pdf');
        route::get('us-query-to-quotation/{id}/save-as-pdf', 'App\Http\Controllers\UsQueryToQuotationController@save_as_pdf');
        Route::post('us-query-to-quotation/{id}/share-email', [\App\Http\Controllers\UsQueryToQuotationController::class, 'shareQuoteEmail'])
            ->name('admin.us-query-to-quotation.share-email');
        Route::post('us-query-to-quotation/{id}/share-whatsapp', [\App\Http\Controllers\UsQueryToQuotationController::class, 'shareQuoteWhatsapp'])
            ->name('admin.us-query-to-quotation.share-whatsapp');
        route::get('shipment_cost', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@shipment_cost');

        Route::any('total_invoice', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@total_invoice');
        Route::get('us_customer_pkr_invoices', 'App\Http\Controllers\UsCustomers\UsCustomerInvoiceController@us_customer_pkr_invoices');
        Route::any('/data', 'App\Http\Controllers\VerifyController@index');
        Route::any('send_for_approval/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderController@send_for_approval_order');
        Route::any('/save', 'App\Http\Controllers\ExhibitionDetailController@save');
        Route::post('/exhibition_detail/change_status', 'App\Http\Controllers\ExhibitionDetailController@change_status');
        Route::post('/pending_lead/change_status', 'App\Http\Controllers\PendingLeadController@change_status');
        Route::post('/update_exhibition_detail', 'App\Http\Controllers\ExhibitionDetailController@update_exhibition_detail');
        //    route::any('us-customer-order/{id}','App\Http\Controllers\API\US\CustomerOrderController@show');

        // create payment link
        route::get('/paymentlink/{invoiceid}', [\App\Http\Controllers\stripe\CreatePaymentLinkController::class, 'index']);
        //    route::post('/createpaymentlink',[\App\Http\Controllers\stripe\CreatePaymentLinkController::class,'CreatePaymentLink']);

        Route::get('/zoom/home', [\App\Http\Controllers\ZoomController::class, 'index']);
        Route::get('/zoom/end/{callerId}', [\App\Http\Controllers\ZoomController::class, 'endCall']);


        Route::post('/token', [TokenController::class, 'token']);
        Route::get('/get-twilio-client/{number}', [TwilioController::class, 'get_twilio_client']);
        Route::post('/add-twilio-contact', [TwilioController::class, 'add_twilio_contact']);
        Route::post('/send-message', [TwilioController::class, 'send_message']);
        Route::post('/send-whatsapp', [\App\Http\Controllers\Twilio\WhatsappController::class, 'send_message']);
        Route::get('/sms/update-count/{contact_id}', [TwilioController::class, 'update_count']);
        Route::get('/update-call-status', [TwilioController::class, 'updateCallStatus']);

        Route::get('/twilio/reports', [TwilioReportsController::class, 'index']);
        Route::any('/sms1', [TwilioController::class, 'sms_view1']);
        Route::get('/department-users-print', [TwilioController::class, 'getDepartmentUsers']);
        Route::post('/department-users-inactive', [TwilioController::class, 'inactiveDepartmentUser']);

        Route::match(['get', 'post'], '/db-backup-download', [TwilioController::class, 'downloadDBBackup'])
            ->name('admin.db-backup-download');

        Route::get('/reports', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'get_reports']);
        Route::get('/rfq-reports/payment-data/{id}', [\App\Http\Controllers\RfqReportController::class, 'getPaymentData']);

        Route::get('/get-invoice-data/{id}/{type}', [\App\Http\Controllers\InvoiceReportController::class, 'get_invoice_data'])->name('get-invoice-data');

        // Customer Report Routes
        Route::get('/customer-reports', [\App\Http\Controllers\CustomerReportController::class, 'index'])->name('voyager.customer-reports.index');
        Route::post('/customer-reports', [\App\Http\Controllers\CustomerReportController::class, 'store'])->name('voyager.customer-reports.store');
        Route::get('/customer-reports/{id}/summary', [\App\Http\Controllers\CustomerReportController::class, 'summary'])->name('voyager.customer-reports.summary');
        Route::get('/customer-reports/ajax/data', [\App\Http\Controllers\CustomerReportController::class, 'getBrowseData'])->name('voyager.customer-reports.ajax.data');
        Route::get('/customer-reports/{id}/summary/ajax/data', [\App\Http\Controllers\CustomerReportController::class, 'getSummaryData'])->name('voyager.customer-reports.summary.ajax.data');
        Route::post('/customer-360', [\App\Http\Controllers\Customer360Controller::class, 'show'])->name('voyager.customer-360.show');
        Route::get('/holy-window/status', [\App\Http\Controllers\HolyWindowController::class, 'status'])
            ->name('voyager.holy-window.status');

        Route::post('/get-orders-shipment-tags', [\App\Http\Controllers\RfqReportController::class, 'getOrdersShipmentTags']);


        Route::get('/t1', [\App\Http\Controllers\ExhibitionReportControlller::class, 'table1']);

        // US Orders Routes
        Route::get('/us-orders/get/table-data', [\App\Http\Controllers\UsOrderController::class, 'getTableData']);
        Route::post('/us-orders/{id}/update-status', [\App\Http\Controllers\UsOrderController::class, 'updateStatus']);

        Route::get('/delivered-orders', [\App\Http\Controllers\DeliveredOrderController::class, 'index'])
            ->name('voyager.delivered-orders.index');
        Route::get('/delivered-orders/get/table-data', [\App\Http\Controllers\DeliveredOrderController::class, 'getTableData']);
        Route::post('/delivered-orders/{id}/force-delivered', [\App\Http\Controllers\DeliveredOrderController::class, 'forceDelivered'])
            ->name('voyager.delivered-orders.force-delivered');

        Route::prefix('real-time-uppings')->group(function () {
            Route::get('search/cads', [\App\Http\Controllers\RealTimeUppingController::class, 'searchCads']);
        });

        Route::prefix('folding-carton-fast-estimate')->group(function () {
            Route::get('/', [\App\Http\Controllers\FoldingCartonFastEstimateController::class, 'index'])
                ->name('admin.folding-carton-fast-estimate.index');
            Route::post('/calculate', [\App\Http\Controllers\FoldingCartonFastEstimateController::class, 'calculate'])
                ->name('admin.folding-carton-fast-estimate.calculate');
        });
        // Inventory Management Routes
        Route::prefix('/mold-inventory')->group(function () {
            Route::get('/molds', [\App\Http\Controllers\MoldInventoryController::class, 'getMolds']);
            Route::post('/stock/adjust', [\App\Http\Controllers\MoldInventoryController::class, 'adjustStock']);
            Route::get('/ledger', [\App\Http\Controllers\MoldInventoryController::class, 'getLedger']);
            Route::get('/export', [\App\Http\Controllers\MoldInventoryController::class, 'export'])->name('voyager.inventory.export');
        });

        Route::get('/changestatusexhibitionreportajax', [\App\Http\Controllers\ExhibitionReportControlller::class, 'change_status']);
        Route::get('/changestatusemployeeajax', [\App\Http\Controllers\EmployeeController::class, 'change_status']);
        Route::get('/saletable', [\App\Http\Controllers\EmployeeController::class, 'saletable']);
        Route::get('/allexhibition', [\App\Http\Controllers\AllExhibitionController::class, 'allexhibition']);
        Route::get('/changeassign', [\App\Http\Controllers\AllExhibitionController::class, 'changeassign']);
        Route::get('/detailajax', [\App\Http\Controllers\AllExhibitionController::class, 'detailajax']);
        Route::post('/commercial-orders/{id}/duplicate-query/{serial}', [\App\Http\Controllers\CommercialOrderController::class, 'dublicateCommercialOrder']);
        Route::get('/change_address/{id}/edit', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'change_address']);
        Route::post('/changeaddress/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'change_address_update']);
        Route::get('/change_address_manager/{id}/edit', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'change_address_manager']);
        Route::post('/change_address_manager/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'change_address_manager_update']);


        Route::get('/proceed_without_payment/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'proceed_without_payment']);
        Route::post('/proceed_without_payment_update/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderPortalController::class, 'proceed_without_payment_update']);

        //    Route::post('users/{id}', 'App\Http\Controllers\VoyagerUserController');
        Route::post('get-notifications', [\App\Http\Controllers\NotificationController::class, 'getNotifications']);
        Route::post('notification/read/{id}', [\App\Http\Controllers\NotificationController::class, 'read_notification']);

        // Live Chat Takeover Notifications
        Route::get('live-chat-notifications/pending', [\App\Http\Controllers\LiveChatNotificationController::class, 'pending']);
        Route::post('live-chat-notifications/{id}/acknowledge', [\App\Http\Controllers\LiveChatNotificationController::class, 'acknowledge']);
        Route::post('live-chat-notifications/{id}/complete', [\App\Http\Controllers\LiveChatNotificationController::class, 'complete']);

        Route::post('twilio-cron-jobs/take-backup/{id}', [\App\Http\Controllers\Twilio\TwilioCronJobController::class, 'take_backup']);

        Route::get('table_invoice_report_ajax/{from_date}/{to_date}/{sale_rep}/{type}', [\App\Http\Controllers\InvoiceReportController::class, 'filter']);
        Route::get('table_query_report_ajax/{from_date}/{to_date}/{sale_rep}/{type}/{nametype}', [\App\Http\Controllers\QueryReportController::class, 'filter']);
        Route::get('table_leads_report_ajax/{sale_rep}/{type}', [\App\Http\Controllers\LeadReportController::class, 'filter']);

        Route::any('/resource/{id}/status', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@updateStatus');
        Route::get('/get/finishes/{id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@getFinishes');


        Route::get('/email-listing/{folder}/{page}', [\App\Http\Controllers\Emails\EmailController::class, 'email_listing']);
        Route::post('/emails-to-move/{action}', [\App\Http\Controllers\Emails\EmailController::class, 'emails_to_move']);
        Route::get('/append-new-email', [\App\Http\Controllers\Emails\EmailController::class, 'append_new_email']);


        Route::post('/hrm-leave-applications/{id}/update-status', [\App\Http\Controllers\HrmLeaveApplicationController::class, 'updateStatus']);
        Route::get('/hrm-leave-application/date-wise-leaves', [\App\Http\Controllers\HrmLeaveApplicationController::class, 'dateWiseLeaves']);

        Route::prefix('support-tickets')->name('voyager.support-tickets.')->group(function () {
            Route::get('/get/data', [\App\Http\Controllers\SupportTicketController::class, 'data'])->name('data');
            Route::get('/users/search', [\App\Http\Controllers\SupportTicketController::class, 'searchUsers'])->name('users.search');
            Route::get('/attachments/{attachmentId}/download', [\App\Http\Controllers\SupportTicketController::class, 'downloadAttachment'])->name('attachments.download');
            Route::post('/{id}/assign', [\App\Http\Controllers\SupportTicketController::class, 'assign'])->name('assign');
            Route::post('/{id}/decision', [\App\Http\Controllers\SupportTicketController::class, 'decision'])->name('decision');
            Route::post('/{id}/close', [\App\Http\Controllers\SupportTicketController::class, 'close'])->name('close');
            Route::post('/{id}/module', [\App\Http\Controllers\SupportTicketController::class, 'updateModule'])->name('module');
            Route::post('/{id}/approve-and-close', [\App\Http\Controllers\SupportTicketController::class, 'approveAndClose'])->name('approve-and-close');
            Route::post('/{id}/reopen', [\App\Http\Controllers\SupportTicketController::class, 'reopen'])->name('reopen');
            Route::post('/{id}/comments', [\App\Http\Controllers\SupportTicketController::class, 'storeComment'])->name('comments.store');
            Route::post('/{id}/attachments', [\App\Http\Controllers\SupportTicketController::class, 'storeAttachments'])->name('attachments.store');
        });

        Route::get('/visionapi', [\App\Http\Controllers\VisionController::class, 'getData']);
        Route::get('/visiondata', [\App\Http\Controllers\VisionController::class, 'getArray']);
        Route::post('/visionapi/textextraction', [\App\Http\Controllers\VisionController::class, 'getText']);
        Route::post('/visionapi/ai-audit', [\App\Http\Controllers\VisionController::class, 'aiArtworkAudit']);
        Route::post('/visionapi/grammar-check', [\App\Http\Controllers\VisionController::class, 'grammarCheck']);
        Route::post('/visionapi/spell-check', [\App\Http\Controllers\VisionController::class, 'spellCheck']);
        Route::post('/artwork-keyword-scan/{id}', [\App\Http\Controllers\ArtworkKeywordScanController::class, 'scan'])->middleware('throttle:20,1')->name('admin.artwork-keyword-scan');
        Route::get('/artwork-keyword-scan/{id}/report', [\App\Http\Controllers\ArtworkKeywordScanController::class, 'report'])->name('admin.artwork-keyword-scan.report');
        Route::get('/artwork-keyword-scan/{id}/progress', [\App\Http\Controllers\ArtworkKeywordScanController::class, 'progress'])->name('admin.artwork-keyword-scan.progress');
        Route::post('/artwork-keyword-scan/{id}/flag-click', [\App\Http\Controllers\ArtworkKeywordScanController::class, 'acknowledgeFlag'])->name('admin.artwork-keyword-scan.flag-click');


        Route::get('/commercial-orders/{id}/quote', [\App\Http\Controllers\CommercialOrderController::class, 'quote']);
        Route::get('/commercial-orders/{id}/estimate-invoice', [\App\Http\Controllers\CommercialOrderController::class, 'estimate_invoice']);
        Route::any('/commercial-orders/{id}/create-estimate-invoice', [\App\Http\Controllers\CommercialOrderController::class, 'create_estimate_invoice']);
        Route::post('/commercial-orders/{id}/store-estimate-invoice', [\App\Http\Controllers\CommercialOrderController::class, 'store_estimate_invoice']);
        Route::get('/commercial-orders/{id}/calculate-price', [\App\Http\Controllers\CommercialOrderController::class, 'calculate_price']);
        Route::post('/commercial-orders/{id}/store-calculate-price', [\App\Http\Controllers\CommercialOrderController::class, 'store_calculate_price']);
        Route::get('/commercial-orders/{id}/view-prices', [\App\Http\Controllers\CommercialOrderController::class, 'view_prices']);
        Route::post('/commercial-orders/{id}/proceed', [\App\Http\Controllers\CommercialOrderController::class, 'proceed']);


        Route::post('/sync/material/with/biotech', [\App\Http\Controllers\BiotechBoardPatternFinishesSyncController::class, 'syncMaterial']);
        Route::post('/sync/attibuteoption/with/biotech', [\App\Http\Controllers\BiotechBoardPatternFinishesSyncController::class, 'syncAttributeOption']);
        Route::prefix('combinations')->group(function () {
            Route::get('get/table-data', [\App\Http\Controllers\CombinationController::class, 'combinationsTableData']);
            Route::get('{id}/cmx-pricing-sheet', [\App\Http\Controllers\CombinationCmPricingSheetController::class, 'show'])
                ->name('admin.combinations.cmx-pricing-sheet');
            Route::get('{id}/pdf', [\App\Http\Controllers\CombinationController::class, 'viewPdf']);
            Route::any('{id}/send-combination-to-colorwing', [\App\Http\Controllers\CombinationController::class, 'sendCombinationToColorwing']);
            Route::any('{id}/send-combination-to-china', [\App\Http\Controllers\CombinationController::class, 'sendCombinationToChina']);
            Route::any('{id}/send-order-to-colorwing', [\App\Http\Controllers\CombinationController::class, 'sendOrderToColorwing']);
            Route::any('{id}/send-order-to-westcott', [\App\Http\Controllers\CombinationController::class, 'sendOrderToColorwing']);
            Route::post('{id}/update-die-form', [\App\Http\Controllers\CombinationController::class, 'updateDieForForm']);
        });
        Route::get('/skuname', [\App\Http\Controllers\CombinationController::class, 'get_skuname']);
        Route::get('/jobcard/{id}', [\App\Http\Controllers\CombinationController::class, 'show_jobcard']);
        Route::post('/jobcard_approve/{id}', [\App\Http\Controllers\CombinationController::class, 'jobcard_approve']);
        Route::get('/get-customer-orders/{id}/{job_type}', [\App\Http\Controllers\CombinationController::class, 'get_customer_orders']);
        Route::get('/viewjobcard/{id}', [\App\Http\Controllers\CombinationController::class, 'viewjobcard']);


        Route::post('/update-finishes-value', [\App\Http\Controllers\FinishingOptionController::class, 'updateFinishesValue']);


        Route::post('/query-shipment-costs/{id}/update-rate', [\App\Http\Controllers\QueryShipmentCostController::class, 'updateRate']);
        Route::get('/query-shipment-costs-export', [\App\Http\Controllers\QueryShipmentCostController::class, 'exportExcel'])
            ->name('admin.query-shipment-costs.export');


        Route::get('show-mylar-plan/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'showMylarPlan']);
        Route::get('/plan-calculation/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'planCalculation']);
        Route::get('query-data/{query_id}/{plan_id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'queryData']);
        Route::get('show_plan/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'show_plan']);
        Route::get('changefinishrate/{id}', [\App\Http\Controllers\FinishingSourcePriceController::class, 'changefinishrate']);

        Route::get('query-plans/{id}/view-images', [\App\Http\Controllers\QueryPlanController::class, 'view_images']);
        Route::post('query-plans/{id}/approve', [\App\Http\Controllers\QueryPlanController::class, 'approves']);
        Route::post('xml-machines/{id}/update-status', [\App\Http\Controllers\XMLMachineController::class, 'updateStatus']);

        // Imp URLs Routes
        Route::post('imp-urls/update-sort-order', [ImpUrlController::class, 'updateSortOrder']);


        Route::get('get-customer-addresses/{customer_id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getCustomerAddresses']);
        Route::get('get-customer-history-from-query/{query_id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getCustomerHistoryFromQuery']);
        Route::get('get-product-history-from-query-detail/{query_detail_id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getProductHistoryFromQueryDetail']);
        Route::get('get-quote-version-history/{query_detail_id}', [\App\Http\Controllers\UsCustomers\UsCustomerController::class, 'getQuoteVersionHistory']);
        Route::get('get-orders/data-table/{status}', [\App\Http\Controllers\CompleteOrderPortalController::class, 'getOrdersDataTable']);

        Route::prefix("portal-complete-orders")->group(function () {

            Route::get('{id}/view-images', [\App\Http\Controllers\CompleteOrderPortalController::class, 'viewImages']);
            Route::post('download-cf2-image', [\App\Http\Controllers\CompleteOrderPortalController::class, 'downloadCF2Image']);
            Route::post('{id}/change-flag/{country}', [\App\Http\Controllers\CompleteOrderPortalController::class, 'changeFlag']);
            Route::post('{id}/request-address-change', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestAddressChange']);
            Route::get('{id}/shipment-address', [\App\Http\Controllers\CompleteOrderPortalController::class, 'getShipmentAddress']);
            Route::get('{id}/multiple-shipment-addresses', [\App\Http\Controllers\CompleteOrderPortalController::class, 'getMultipleShipmentAddresses']);
            Route::post('{id}/multiple-shipment-addresses', [\App\Http\Controllers\CompleteOrderPortalController::class, 'saveMultipleShipmentAddresses']);
            Route::get('get/table-data', [\App\Http\Controllers\CompleteOrderPortalController::class, 'getTableData']);
            Route::post('{id}/save-facility', [\App\Http\Controllers\CompleteOrderPortalController::class, 'saveFacility']);
            Route::post('{id}/update-flag', [\App\Http\Controllers\CompleteOrderPortalController::class, 'updateOrderFlag']);
            Route::post('{id}/save-inward-links', [\App\Http\Controllers\CompleteOrderPortalController::class, 'saveInwardLinks']);
            Route::post('{id}/request-reverse-order', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestReverseOrder']);
            Route::post('{id}/reverse-order-form', [\App\Http\Controllers\CompleteOrderPortalController::class, 'reverseOrderForm']);
            Route::post('{id}/request-approve-shipment', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestApproveShipment']);
            Route::post('{id}/request-hold-order', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestHoldOrder']);
            Route::post('{id}/request-unhold-order', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestUnholdOrder']);
            Route::post('{id}/request-production-not-ship', [\App\Http\Controllers\CompleteOrderPortalController::class, 'requestProductionNotShip']);
            Route::post('{id}/send-to-we-chat', [\App\Http\Controllers\CompleteOrderPortalController::class, 'sendToWeChat']);
            Route::post('{id}/attach-nfc-file', [\App\Http\Controllers\CompleteOrderPortalController::class, 'attachNfcFile']);
            Route::post('{id}/send-to-china-production', [\App\Http\Controllers\CompleteOrderPortalController::class, 'sendToChinaProduction']);
            Route::post('{id}/mark-as-delivered', [\App\Http\Controllers\CompleteOrderPortalController::class, 'markAsDelivered'])
                ->name('portal-complete-orders.mark-as-delivered');

            Route::post('{id}/send-to-odoo', [UsCustomerOrderPortalController::class, 'sendToOdoo'])->name('send.to.odoo');
            Route::post('{id}/enable-reverse', [UsCustomerOrderPortalController::class, 'enableReverse']);

            Route::get('pdf2/{id}', [\App\Http\Controllers\CompleteOrderPortalController::class, 'viewPdfOrderForm2']);
            Route::get('pdf/{id}', [\App\Http\Controllers\CompleteOrderPortalController::class, 'viewPdfOrderForm']);
            Route::post('{id}/create-combination', [\App\Http\Controllers\CombinationController::class, 'createCombination']);
        });
        Route::post('update-finishes-category', [\App\Http\Controllers\FinishingOptionController::class, 'updateFinishesCategory']);
        Route::prefix("us-customer-order-latests")->group(function () {
            Route::post('turnaround-times', [UsCustomerOrderControllerl::class, 'storeTurnaroundTime']);
            Route::get('{id}/get-pricing-info', [UsCustomerOrderControllerl::class, 'getPricingInfo']);
            Route::get('{id}/query-history-found', [UsCustomerOrderControllerl::class, 'getQueryHistoryFoundApi']);
            Route::post('details/{detailId}/predict-tiers', [UsCustomerOrderControllerl::class, 'predictTiersApi']);
            Route::post('details/{detailId}/predict-tiers-v2', [UsCustomerOrderControllerl::class, 'predictTiersV2Api']);
            Route::post('details/{detailId}/estimation-ai-recommend', [UsCustomerOrderControllerl::class, 'estimationAiRecommendApi']);
            Route::post('details/{detailId}/predict-pouch-price', [UsCustomerOrderControllerl::class, 'predictPouchPriceApi']);
            Route::post('details/{detailId}/predict-pouch-price-v2', [UsCustomerOrderControllerl::class, 'predictPouchPriceV2Api']);
            Route::post('details/{detailId}/attachments', [UsCustomerOrderControllerl::class, 'updateProjectAttachments'])->name('admin.us-customer-order-latests.update-attachments');
            Route::post('project-attachments/draft/{draftToken}', [UsCustomerOrderControllerl::class, 'updateDraftProjectAttachments'])->name('admin.us-customer-order-latests.update-draft-attachments');
            Route::post('{id}/duplicate-query/{serial}', [UsCustomerOrderControllerl::class, 'duplicateQuery']);
            Route::get('{id}/price-calculation', [UsCustomerOrderControllerl::class, 'priceCalculation']);
            Route::post('{id}/create-cads', [UsCustomerOrderControllerl::class, 'createCadsForQuery']);
            Route::get('{id}/view-images', [UsCustomerOrderControllerl::class, 'viewImages']);
            Route::post('{query_id}/update-project-id/{project_id}/{query_type?}', [UsCustomerOrderControllerl::class, 'updateProjectId']);
            Route::post('{id}/update-project-materials', [UsCustomerOrderControllerl::class, 'updateProjectMaterials']);
            Route::get('check-query-status/{id}', [UsCustomerOrderControllerl::class, "checkQueryStatus"]);
            Route::post('{id}/re-process', [UsCustomerOrderControllerl::class, "reProcess"]);
            Route::get('{id}/re-process2', [\App\Http\Controllers\ATestController::class, "reProcess2"]);

            Route::get('dieline/{id}/edit', [UsCustomerOrderControllerl::class, 'dieline']);
            Route::any('{id}/calculate-weight', [UsCustomerOrderControllerl::class, 'calculateWeightQuery']);
            Route::any('{id}/update-weight', [UsCustomerOrderControllerl::class, 'updateWeightQuery']);
            Route::get('create_quote/{id}/edit', [UsCustomerOrderControllerl::class, 'create_quote']);
            Route::any('calculate_price/{device}/{id}/edit', [UsCustomerOrderControllerl::class, 'calculate_price']);
            Route::post('{quote_id}/send-quote', [UsCustomerOrderControllerl::class, 'sendQuote']);
            Route::get('calculate_price/{device}/{id}/edit/manage', [UsCustomerOrderControllerl::class, 'calculatePriceManager']);
            Route::any('calculate_price_ceo/{id}/edit', [UsCustomerOrderControllerl::class, 'calculate_price_ceo']);
            Route::any('calculate_price/{id}', [UsCustomerOrderControllerl::class, 'calculate_price_update']);
            Route::put('calculate_price/{id}/manage', [UsCustomerOrderControllerl::class, 'calculate_price_update_manage']);
            Route::any('create_quote/{id}', [UsCustomerOrderControllerl::class, 'create_quote_update']);
            Route::any('{query_id}/actual-order', [UsCustomerOrderControllerl::class, 'viewActualOrder']);
            Route::get('dublicate/{id}', [UsCustomerOrderControllerl::class, 'dublicate']);

            Route::post('{id}/update-status', [UsCustomerOrderControllerl::class, 'updateStatus']);
            Route::post('{id}/link-supervisor-quote', [UsCustomerOrderControllerl::class, 'linkSupervisorQuote']);
            Route::post('{id}/save-david-entry', [UsCustomerOrderControllerl::class, 'saveDavidEntry']);

            Route::get('{id}/quote', 'App\Http\Controllers\UsQueryToQuotationController@show');
            Route::get('{id}/quote2', 'App\Http\Controllers\UsQueryToQuotationController@showQuote2');
            Route::get('{id}/quote2/pdf', 'App\Http\Controllers\UsQueryToQuotationController@downloadQuote2');
            Route::get('{id}/quote2/{layout}', 'App\Http\Controllers\UsQueryToQuotationController@showQuote2')->where('layout', 'mylar|folding|rigid|label');
            Route::get('{id}/estimate-invoice', 'App\Http\Controllers\UsEstimateInvoiceController@createQuerytoEstimate');
            Route::post('{id}/dieline-proceed', [UsCustomerOrderControllerl::class, 'dielineProceed']);
            Route::post('{id}/approve-reprint-fault', [UsCustomerOrderControllerl::class, 'approveReprintFault'])
                ->name('admin.us-customer-order-latests.approve-reprint-fault');

            Route::get('{id}/create-design-file', [UsCustomerOrderControllerl::class, 'createDesignFile']);
            Route::post('{id}/store-design-file', [UsCustomerOrderControllerl::class, 'storeDesignFile']);

            Route::get('filter/data-table', [UsCustomerOrderControllerl::class, 'filterDataTable']);

            Route::any('{id}/change-customer', [UsCustomerOrderControllerl::class, 'changeCustomer']);
            Route::any('best-plan-mylar/{detail_id}/{tier}', [UsCustomerOrderControllerl::class, 'showBestPlanMylar']);

            Route::any('data-table/get', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@getTabData');
            Route::any('{id}/get-shipment-cost/{shipment_id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@getShipmentCost');
            Route::get('{id}/reload-folding-sku-pricing/{shipment_id}', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@reloadFoldingSkuPricing');
            Route::post('{id}/suggest-qty/calculate', [\App\Http\Controllers\UsCustomers\SuggestQtyController::class, 'calculate']);
            Route::post('{id}/suggest-qty/apply', [\App\Http\Controllers\UsCustomers\SuggestQtyController::class, 'apply']);
            Route::get('{id}/logs', 'App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl@getLogs');
            Route::get('{id}/query-project-changes', [UsCustomerOrderControllerl::class, 'getQueryProjectChanges']);
            Route::get('{id}/revision-comments', [UsCustomerOrderControllerl::class, 'revisionComments']);
            Route::post('{id}/mark-comments-read', [UsCustomerOrderControllerl::class, 'markCommentsRead']);
            Route::post('{id}/send-to-third-party', [UsCustomerOrderControllerl::class, 'sendToThirdParty']);
            Route::get('{id}/other-prices', [UsCustomerOrderControllerl::class, 'otherPrices']);
            Route::post('{id}/other-prices', [UsCustomerOrderControllerl::class, 'otherPricesUpdate']);
            Route::get('{id}/gravure-checking', [UsCustomerOrderControllerl::class, 'gravureChecking']);
            Route::post('{id}/send-for-gravure-checking', [UsCustomerOrderControllerl::class, 'sendForGravureChecking']);
            Route::post('{id}/save-print-on-gravure', [UsCustomerOrderControllerl::class, 'savePrintOnGravure']);
            Route::get('get/counts', [UsCustomerOrderControllerl::class, 'getCounts']);
            Route::get('get/untagged-quotes-count', [UsCustomerOrderControllerl::class, 'getUntaggedQuotesCount']);
        });

        Route::match(['put', 'patch'], 'artwork-approvals', function () {
            return redirect()->to(url('admin/artwork-approvals'), 303);
        });
        Route::post('artwork-approvals/{serial}/change-designer', [\App\Http\Controllers\ArtworkApprovalController::class, 'changeDesigner']);

        Route::get('get-customer-orders/{id}', [\App\Http\Controllers\UsCustomers\UsOrderPackingListController::class, 'customerOrders']);

        route::get('/chat/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'chat']);
        Route::get('/chat-history/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'chatHistory']);
        Route::any('/chat_store', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'chatStore']);
        route::get('/mylor/report', [\App\Http\Controllers\MylarProductionCombinationController::class, 'index']);

        Route::prefix("projects")->group(function () {
            Route::get('{serial}/create/{query_type}', [ProjectController::class, 'create_query']);
            Route::post('{serial}/create-rfq', [ProjectController::class, 'createRFQ']);
            Route::post('{serial}/create-commercial', [ProjectController::class, 'createCommercial']);
            Route::get('query-view-order-HTML/{query_id}', [ProjectController::class, 'queryViewOrderHTML']);
            Route::get('quote-view-HTML/{query_id}', [ProjectController::class, 'quoteViewHTML']);
            Route::get('detail-quote-view-HTML/{query_id}', [ProjectController::class, 'detailquoteViewHTML']);
        });
        Route::post('us-customers/{customer_id}/update-odoo-id/{odoo_id}', [UsCustomerController::class, 'updateOdooId']);
        Route::post('us-customers/{customer_id}/sync-in-odoo', [UsCustomerController::class, 'syncInOdoo']);
        Route::post('vendors/{vendor_id}/update-odoo-id/{odoo_id}', [VendorController::class, 'updateOdooId']);
        Route::post('us-customers/{customer_id}/change-credit-charge', [UsCustomerController::class, 'changeCreditCharge']);
        Route::get('us-customers/filter/{tab}', [UsCustomerController::class, 'getTabData']);
        Route::get('us-customers/data-table/{tab}', [UsCustomerController::class, 'getCustomersDataTable']);
        Route::get('us-customers/export/ordered-csv', [UsCustomerController::class, 'exportOrderedCustomersCsv'])
            ->name('admin.us-customers.export-ordered-csv');

        // Projects DataTable routes
        Route::get('projects/filter/data-table', [ProjectController::class, 'getProjectsDataTable']);


        Route::post('get-cad-no/{customer_id}/{type?}/{product_id?}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getCadNo']);
        Route::post('create-record-to-get-module-id/{module}', [\App\Http\Controllers\CommentController::class, 'createRecordToGetModuleId']);

        Route::post('addDeviceTokenForListener', [\App\Http\Controllers\CommentController::class, 'addDeviceTokenForListener']);
        Route::prefix('pending-dielines')->group(function () {
            Route::post('{serial}/change-status', [\App\Http\Controllers\PendingDielineController::class, 'changeStatus']);
            Route::post('{serial}/update-cad-no', [\App\Http\Controllers\PendingDielineController::class, 'updateCadNo']);
            Route::get('get/data-table', [\App\Http\Controllers\PendingDielineController::class, 'getDataTable']);
        });

        Route::prefix('sample-requests')->group(function () {
            Route::get('cads/{customerId}', [SampleRequestController::class, 'getCads'])->name('admin.sample-requests.cads');
            Route::get('cad-details/{cadId}', [SampleRequestController::class, 'getCadDetails'])->name('admin.sample-requests.cad-details');
            Route::post('{id}/send-to-designer', [SampleRequestController::class, 'sendToDesigner'])->name('admin.sample-requests.send');
            Route::post('{id}/reverse-to-sale-rep', [SampleRequestController::class, 'reverseToSaleRep'])->name('admin.sample-requests.reverse');
            Route::post('{id}/complete', [SampleRequestController::class, 'complete'])->name('admin.sample-requests.complete');
        });

        Route::post('/po-update-status', [\App\Http\Controllers\VendorPoController::class, 'po_update_status']);
        Route::post('/po-update-tags', [\App\Http\Controllers\VendorPoController::class, 'po_update_tags']);
        Route::post('/query_tag', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'query_tag']);


        Route::post('/logout', [CustomAuthController::class, 'logout'])->name("voyager.logout");
        Route::post('/logout-from-other-devices', [CustomAuthController::class, 'logoutFromOtherDevices']);
        Route::post('/update-admin-settings/{setting_name}/{status}', [AdminSettingController::class, 'updateAdminSettings']);

        Route::post('/user-site-data-cleared', [\App\Http\Controllers\UserLogController::class, 'userSiteDataCleared']);
        Route::post('/saved-activity-logs', [\App\Http\Controllers\ActiveMapUserController::class, 'savedActivityLogs']);
        Route::get('/active-login-sessions', [\App\Http\Controllers\ActiveLoginSessionController::class, 'index'])
            ->name('admin.active-login-sessions');
        Route::get('/active-login-sessions/user-locations', [\App\Http\Controllers\ActiveLoginSessionController::class, 'userLocations'])
            ->name('admin.active-login-sessions.user-locations');
        Route::post('/active-login-sessions/expire', [\App\Http\Controllers\ActiveLoginSessionController::class, 'expire'])
            ->name('admin.active-login-sessions.expire');
        Route::post('/active-login-sessions/expire-user', [\App\Http\Controllers\ActiveLoginSessionController::class, 'expireUser'])
            ->name('admin.active-login-sessions.expire-user');
        Route::post('/active-login-sessions/expire-all', [\App\Http\Controllers\ActiveLoginSessionController::class, 'expireAll'])
            ->name('admin.active-login-sessions.expire-all');
        Route::post('/active-login-sessions/toggle-password', [\App\Http\Controllers\ActiveLoginSessionController::class, 'togglePasswordAccess'])
            ->name('admin.active-login-sessions.toggle-password');
        Route::post('/active-login-sessions/toggle-location-optional', [\App\Http\Controllers\ActiveLoginSessionController::class, 'toggleLocationOptional'])
            ->name('admin.active-login-sessions.toggle-location-optional');
        Route::post('/active-login-sessions/toggle-holy-screen', [\App\Http\Controllers\ActiveLoginSessionController::class, 'toggleHolyScreen'])
            ->name('admin.active-login-sessions.toggle-holy-screen');

        // Admin-only user settings (cannot change own account here)
        Route::get('/user-settings', [\App\Http\Controllers\UserSettingsController::class, 'index'])
            ->name('admin.user-settings');
        Route::post('/user-settings/toggle', [\App\Http\Controllers\UserSettingsController::class, 'toggle'])
            ->name('admin.user-settings.toggle');

        Route::post('/invoice-detail/{inv_detail_id}/proceed-to-qc', [InvoiceController::class, 'proceedToQC']);
        Route::get('/quote-version/{id}', [\App\Http\Controllers\API\OrderController::class, 'quoteVersion']);

        Route::get('/get-customer-projects/{customer_id}', [UsCustomerOrderControllerl::class, 'getCustomerProjects']);
        Route::get('/download-dxf/{serial}/{dxf}', [PendingDielineController::class, 'downloadDxf']);
        Route::prefix('pending-requests')->group(function () {
            Route::get('get/data-tables', [PendingRequestController::class, 'getDataTables']);
            Route::post('status-update/{id}', [PendingRequestController::class, 'statusChange']);
            Route::get('{id}/upload-image', [PendingRequestController::class, 'uploadImage']);
            Route::post('{id}/save-selected-finishes', [PendingRequestController::class, 'saveSelectedFinishes']);
        });

        route::get('commercial-invoice/changing/{id}', 'App\Http\Controllers\ChangingInvoiceController@changeInvoiceRequest');
        route::post('commercial-invoice/changing/{id}', 'App\Http\Controllers\ChangingInvoiceController@changeInvoiceRequestPost');

        Route::prefix('invoice-changing')->name('invoice-changing.')->group(function () {
            Route::post('{id}/approve', [\App\Http\Controllers\ChangingInvoiceController::class, 'approve'])->name('approve');
            Route::post('{id}/reject', [\App\Http\Controllers\ChangingInvoiceController::class, 'reject'])->name('reject');
        });

        // Invoice Payment Heads Routes
        Route::prefix('invoice-payment-heads')->name('invoice-payment-heads.')->group(function () {
            Route::get('create', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'store'])->name('store');
            Route::get('trashed', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'trashed'])->name('trashed');
            Route::get('check-production-status/{invoice_id}', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'checkInvoiceProductionStatus'])->name('check-production-status');
            Route::get('{id}/edit', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'edit'])->name('edit');
            Route::get('{id}/invoices', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'getPaymentInvoices'])->name('invoices');
            Route::get('{id}/restore', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'restore'])->name('restore');
            Route::delete('{id}/force-delete', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'forceDelete'])->name('force-delete');
            Route::get('{id}', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'show'])->name('show');
            Route::put('{id}', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'update'])->name('update');
            Route::delete('{id}', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'destroy'])->name('destroy');

            Route::post('{id}/sync-with-odoo', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'syncWithOdoo'])->name('sync-with-odoo');
            Route::post('{id}/verify', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'verify'])->name('verify');
        });

        // Payment chase agent (sales follow-up after ship)
        // Voyager BREAD uses voyager.{slug}.index (tools/bread/index.blade.php)
        Route::prefix('payment-chases')->name('voyager.payment-chases.')->group(function () {
            Route::get('/', [PaymentChaseController::class, 'index'])->name('index');
            Route::post('{id}/promise', [PaymentChaseController::class, 'setPromise'])->name('promise');
            Route::post('{id}/snooze', [PaymentChaseController::class, 'snooze'])->name('snooze');
            Route::post('{id}/reason', [PaymentChaseController::class, 'updateReason'])->name('reason');
            Route::post('{id}/send-ai', [PaymentChaseController::class, 'sendAiReply'])->name('send-ai');
        });

        // Work order tracker (missing packing list after production threshold)
        Route::prefix('work-order-chases')->name('voyager.work-order-chases.')->group(function () {
            Route::get('/', [WorkOrderTrackerController::class, 'index'])->name('index');
            Route::post('{id}/reason', [WorkOrderTrackerController::class, 'setReason'])->name('reason');
            Route::post('{id}/expected-ship', [WorkOrderTrackerController::class, 'setExpectedShip'])->name('expected-ship');
            Route::post('{id}/production-not-ship', [WorkOrderTrackerController::class, 'markProductionNotShip'])->name('production-not-ship');
        });

        // Pending Odoo Invoices Route (completely separate to avoid conflicts)
        Route::get('pending-odoo-invoices', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'getPendingOdooInvoices']);
        Route::get('all-odoo-payments', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'paymentHead']);

        // Get customer invoices with outstanding amounts
        Route::get('get-customer-invoices/{customer_id}', [\App\Http\Controllers\InvoicePaymentHeadController::class, 'getCustomerInvoices']);

        // Invoice Discounts Routes
        Route::get('invoice-discounts/get/data', [\App\Http\Controllers\InvoiceDiscountController::class, 'getTableData']);

        // Invoice Adjustments (resource + table data)
        Route::get('invoice-adjustments/get/data', [\App\Http\Controllers\InvoiceAdjustmentController::class, 'getTableData']);
        Route::resource('invoice-adjustments', \App\Http\Controllers\InvoiceAdjustmentController::class)->names([
            'index' => 'voyager.invoice-adjustments.index',
            'create' => 'voyager.invoice-adjustments.create',
            'store' => 'voyager.invoice-adjustments.store',
            'show' => 'voyager.invoice-adjustments.show',
            'edit' => 'voyager.invoice-adjustments.edit',
            'update' => 'voyager.invoice-adjustments.update',
            'destroy' => 'voyager.invoice-adjustments.destroy',
        ]);

        Route::get('get-motivational-quote/{qyoteType}', [\App\Http\Controllers\Auth\CustomAuthController::class, 'getMotivationalQuote']);

        Route::any('get_order_by_product/{id}/{customer_id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getOrderByProduct']);
        Route::any('get_reprint_orders/{customer_id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getReprintOrders']);
        Route::any('get_finish_detail/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getFinishDetail']);

        Route::post('/log-inspect-activity', [\App\Http\Controllers\API\UserController::class, 'logInspect']);

        Route::get('/external-api-hit', function (Request $request) {
            Log::info('api hit ok');
            saveMylarSheetForPricing('1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM');
            saveMylarSheetForPricing('1PERLVZICl7kpT2gWtrsAUE0qBB1e5BLjbqFpinCxAnI');
            saveMachineSettings('1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM');
            saveMachineSettings('1PERLVZICl7kpT2gWtrsAUE0qBB1e5BLjbqFpinCxAnI');
            // event(new RefreshMylarLabourTimeEvent(""));
            return response()->json(['status' => 'success']);
        });
    });
});
Route::get('folding-carton-mobile/product/{id}', [\App\Http\Controllers\FoldingCartonMobileCalculatorController::class, 'productOptions'])->name('folding-carton-mobile.product');
Route::post('folding-carton-mobile/calculate', [\App\Http\Controllers\FoldingCartonMobileCalculatorController::class, 'calculate'])->name('folding-carton-mobile.calculate');
Route::post('folding-carton-mobile/predict-ai', [\App\Http\Controllers\FoldingCartonMobileCalculatorController::class, 'predictAi'])->name('folding-carton-mobile.predict-ai');
Route::get('folding-carton-mobile', [\App\Http\Controllers\FoldingCartonMobileCalculatorController::class, 'index'])->name('folding-carton-mobile.index');
Route::get('folding-carton-mobile-v2', [\App\Http\Controllers\FoldingCartonMobileCalculatorController::class, 'indexV2'])->name('folding-carton-mobile.index-v2');


Route::middleware(['web', 'auth'])->group(function () {
    Route::get('payment-chase/{fileName}', [PaymentChaseController::class, 'downloadDailyCsv'])
        ->where('fileName', 'payment-chase-pending-\d{4}-\d{2}-\d{2}\.csv')
        ->name('payment-chase.daily-csv');

    Route::get('mylar-bag-mobile/share-click-logs', [\App\Http\Controllers\MylarBagMobileController::class, 'shareClickLogs'])->name('mylar-bag-mobile.share-click-logs');
    Route::post('mylar-bag-mobile/calculate-price', [\App\Http\Controllers\MylarBagMobileController::class, 'calculatePrice'])->name('mylar-bag-mobile.calculate');
    Route::post('mylar-bag-mobile/share-click-log', [\App\Http\Controllers\MylarBagMobileController::class, 'logShareClick'])->name('mylar-bag-mobile.share-click-log');
    Route::get('mylar-bag-mobile', [\App\Http\Controllers\MylarBagMobileController::class, 'index'])->name('mylar-bag-mobile.index');


    Route::get('china-cost-calculator/click-logs', [\App\Http\Controllers\ChinaCostCalculatorController::class, 'clickLogs'])->name('china-cost-calculator.click-logs');
    Route::post('china-cost-calculator/calculate-price', [\App\Http\Controllers\ChinaCostCalculatorController::class, 'calculatePrice'])->name('china-cost-calculator.calculate');
    Route::post('china-cost-calculator/share-click-log', [\App\Http\Controllers\ChinaCostCalculatorController::class, 'logShareClick'])->name('china-cost-calculator.share-click-log');
    Route::get('china-cost-calculator', [\App\Http\Controllers\ChinaCostCalculatorController::class, 'index'])->name('china-cost-calculator.index');
    Route::get('china-ai-mylar-price/test', [\App\Http\Controllers\API\ChinaAiMylarPriceController::class, 'testPage'])->name('china-ai-mylar-price.test');
    Route::post('china-ai-mylar-price/test', [\App\Http\Controllers\API\ChinaAiMylarPriceController::class, 'testRun'])->name('china-ai-mylar-price.test.run');
    Route::get('china-ai-mylar-price/logs', [\App\Http\Controllers\API\ChinaAiMylarPriceController::class, 'logs'])->name('china-ai-mylar-price.logs');
});

// Phone web view for pending approvals. Guest page shows Zoho login.
Route::get('pending-approvals-mobile', [\App\Http\Controllers\PendingApprovalMobileController::class, 'index'])
    ->name('pending-approvals-mobile.index');
Route::get('pending-approvals-mobile/login/zoho', [\App\Http\Controllers\PendingApprovalMobileController::class, 'zohoLogin'])
    ->name('pending-approvals-mobile.zoho');
Route::post('pending-approvals-mobile/logout', [\App\Http\Controllers\PendingApprovalMobileController::class, 'logout'])
    ->name('pending-approvals-mobile.logout');
Route::get('pending-approvals-mobile/manifest.webmanifest', [\App\Http\Controllers\PendingApprovalMobileController::class, 'manifest'])
    ->name('pending-approvals-mobile.manifest');
Route::get('pending-approvals-mobile/icon/{size}', [\App\Http\Controllers\PendingApprovalMobileController::class, 'icon'])
    ->name('pending-approvals-mobile.icon');
Route::get('approvals-sw.js', [\App\Http\Controllers\PendingApprovalMobileController::class, 'serviceWorker'])
    ->name('pending-approvals-mobile.sw');

// Mobile RFQ: mobiletoken auto-login only on these URLs (must run before auth)
// Do not re-add 'web' here — RouteServiceProvider already applies it (double web breaks session after login).
Route::middleware(['mobile.token.login', 'auth'])->group(function () {
    Route::get('us-customer-order-latests-mobile', [UsCustomerOrderControllerl::class, 'mobileIndex'])
        ->name('us-customer-order-latests-mobile.index');
    Route::any('us-customer-order-latests-mobile/tab-data', [UsCustomerOrderControllerl::class, 'mobileGetTabData'])
        ->name('us-customer-order-latests-mobile.tab-data');
    Route::get('us-customer-order-latests-mobile/calculate-price/{id}', [UsCustomerOrderControllerl::class, 'mobileCalculatePrice'])
        ->name('us-customer-order-latests-mobile.calculate-price');

    // Mobile Entity / Pending Requests — approve-only (no create/edit/upload)
    Route::prefix('pending-requests-mobile')->group(function () {
        Route::get('/', [PendingRequestMobileController::class, 'index'])
            ->name('pending-requests-mobile.index');
        Route::get('get/data-tables', [PendingRequestMobileController::class, 'getDataTables'])
            ->name('pending-requests-mobile.data-tables');
        Route::post('status-update/{id}', [PendingRequestMobileController::class, 'statusChange'])
            ->name('pending-requests-mobile.status-update');
        Route::get('{id}', [PendingRequestMobileController::class, 'show'])
            ->name('pending-requests-mobile.show');
    });

    Route::get('pending-approvals-mobile/feed', [\App\Http\Controllers\PendingApprovalMobileController::class, 'feed'])
        ->name('pending-approvals-mobile.feed');
});

Route::get('/shipment', [\App\Http\Controllers\TestController::class, 'upsShipment']);
Route::get('/search/orderform', [\App\Http\Controllers\MobileDashboardController::class, 'searchOrderForm']);
Route::get('xmlget/{id}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'xml_input']);




Route::get('auth/zoho', [App\Http\Controllers\Auth\ZohoController::class, 'redirectToProvider']);
Route::post('auth/zoho/prepare', [App\Http\Controllers\Auth\ZohoController::class, 'prepareLogin']);
Route::get('auth/zoho/callback', [App\Http\Controllers\Auth\ZohoController::class, 'handleProviderCallback']);
Route::get('/sync-users1', function () {
    $users = \App\Models\User::find(1); // Adjust according to your user model
    $zohoService = new \App\Services\Zoho\ZohoUserService();
    $zohoService->syncUsers($users->toArray());

    return 'Users synced!';
});

Route::get('/sync-users', function () {
    $zohoAuthService = new ZohoAuthService(); // Create an instance of ZohoAuthService
    $zohoUserService = new ZohoUserService($zohoAuthService); // Pass it to ZohoUserService
    $users = \App\Models\User::where('id', 1)->get(); // Adjust according to your user model
    // Now you can use $zohoUserService to call its methods
    $zohoUserService->userupdatetoken($users);
});
Route::get('/tag_update', function () {
    $zohoAuthService = new ZohoAuthService(); // Create an instance of ZohoAuthService
    $zohoUserService = new ZohoUserService($zohoAuthService); // Pass it to ZohoUserService
    $zohoUserService->tag_update();
});

Route::get('/read-data', [SheetController::class, 'readData']);
Route::get('/search', [\App\Http\Controllers\AppendSearchController::class, 'search']);
Route::get('/search/by-name', [\App\Http\Controllers\AppendSearchController::class, 'searchByName']);
Route::get('/search/by-name/records', [\App\Http\Controllers\AppendSearchController::class, 'searchByNameRecords']);
Route::get('/search/by-name/more', [\App\Http\Controllers\AppendSearchController::class, 'searchByNameMore']);
Route::get('/quickview/{id}', [\App\Http\Controllers\QueryReportAllController::class, 'quickview']);

Route::any('/add-document', [\App\Http\Controllers\testnotcontroller::class, 'sendNotification']);


Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->intended(config('voyager.user.redirect', '/admin'));
    }
    return redirect('/admin/login');
})->name('login');
// POST login (GET is registered before Voyager::routes above).
Route::post('/admin/login', [CustomAuthController::class, 'postLogin'])->name('voyager.login');
Route::post('/admin/motivational-quote/mark-shown', [CustomAuthController::class, 'markMotivationalQuoteAsShown'])->name('motivational-quote.mark-shown')->middleware('auth');

Route::any('/aiprice', [\App\Http\Controllers\TestingController::class, 'ai']);

Route::get('/quote-form', [QuoteController::class, 'showForm'])->name('quote.form');
Route::get('/quote-submit', [QuoteController::class, 'submitForm'])->name('quote.submit');
Route::get('/quote-version/{id}', [\App\Http\Controllers\API\OrderController::class, 'quoteVersion']);
Route::get('/dynamic-order-form/{id}', [\App\Http\Controllers\CompleteOrderPortalController::class, 'viewPdfOrderForm']);
Route::get('/hidle-berge-prices-excel-view', [\App\Http\Controllers\Twilio\TwilioController::class, 'hidleBergPricesView']);

Route::get('/image-proxy', [\App\Http\Controllers\CustomQuoteController::class, 'proxy']);

// Custom Artwork Routes
Route::prefix('custom-artwork')->name('custom-artwork.')->group(function () {
    Route::get('/', [App\Http\Controllers\CustomArtworkController::class, 'index'])->name('index');
    Route::get('/artworks', [App\Http\Controllers\CustomArtworkController::class, 'getArtworks'])->name('getArtworks');
});

route::get('us-query-to-quotation2/{id}/download_pdf', 'App\Http\Controllers\UsQueryToQuotationController@download_pdf');
route::get('us-query-to-quotation2/{id}', 'App\Http\Controllers\UsQueryToQuotationController@showwithoutadmin');
Route::get('custom-quote', [\App\Http\Controllers\CustomQuoteController::class, 'getCustomQuote']);

route::get('/us-order-packing-lists/{id}/download_pdf', 'App\Http\Controllers\UsCustomers\UsOrderPackingListController@download_pdf');
Route::get('/view-invoice/{id}', [UsCustomerOrderAccountController::class, 'viewInvoice']);

Route::get('/checkorder/{id}', [\App\Http\Controllers\CombinationController::class, 'ok']);
