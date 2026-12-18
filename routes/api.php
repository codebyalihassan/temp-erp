<?php

use App\Events\RefreshMylarLabourTimeEvent;
use App\Http\Controllers\API\BaAppController;
use App\Http\Controllers\API\CustomerAppController;
use App\Http\Controllers\API\AdminAppController;
use App\Http\Controllers\API\MobileRfqController;
use App\Http\Controllers\API\MobileReportsController;
use App\Http\Controllers\API\WhatsAppWebhookController;
use App\Http\Controllers\WhatsAppApiController;
use App\Http\Controllers\Twilio\TwilioController;
use App\Http\Controllers\API\CustomMylarBagController;
use App\Http\Controllers\API\ExhibitionQuoteController;
use App\Http\Controllers\API\DynamicQrCodeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SheetController;
use App\Http\Controllers\API\GoogleSheetController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\DesignArtifitialController;
use App\Http\Controllers\API\CliqController;
use App\Http\Controllers\API\ZohoSignWebhookController;
use App\Http\Controllers\DocuSealController;
use App\Http\Controllers\API\LabelPriceController;
use App\Http\Controllers\API\ChinaAiMylarPriceController;
use App\Http\Controllers\API\Print247CeoDashboardController;
use App\Http\Controllers\API\Print247LcdSalesDashboardController;
use App\Models\User;

Route::post('zoho-sign/webhook', ZohoSignWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('api.zoho-sign.webhook');

Route::post('docuseal/webhook', [DocuSealController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('api.docuseal.webhook');

Route::any('whatsapp/message-webhook', [WhatsAppApiController::class, 'messageWebhook'])
    ->middleware('throttle:120,1')
    ->name('api.whatsapp.message-webhook');

/*
|--------------------------------------------------------------------------
| Print247 CEO Dashboard API (read-only, server-to-server)
| Controller: Print247CeoDashboardController
| Spec: docs/CEO_DASHBOARD_API.md
| Auth: Authorization: Bearer <DASHBOARD_API_TOKEN>
|--------------------------------------------------------------------------
*/
Route::prefix('dashboard/v1')
    ->middleware(['cors', 'auth.print247_ceo_dashboard', 'throttle:' . (int) config('print247_ceo_dashboard.rate_limit_per_minute', 120) . ',1'])
    ->group(function () {
        Route::get('auth/check', [Print247CeoDashboardController::class, 'authCheck']);
        Route::get('overview', [Print247CeoDashboardController::class, 'overview']);
        Route::get('reps', [Print247CeoDashboardController::class, 'reps']);
        Route::get('customers', [Print247CeoDashboardController::class, 'customers']);
        Route::get('leads', [Print247CeoDashboardController::class, 'leads']);
        Route::get('quotes', [Print247CeoDashboardController::class, 'quotes']);
        Route::get('quotes/{id}/events', [Print247CeoDashboardController::class, 'quoteEvents'])->where('id', '[0-9]+');
        Route::get('orders', [Print247CeoDashboardController::class, 'orders']);
        Route::get('invoices', [Print247CeoDashboardController::class, 'invoices']);
        Route::get('invoices/{id}', [Print247CeoDashboardController::class, 'invoiceShow'])->where('id', '[0-9]+');
        Route::get('payments', [Print247CeoDashboardController::class, 'payments']);
    });

/*
|--------------------------------------------------------------------------
| Print247 LCD Sales Dashboard API (Live Ops / Sales Telemetry)
| Controller: Print247LcdSalesDashboardController
| Spec: docs/LCD_SALES_DASHBOARD_API.md
| Auth: Authorization: Bearer <LCD_SALES_DASHBOARD_API_TOKEN>
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Print247 LCD Dashboard API (Sales + Production + Shipment)
| Controller: Print247LcdSalesDashboardController
| Spec: docs/LCD_SALES_DASHBOARD_API.md + public/Print247 LCD .txt
|       + public/_--  -success-_ .txt (shipment)
| Auth: Authorization: Bearer <LCD_SALES_DASHBOARD_API_TOKEN>
|--------------------------------------------------------------------------
*/
Route::prefix('lcd-sales-dashboard/v1')
    ->middleware([
        'cors',
        'auth.api_token',
        'throttle:' . (int) config('print247_lcd_sales_dashboard.rate_limit_per_minute', 120) . ',1',
    ])
    ->group(function () {
        Route::get('auth/check', [Print247LcdSalesDashboardController::class, 'authCheck']);
        Route::get('telemetry', [Print247LcdSalesDashboardController::class, 'telemetry']);
        Route::get('production/telemetry', [Print247LcdSalesDashboardController::class, 'productionTelemetry']);
        Route::get('shipment/telemetry', [Print247LcdSalesDashboardController::class, 'shipmentTelemetry']);
    });

Route::middleware(\App\Http\Middleware\CORS::class)->group(function () {
    Route::post('get-access-token', 'App\Http\Controllers\API\LoginController@getAccessToken');
    Route::get('/get-token/{token}', [\App\Http\Controllers\QueryPriceController::class, 'getToken']);
    Route::get('/design-artifitial/get-token/{token}', [DesignArtifitialController::class, 'getToken']);
    Route::any('zoho-token', [\App\Http\Controllers\Twilio\TwilioController::class, 'zoho_redirect_uri']);
    Route::any('zoho/webhook', [App\Http\Controllers\API\ZohoController::class, 'webhook']);
    Route::get('fast-ip', fn() => getFastIp());
    Route::any('e-com-users', [\App\Http\Controllers\API\EComController::class, 'getEComUsers']);
    Route::post('/add-leads-to-portal', [\App\Http\Controllers\API\ExhibitionDetailController::class, 'addLeadToPortal']);
    Route::get('commission-report', [\App\Http\Controllers\API\LoginController::class, 'commissionReport']);
});

Route::get('browse_for_colorwing', [\App\Http\Controllers\CombinationController::class, 'browse_for_colorwing']);

// Google Sheets endpoints
Route::prefix('google-sheets')
    ->group(function () {
        //        Route::get('sheet-titles', [GoogleSheetController::class, 'sheetTitles']);
        Route::get('values', [GoogleSheetController::class, 'get']);
        //        Route::post('append', [GoogleSheetController::class, 'append']);
        Route::get('update', [GoogleSheetController::class, 'update']);
        Route::get('finishing-prices-sync-preview', [GoogleSheetController::class, 'finishingPricesSyncPreview']);
        Route::post('finishing-prices-sync-apply', [GoogleSheetController::class, 'finishingPricesSyncApply']);
    });

// For Customer Portal Protected Routes
Route::middleware(['auth.api_token', 'cors'])->group(function () {
    Route::get('project/{customer_id}', [App\Http\Controllers\API\CustomerPortalController::class, 'index']);
    Route::get('project_detail/{project_id}', [App\Http\Controllers\API\CustomerPortalController::class, 'projectDetails']);
    Route::get('customers', [App\Http\Controllers\API\CustomerPortalController::class, 'customers']);
});

// Must be registered before /dashboard/{token}. That wildcard matches any
// extra segment (quotes, orders, lead-outcomes) and api_token_check answers [].
Route::middleware(['auth.api_token', 'cors'])->group(function () {
    Route::post('dashboard/lead-outcomes', [App\Http\Controllers\API\EcommerceDashboardController::class, 'leadOutcomes']);
    Route::get('dashboard/quotes', [App\Http\Controllers\API\EcommerceDashboardController::class, 'quotes']);
    Route::get('dashboard/orders', [App\Http\Controllers\API\EcommerceDashboardController::class, 'orders']);
});

// For Sale and Design  Dashboard Erp Protected Routes
Route::middleware(['api_token_check', 'cors'])->group(function () {
    Route::any('/noof/quries', [\App\Http\Controllers\MobileDashboardController::class, 'getNoOfQuery']);
    Route::any('/dueinvoice', [\App\Http\Controllers\MobileDashboardController::class, 'dueInvoice']);
    Route::any('/queryinfo', [\App\Http\Controllers\MobileDashboardController::class, 'queryInfo']);
    Route::any('/invoice-analytics', [\App\Http\Controllers\MobileDashboardController::class, 'InvoiceAnalysis']);
    Route::any('/sale-analytics', [\App\Http\Controllers\MobileDashboardController::class, 'saleAnalysis']);
    Route::any('/bestagents', [\App\Http\Controllers\MobileDashboardController::class, 'bestAgents']);
    Route::any('/orderform', [\App\Http\Controllers\MobileDashboardController::class, 'orderForm']);
    Route::any('/all/orderform', [\App\Http\Controllers\MobileDashboardController::class, 'allOrderForm']);
    Route::any('/search/orderform', [\App\Http\Controllers\MobileDashboardController::class, 'searchOrderForm']);
    Route::any('/overdue/clients', [\App\Http\Controllers\MobileDashboardController::class, 'overDueClients']);
    Route::get('/getquery/{id}', [\App\Http\Controllers\MobileDashboardController::class, 'getQuery']);
    Route::any('/querypost', [\App\Http\Controllers\MobileDashboardController::class, 'QueryPost']);
    Route::any('/dashboard/bundle', [\App\Http\Controllers\MobileDashboardController::class, 'dashboardBundle']);
    Route::any('/dashboard/dev', [\App\Http\Controllers\MobileDashboardController::class, 'dashboardToken']);
    Route::any('/dashboard/{token}', [\App\Http\Controllers\MobileDashboardController::class, 'dashboardToken'])
        ->where('token', '[0-9]+');
    Route::any('/pdfpiechart', [\App\Http\Controllers\PdfController::class, 'pdfpiechart']);
    Route::any('/pdftopgraph', [\App\Http\Controllers\PdfController::class, 'pdftopgraph']);
    Route::any('/accuracy', [\App\Http\Controllers\PdfController::class, 'accuracy']);
    Route::any('/active/agent', [\App\Http\Controllers\MobileDashboardController::class, 'getActiveAgent']);
    Route::any('/saleanalysiss', [\App\Http\Controllers\MobileDashboardController::class, 'InvoiceAnalysiss']);
});

// Custom Mylor Bag Quote Sync Routes
Route::middleware(['auth.api_token', 'cors'])
    ->prefix('sync')
    ->controller(App\Http\Controllers\API\SyncWhatsappQuoteFinishes::class)
    ->group(function () {
        Route::get('product-categories', 'getProductCategories');
        Route::get('products', 'getProducts');
        Route::get('materials', 'getMaterials');
        Route::get('finishes', 'getFinishes');
    });

Route::middleware(['auth.api_token', 'cors'])->group(function () {
    Route::any('/get_price_for_custom_mylor_bag', [\App\Http\Controllers\CustomQuoteController::class, 'storeforCustomMylorBag'])->name('get_price_for_custom_mylor_bag');;
    Route::any('/get_price_for_custom_mylor_bag_preview', [\App\Http\Controllers\API\CustomMylorBagPriceController::class, 'calculate'])->name('get_price_for_custom_mylor_bag_preview');
    Route::any('/get_price_for_sale_rep_print247', [\App\Http\Controllers\API\CustomMylorBagPriceController::class, 'calculate'])->name('get_price_for_sale_rep_print247');
    Route::any('/customers/{salerepid}', [\App\Http\Controllers\CustomQuoteController::class, 'customer']);
    //    Route::any('/custom-quote-submit', [\App\Http\Controllers\CustomQuoteController::class, 'store']);
    Route::any('/create-custom-query', [\App\Http\Controllers\CustomQuoteController::class, 'createCustomQuery']);
    Route::get('ai-pricing/{detailId}', [\App\Http\Controllers\API\AIPricingController::class, 'suggestPrice']);
    Route::get('ai-pricing/dataset/{detailId}', [\App\Http\Controllers\API\AIPricingController::class, 'historyDataset']);
    Route::post('query-prices-store', [\App\Http\Controllers\QueryPriceController::class, 'store']);
    Route::get('mylar-products/{id?}', [\App\Http\Controllers\QueryPriceController::class, 'mylarProducts']);
    Route::get('mylar-materials', [\App\Http\Controllers\QueryPriceController::class, 'mylarMaterials']);
    Route::post('mylar-calculate-price', [\App\Http\Controllers\MylarBagMobileController::class, 'calculatePrice']);
    Route::post('mylar-predict-ai', [\App\Http\Controllers\MylarBagMobileController::class, 'predictAi']);
    Route::post('mylar/china-ai-price', [ChinaAiMylarPriceController::class, 'getPrice'])
        ->name('api.mylar.china-ai-price');
    Route::post('labels/get-price', [LabelPriceController::class, 'getPrice'])
        ->name('api.labels.get-price');
    Route::get('labels/products/{id?}', [LabelPriceController::class, 'products'])
        ->where('id', '[0-9]+')
        ->name('api.labels.products');
    Route::get('labels/materials', [LabelPriceController::class, 'materials'])
        ->name('api.labels.materials');

    Route::get('mylar-thickness', function () {
        $data = array_map(function ($item) {
            return [
                "id" => $item,
            ];
        }, thicknessMicrons());
        return response()->json(["status" => 'success', "message" => "Mylar thickness fetched successfully", "data" => $data]);
    });
    Route::any('get-quote-price-for-whatsapp', [App\Http\Controllers\API\QuoteAiWhatsappController::class, 'getPriceForWhatsapp']);
    Route::any('/usa-states-amounts', [App\Http\Controllers\API\OrderController::class, 'usaStatesAmount']);
    Route::get('get-query-data/{id}', [App\Http\Controllers\API\OrderController::class, 'getQueryData']);
});

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

// Native Expo RFQ app — auth via users.mobile_token (Bearer)
// cors first so OPTIONS preflight never hits auth
Route::middleware(['cors', 'auth.mobile_token'])->prefix('mobile-rfq')->group(function () {
    Route::options('{any?}', function () {
        return response('', 204);
    })->where('any', '.*');
    Route::get('me', [MobileRfqController::class, 'me']);
    Route::get('browse', [MobileRfqController::class, 'browse']);
    Route::get('reports', [MobileReportsController::class, 'dashboard']);
    Route::post('{id}/status', [MobileRfqController::class, 'updateStatus']);
    Route::get('{id}/calculate-price', [MobileRfqController::class, 'showCalculatePrice']);
    Route::put('{id}/calculate-price', [MobileRfqController::class, 'saveCalculatePrice']);
    Route::get('{id}/get-shipment-cost/{shipmentId}', [MobileRfqController::class, 'getShipmentCost']);
    Route::get('{id}/quote-html', [MobileRfqController::class, 'quoteShowHtml']);
    Route::get('details/{detailId}/quote-versions/{versionId}', [MobileRfqController::class, 'quoteVersionShow']);
    Route::get('details/{detailId}/quote-versions/{versionId}/html', [MobileRfqController::class, 'quoteVersionHtml']);
    Route::post('details/{detailId}/predict-tiers', [MobileRfqController::class, 'predictTiers']);
});

Route::middleware(['auth.api_token', 'cors'])->group(function () {
    Route::prefix('analytics')->group(function () {
        Route::any('sales-analytics', [App\Http\Controllers\API\AnalyticsController::class, 'salesAnalytics']);
        Route::any('sales-summary', [App\Http\Controllers\API\AnalyticsController::class, 'salesSummary']);
        Route::any('design-analytics', [App\Http\Controllers\API\AnalyticsController::class, 'designAnalytics']);
    });
});

Route::middleware(['auth.api_token', 'cors'])->group(function () {
    Route::post('zoho_project', [App\Http\Controllers\Auth\ZohoController::class, 'zoho_project_post']);
    Route::post('zoho_contact', [App\Http\Controllers\Auth\ZohoController::class, 'zoho_contact']);
    Route::post('zoho_customers', [App\Http\Controllers\Auth\ZohoController::class, 'zoho_customers']);
    Route::get('get-payments', [App\Http\Controllers\API\PaymentController::class, 'getPayments']);
    Route::get('get-quotes', [App\Http\Controllers\API\EcommerceDashboardController::class, 'getQuotes']);
    Route::get('get-users', [App\Http\Controllers\API\PaymentController::class, 'getUsers']);


    Route::get('facilities', [\App\Http\Controllers\API\FacilityController::class, 'facilities']);



    //NFC-APIS
    Route::get('nfc-orders', [\App\Http\Controllers\API\VerysisController::class, 'getNFCOrders']);
    Route::get('nfc-order-detail/{id}', [\App\Http\Controllers\API\VerysisController::class, 'getNFCOrderDetail']);
    Route::post('update-nfc-order-inward-links/{id}', [\App\Http\Controllers\API\VerysisController::class, 'updateNFCOrderInwardLinks']);




    Route::prefix("custom-mylar-bag")->group(function () {
        Route::post('create-invoice', [CustomMylarBagController::class, 'createInvoice']);
    });

    Route::apiResource('exhibition-quotes', ExhibitionQuoteController::class);


    Route::prefix('order-packing-lists')->group(function () {
        Route::post('/', [\App\Http\Controllers\API\UsOrderPackingListController::class, 'store']);
    });

    Route::get('shipment-tag-orders', [\App\Http\Controllers\ShipmentTagController::class, 'shipmentTagOrdersForAPIs']);

    Route::post('customer-360-ai-analysis', [\App\Http\Controllers\API\Customer360AiAnalysisController::class, 'store']);

        Route::get('sale-agents', [App\Http\Controllers\API\AnalyticsController::class, 'saleAgents']);
});


Route::middleware(['cors', 'auth.api_token'])->group(function () {
    Route::prefix("customer-app")->group(function () {
        Route::get('projects', [CustomerAppController::class, 'projectBrowse']);
        Route::get('projects/{id}', [CustomerAppController::class, 'projectDetails']);
        Route::get('get-quotes', [CustomerAppController::class, 'getQuotes']);
        Route::get('get-estimates', [CustomerAppController::class, 'getEstimates']);
        Route::get('get-invoices', [CustomerAppController::class, 'getInvoices']);
        Route::get('past-orders', [CustomerAppController::class, 'pastOrders']);
        Route::get('order-detail/{id}', [CustomerAppController::class, 'orderDetail']);
        Route::get('get-shipment-addresses', [CustomerAppController::class, 'getShipmentAddresses']);
        Route::get('quote-detail/{id}', [CustomerAppController::class, 'getQuoteDetails']);
        Route::get('invoice-detail/{id}', [CustomerAppController::class, 'getInvoiceDetails']);
        Route::get('shipping-addresses', [CustomerAppController::class, 'shippingAddresses']);
    });

    Route::prefix("ba-app")->group(function () {

        Route::get('dashboard', [BaAppController::class, 'dashboard']);
        Route::get('customers', [BaAppController::class, 'customers']);
        Route::get('customers/{id}', [BaAppController::class, 'customerDetails']);
        Route::get('wallet', [BaAppController::class, 'wallet']);
        Route::get('payout-bank-details', [BaAppController::class, 'payoutBankDetails']);
        Route::post('payout-request', [BaAppController::class, 'payoutRequest']);

        Route::get('profile', [BaAppController::class, 'profile']);
        Route::get('associates', [BaAppController::class, 'associates']);
        Route::get('payment-methods', [BaAppController::class, 'paymentMethods']);
        Route::post('payment-methods', [BaAppController::class, 'addPaymentMethod']);
        Route::post('payment-methods/status/{id}', [BaAppController::class, 'changePaymentMethodStatus']);
    });

    Route::prefix("admin-app")->group(function () {
        Route::get('dashboard', [AdminAppController::class, 'dashboard']);
        Route::get('customers', [AdminAppController::class, 'customers']);
        Route::get('projects', [AdminAppController::class, 'projects']);
        Route::get('projects/{id}', [AdminAppController::class, 'projectDetails']);
        Route::get('quotes', [AdminAppController::class, 'quotes']);
        Route::get('quotes/{id}', [AdminAppController::class, 'getQuoteDetails']);
        Route::get('invoices', [AdminAppController::class, 'getInvoices']);
        Route::get('invoices/{id}', [AdminAppController::class, 'getInvoiceDetails']);
        Route::get('orders', [AdminAppController::class, 'getAllOrders']);
        Route::get('orders/{id}', [AdminAppController::class, 'orderDetail']);
        Route::get('finance', [AdminAppController::class, 'finances']);
    });
});






// imp route  for processing
Route::any('getdata/{name}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getdata']);
Route::get('getdata2/{name}', [\App\Http\Controllers\UsCustomers\ManualUploadingController::class, 'getdataManual']);
Route::get('getdata3/{name}', [\App\Http\Controllers\ATestController::class, 'getdataDynamic']);
Route::post('getdata4', [\App\Http\Controllers\XmlDynamicDataController::class, 'getDataByQuery']);
Route::get('get-xml-count/{type}/{name}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'getXmlCount']);
Route::get('/download-processing-file/{query_number}', [\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class, 'downloadProcessingFile']);


Route::any('testok', [\App\Http\Controllers\ATestController::class, 'test']);
Route::get('combinations/{id}', [\App\Http\Controllers\CombinationController::class, 'combination']);
Route::get('combinations/{id}/get-pdf-data', [\App\Http\Controllers\CombinationController::class, 'getPdfData']);
Route::get('combinations/{id}/cmx-pricing-sheet', [\App\Http\Controllers\CombinationCmPricingSheetController::class, 'showApi']);
Route::post('combinations/{id}/update-die', [\App\Http\Controllers\CombinationController::class, 'updateDie']);

Route::middleware(['cors'])->group(function () {
    Route::get('combination-pdf/{id}', [\App\Http\Controllers\CombinationController::class, 'makeCombinationPdf']);
    Route::get('order-pdf/{id}', [\App\Http\Controllers\CombinationController::class, 'makeOrderPdf']);
});

Route::prefix("dynamic-qrcode")->middleware(['cors'])->group(function () {

    Route::get('order/{id}', [DynamicQrCodeController::class, 'order']);
});
Route::get('usa-order-pricing/{orderNo}', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'calculate']);
Route::get('usa-order-pricing/{orderNo}', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'calculate']);
Route::get('usa-order-pricing/{orderNo}/machine-rates', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'machineRates']);
Route::post('usa-order-pricing/{orderNo}/dynamic-jobs', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'calculateWithDynamicJobs']);
Route::post('usa-order-pricing-plan/{orderNo}/dynamic-jobs', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'planWithDynamicJobs']);
Route::get('get-query-plan/{id}', [\App\Http\Controllers\XmlDynamicDataController::class, 'getQueryPlan']);
Route::get('usa-order-pricing-plan/{orderNo}', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'plan']);
Route::get('usa-order-invoice/{orderNo}', [\App\Http\Controllers\API\UsaOrderPricingController::class, 'invoice']);
Route::get('material', [\App\Http\Controllers\API\ColorWingApiController::class, 'material']);
Route::get('all_finish_print247', [\App\Http\Controllers\API\ColorWingApiController::class, 'allFinishPrint247']);

Route::post('/cliq/manager-approval', [CliqController::class, 'managerApproval']);



Route::middleware(['cors'])->group(function () {
    Route::match(['POST', 'OPTIONS'], '/real-time-uppings', [\App\Http\Controllers\RealTimeUppingController::class, 'store']);
});

// Standalone China AI Final Unit Cost (no RFQ/quote records; logged in china_ai_unit_cost_api_logs)
Route::middleware(['cors', 'auth.api_token', 'throttle:60,1'])->group(function () {
    Route::post('china-ai/unit-cost', [\App\Http\Controllers\API\ChinaAiUnitCostController::class, 'getUnitCost'])
        ->name('api.china-ai.unit-cost');
    Route::get('quote/pdf/reference/{referenceId}', [\App\Http\Controllers\API\QuotePdfController::class, 'showByReference'])
        ->whereNumber('referenceId')
        ->name('api.quote.pdf.reference');
    Route::get('quote/pdf/{id}', [\App\Http\Controllers\API\QuotePdfController::class, 'show'])
        ->whereNumber('id')
        ->name('api.quote.pdf');
});


// Live Chat Takeover - incoming webhook from website backend
