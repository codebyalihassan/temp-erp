<?php

namespace App\Http\Controllers\Auth;

use App\ActivityLog;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\ErpLoginSession;
use App\Models\ZohoWebhook;
use App\Project;
use App\Session as SessionModel;
use App\Services\DeviceTrackingService;
use App\Services\Zoho\ZohoAuthService;
use App\Services\Zoho\ZohoCustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use DateTime;

class ZohoController extends Controller
{

    public $zohoAuthService;
    public $zohoCustomerService;

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
        $this->zohoCustomerService = new ZohoCustomerService();

    }

    public function redirectToProvider()
    {

        // $a = Socialite::driver('zoho')->redirect();
        // dd($a);
        return Socialite::driver('zoho')->redirect();
    }

    /**
     * Stash browser/device payload + lat/long in session, then send the browser
     * through a full-page GET to auth/zoho so Socialite can store OAuth state
     * in the same session that Zoho will redirect back to.
     */
    public function prepareLogin(Request $request)
    {
        try {
            app(DeviceTrackingService::class)->stashDevicePayload($request);
        } catch (\Throwable $e) {
            // Continue OAuth even if device stash fails.
        }

        $request->session()->put('login_latitude', $request->input('latitude'));
        $request->session()->put('login_longitude', $request->input('longitude'));
        $request->session()->put('login_location_accuracy', $request->input('location_accuracy'));
        $request->session()->save();

        // Do NOT call Socialite::redirect() here (AJAX). That stores OAuth state
        // in a request that never leaves the browser as a top-level navigation,
        // which commonly causes InvalidStateException on callback.
        $redirectUrl = url('auth/zoho');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    public function handleProviderCallback()
    {
        \Log::info("Zoho Callback.......");

        try {
            $user = Socialite::driver('zoho')->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            // Session state can still be lost (load balancer / cookie / long Zoho delay).
            // Authorization code remains one-time and client-bound; fall back to stateless.
            \Log::warning('Zoho OAuth InvalidStateException — retrying stateless', [
                'message' => $e->getMessage(),
            ]);
            try {
                $user = Socialite::driver('zoho')->stateless()->user();
            } catch (\Throwable $retry) {
                \Log::error('Zoho OAuth callback failed after stateless retry', [
                    'message' => $retry->getMessage(),
                ]);

            return $this->zohoLoginFailedRedirect('Zoho login expired or session was lost. Please try again.');
            }
        } catch (\Throwable $e) {
            \Log::error('Zoho OAuth callback failed', [
                'message' => $e->getMessage(),
            ]);

            return $this->zohoLoginFailedRedirect('Zoho login failed. Please try again.');
        }

        \Log::info("Zoho Callback User.......");
        \Log::info(json_encode($user));

        // Find or create a user in your database
        $response = $this->findOrCreateUser($user);
        \Log::info("Zoho Callback Response.......");
        \Log::info(json_encode($response));
        if (@$response['success'] == 0) {
            if ($return = $this->consumeMobileApprovalsReturn()) {
                \Log::info("This Zoho email is not linked to an ERP user......");
                \Log::info("Redirecting to ......  ".$return);
                return redirect($return)->with('approval_login_error', 'This Zoho email is not linked to an ERP user.');
            }
            // if(checkUserRoles('it_department')){
                return redirect('/admin/us-customer-order-latests');
            // }
            return redirect('/admin/reports');
        }
        $authUser = $response['user'];

        if ($authUser->is_active == 1) {
            // Log the user in
            Auth::login($authUser, true);

            $latitude = request()->session()->pull('login_latitude');
            $longitude = request()->session()->pull('login_longitude');
            $accuracy = request()->session()->pull('login_location_accuracy');
            $hasGps = $latitude !== null && $latitude !== '' && $longitude !== null && $longitude !== '';

            // Location is enforced after login (master layout). Admins + allowlisted emails are exempt.
            try {
                ActivityLog::create([
                    'ip_address' => request()->ip(),
                    'user_id' => $authUser->id,
                    'username' => $authUser->name ?? null,
                    'longitude' => $longitude,
                    'latitude' => $latitude,
                    'status' => 'Login',
                ]);
            } catch (\Throwable $e) {
                // Activity log must never block Zoho login.
            }

            if ($hasGps) {
                request()->session()->put('location_verified', true);
                request()->session()->forget('location_grace_until');
                request()->session()->put('login_latitude', $latitude);
                request()->session()->put('login_longitude', $longitude);
                request()->session()->put('login_location_accuracy', $accuracy);
            } else {
                request()->session()->forget('location_verified');
                $grace = class_exists(\App\Http\Middleware\EnsureLocationAccess::class)
                    ? \App\Http\Middleware\EnsureLocationAccess::GRACE_SECONDS
                    : 20;
                request()->session()->put('location_grace_until', time() + $grace);
                request()->session()->put('location_grace_used', 1);
            }

            try {
                $deviceData = app(DeviceTrackingService::class)->pullStashedDevicePayload(request());
                app(DeviceTrackingService::class)->recordLogin(
                    $authUser,
                    request(),
                    ErpLoginSession::METHOD_ZOHO,
                    $deviceData
                );
            } catch (\Throwable $e) {
                // Device tracking must never block Zoho login.
            }

            try {
                if (function_exists('syncUserLoginSession')) {
                    // Pass GPS when available; syncUserLoginSession also reads session login_* coords.
                    syncUserLoginSession(
                        $authUser->id,
                        request()->session()->getId(),
                        request()->ip(),
                        request()->userAgent(),
                        $latitude,
                        $longitude
                    );
                } else {
                    SessionModel::updateOrCreate(
                        ['id' => request()->session()->getId()],
                        [
                            'user_id' => $authUser->id,
                            'user_agent' => request()->userAgent(),
                            'ip_address' => request()->ip(),
                            'last_activity' => time(),
                            'active' => 1,
                            'latitude' => ($latitude !== null && $latitude !== '') ? (string) $latitude : null,
                            'longitude' => ($longitude !== null && $longitude !== '') ? (string) $longitude : null,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                // Session tracking must never block Zoho login.
            }
        }
        userLoggedIn();

        if (Auth::check()) {
            if ($return = $this->consumeMobileApprovalsReturn()) {
                request()->session()->put('is_mobile_app', true);
                return redirect($return);
            }
        }
                
        // Redirect to the Voyager admin panel or a default page
        if(checkUserRoles('it_department')){
            return redirect('/admin/us-customer-order-latests');
        }elseif (checkUserRoles('dieline')) {
            return redirect('/admin/pending-dielines');
        }elseif (checkUserRoles('Designer')) {
            return redirect('/admin/pdfs');
        }elseif (checkUserRoles('accountant')) {
            return redirect('/admin/query-account');
        }elseif (checkUserRoles('send-production-order')) {
            return redirect('/admin/customer-orders');
        }elseif (checkUserRoles('logistic')) {
            return redirect('/admin/portal-complete-orders');
        }elseif (checkUserRoles('networking')) {
            return redirect('/admin/imp-urls');
        }
        return redirect('/admin/reports');
    }

    /**
     * Approvals web view sets this before Zoho OAuth so login lands back on the phone app.
     */
    private function consumeMobileApprovalsReturn(): ?string
    {
        $raw = (string) session()->pull('after_login_url', '');
        $path = parse_url($raw, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = $raw;
        }
        $path = '/' . ltrim($path, '/');
        if ($path === '/pending-approvals-mobile' || strpos($path, '/pending-approvals-mobile/') === 0) {
            return '/pending-approvals-mobile';
        }
        if ($raw !== '') {
            session()->put('after_login_url', $raw);
        }

        return null;
    }

    private function zohoLoginFailedRedirect(string $message)
    {
        if ($return = $this->consumeMobileApprovalsReturn()) {
            return redirect($return)->with('approval_login_error', $message);
        }

        return redirect('/admin/login')->withErrors([
            'email' => $message,
        ]);
    }

    private function findOrCreateUser($user)
    {
        $authUser = User::where('email', $user->getEmail())->first();

        if (@$authUser) {
            if ($authUser->zoho_client_id === null) {
                $authUser->zoho_client_id = @$user->user['id'];
            }
            $authUser->save();
            $data['success'] = 1;
            if (@$authUser) {
                $data['user'] = $authUser;
            }
            return $data;
        } else {
            $data['success'] = 0;
            return $data;
        }

    }

    public function zoho_contact(Request $request)
    {
        sleep(2);

        $zoho = new ZohoWebhook();
        $zoho->url = $_SERVER['REMOTE_ADDR'];
        $zoho->request = json_encode($request->all());
        $zoho->type = "contact_add_edit";
        $zoho->complete = 0;
        $zoho->ref_id = $request->contact_id;
        $zoho->save();
        if ($request->customer_id != null) {
            $customer = Customer::withDisputed()
                ->where('zoho_ref_type', 'customer')
                ->where('zoho_ref_id', $request->customer_id)
                ->first();
            if (!$customer) {
                $customer = new Customer();
                $customer->zoho_ref_type = 'customer';
                $customer->zoho_ref_id = $request->customer_id;
                $customer->save();

            }
            if ($customer) {
                $contact = Contact::where('zoho_id', $request->contact_id)->first();
                if (!$contact) {
                    $contact = Contact::where('customer_id', $customer->id)->where('email', $request->email)->first();
                    if (!$contact) {
                        $contact = new Contact();
                    }
                }
                $contact->f_name = $request->f_name ?? $contact->f_name;
                $contact->l_name = $request->l_name ?? $contact->l_name;
                $contact->phone = $request->phone ?? $contact->phone;
                $contact->email = $request->email ?? $contact->email;
                $contact->mobile = $request->mobile ?? $contact->mobile;

                $contact->zoho_id = @$request->contact_id;
                $contact->save();
                \Log::info($customer);
                $zoho->complete = 1;

                $customer->name = $contact->f_name . " " . $contact->l_name;
//            if ($customer->phone_no == null) {
//                $customer->phone_no = @$customer->contact_first->phone;
//            }
//            if (@$customer->contact_first->email != null) {
//                $customer->email = @$customer->contact_first->email;
//            }
//            if (@$customer->contact_first->mobile != null) {
//                $customer->mobile = @$customer->contact_first->mobile;
//            }
                $getToken = $this->zohoAuthService->getAccessToken();
                $headers = [
                    'Authorization' => 'Bearer ' . $getToken["token"],
                    'Content-Type' => 'application/json',
                ];
                $response = Http::withHeaders($headers)->get("https://www.zohoapis.com/crm/v6/Contacts/$request->contact_id");
                $data = $response->json()['data'] ?? [];
                $singlerecord = $data[0];

                $tags = $singlerecord['Tag'];
                $tagNames = [];
                foreach ($tags as $tag) {
                    $tagNames[] = $tag['name'];
                }
                $jsonTagNames = json_encode($tagNames);
                $customer->zoho_lead_source = $request->lead_source;
                $customer->zoho_tags = $jsonTagNames;

                $customer->save();
                $contact->customer_id = $customer->id;

                \Log::info($contact);
                $contact->save();
            }
        }
        $zoho->save();


    }

    public function zoho_customers(Request $request)
    {
        \Log::info("Zoho Customer Request", $request->all());
        $zoho = new ZohoWebhook();
        $zoho->url = $_SERVER['REMOTE_ADDR'];
        $zoho->request = json_encode($request->all());
        $zoho->type = "customer_add_edit";
        $zoho->complete = 0;
        $zoho->ref_id = $request->customer_id;
        $zoho->save();

        $customer = Customer::withDisputed()
            ->where('zoho_ref_type', 'customer')
            ->where('zoho_ref_id', $request->customer_id)
            ->first();
        if (!$customer) {
            if ($request->erp_ref_id != null) {
                $customer = Customer::withDisputed()->find($request->erp_ref_id);
                if (!$customer) {
                    $customer = new Customer();
                }
            } else {
                $customer = new Customer();
                $customer->odoo_company_name = $request->customer_name;
            }
            $customer->zoho_ref_id = $request->customer_id;
            $customer->zoho_ref_type = "customer";
        }
        if ($customer->name == null) {
            $customer->name = $request->customer_name;
        }
        if ($request->phone !== null) {
            $customer->phone_no = $request->phone;
        }
        if ($request->email !== null) {
            $customer->email = $request->email;
        }
        if ($request->customer_name !== null) {
            $customer->company_name = $request->customer_name;
        }
        if ($request->bill_city !== null) {
            $customer->city = $request->bill_city;
        }
        if ($request->bill_zipcode !== null) {
            $customer->zipcode = $request->bill_zipcode;
        }
        if ($request->bill_state !== null) {
            $customer->state = $request->bill_state;
        }
        if ($request->bill_street !== null) {
            $customer->street = $request->bill_street;
        }
        $oldCompany = $customer->company_id;
        $oldRepresentative = $customer->sale_representative;
        $newCompany = null;
        $newRepresentative = null;

        $user = User::where('zoho_client_id', $request->customer_owner_id)->first();
        if ($user) {
            $customer->sale_representative = $user->id;
            $customer->company_id = $user->company_id ?? 1;
            $newCompany = $user->company_id ?? 1;
            $newRepresentative = $user->id;
            // e-comm is set only on first sale_rep assign via Customer::saving hook
        }
        if (@$request->last_activity_time) {
            $formatted = DateTime::createFromFormat('m-d-Y H:i:s', $request->last_activity_time)->format('Y-m-d H:i:s');
            $customer->last_activity_time = $formatted;
        }

        // Create or update: if email/phone already exists on another customer → dispute
        $this->markNewZohoCustomerAsDisputeIfDuplicate($customer, $request->phone, $request->email);

        $customer->save();
        $zoho->complete = 1;
        $zoho->save();
        if ($request->erp_ref_id == null) {
            $this->zohoCustomerService->updateCustomerInZoho($customer->id);
        }
        if ($oldCompany && $newCompany && (int) $oldCompany !== (int) $newCompany) {
            $companyLabel = trim((string) ($customer->company_name ?: $customer->name ?: 'N/A'));
            $fromRepName = optional(User::withoutGlobalScope(\App\Models\ActiveScope::class)->find($oldRepresentative))->name ?: 'N/A';
            $toRepName = optional(User::withoutGlobalScope(\App\Models\ActiveScope::class)->find($newRepresentative))->name ?: 'N/A';
            $fromCompany = $this->companyRepresentativeLabel($oldCompany);
            $toCompany = $this->companyRepresentativeLabel($newCompany);

            $message = "Customer Owner Transfer Alert\n"
                . "*" . $companyLabel . "*\n"
                . "From:  " . $fromRepName . " (" . $fromCompany . " Representative)\n"
                . "To:  " . $toRepName . " (" . $toCompany . " Representative)";

            zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
        }
        return 1;
    }

    private function companyRepresentativeLabel($companyId): string
    {
        return match ((int) $companyId) {
            1 => 'Print247',
            2 => 'Colorwing',
            default => 'Company ' . (int) $companyId,
        };
    }

    /**
     * On Zoho customer create/update: if email or phone already exists on another
     * customer, mark this record as dispute. Phone is matched by digits only across
     * phone_no, whatsapp, and mobile. Current customer id is excluded from matches.
     *
     * @return array{is_dispute: bool, matched_ids: int[], reasons: string[]}
     */
    public function markNewZohoCustomerAsDisputeIfDuplicate(Customer $customer, $incomingPhone = null, $incomingEmail = null): array
    {
        $email = trim((string) (
            ($incomingEmail !== null && $incomingEmail !== '')
                ? $incomingEmail
                : ($customer->email ?? '')
        ));
        $phone = trim((string) (
            ($incomingPhone !== null && $incomingPhone !== '')
                ? $incomingPhone
                : ($customer->phone_no ?? '')
        ));

        $matches = $this->findCustomersWithDuplicateEmailOrPhone(
            $email !== '' ? $email : null,
            $phone !== '' ? $phone : null,
            $customer->id ? (int) $customer->id : null
        );

        if ($matches->isEmpty()) {
            return ['is_dispute' => false, 'matched_ids' => [], 'reasons' => []];
        }

        $reasons = [];
        $emailKey = $email !== '' ? strtolower($email) : '';
        $phoneKeys = phoneDigitMatchKeys($phone);

        foreach ($matches as $existing) {
            $existingEmail = strtolower(trim((string) ($existing->email ?? '')));
            if ($emailKey !== '' && $existingEmail !== '' && $emailKey === $existingEmail) {
                $reasons[] = 'email:' . $existing->id;
            }
            foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                $existingKeys = phoneDigitMatchKeys($existing->{$col} ?? '');
                if ($phoneKeys && $existingKeys && array_intersect($phoneKeys, $existingKeys)) {
                    $reasons[] = 'phone:' . $col . ':' . $existing->id;
                }
            }
        }

        $reasons = array_values(array_unique($reasons));
        $matchedIds = $matches->pluck('id')->map(function ($id) {
            return (int) $id;
        })->unique()->values()->all();

        \Log::warning('Zoho new customer dispute: email/phone already exists', [
            'new_email' => $email,
            'new_phone' => $phone,
            'new_phone_keys' => $phoneKeys,
            'matched_customer_ids' => $matchedIds,
            'reasons' => $reasons,
        ]);

        $customer->is_dispute = 1;
        $customer->dispute_resolve = 0;
        $customer->matched_ids = json_encode($matchedIds);
        $customer->matched_reasons = json_encode($reasons);
        
        return [
            'is_dispute' => true,
            'matched_ids' => $matchedIds,
            'reasons' => $reasons,
        ];
    }

    /**
     * Find other customers that share this email (case-insensitive) or phone
     * (digits only) on phone_no / whatsapp / mobile.
     */
    protected function findCustomersWithDuplicateEmailOrPhone(?string $email, ?string $phone, ?int $excludeCustomerId = null)
    {
        $email = trim((string) $email);
        $phoneKeys = phoneDigitMatchKeys($phone);

        if ($email === '' && empty($phoneKeys)) {
            return collect();
        }

        $query = Customer::query()
            ->where('status_active', 1)
            // ->withDisputed()
            ->select(['id', 'email', 'phone_no', 'whatsapp', 'mobile', 'company_name']);

        if ($excludeCustomerId) {
            $query->where('id', '!=', $excludeCustomerId);
            $pairIds = $this->cloneRelatedCustomerIds((int) $excludeCustomerId);
            if ($pairIds) {
                $query->whereNotIn('id', $pairIds);
            }
        }

        $query->where(function ($q) use ($email, $phoneKeys) {
            if ($email !== '') {
                $q->orWhereRaw('LOWER(TRIM(email)) = ?', [strtolower($email)]);
            }

            if (!empty($phoneKeys)) {
                $q->orWhere(function ($phoneQ) use ($phoneKeys) {
                    foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                        $digitsExpr = $this->sqlStripNonDigitsExpr($col);
                        foreach ($phoneKeys as $key) {
                            $phoneQ->orWhereRaw("{$digitsExpr} = ?", [$key])
                                ->orWhereRaw('RIGHT(' . $digitsExpr . ', ?) = ?', [strlen($key), $key]);
                        }
                    }
                });
            }
        });

        // Confirm in PHP so unusual separators still match by digits only.
        return $query->get()->filter(function ($existing) use ($email, $phoneKeys) {
            $emailMatch = $email !== ''
                && strtolower(trim((string) ($existing->email ?? ''))) === strtolower($email);

            $phoneMatch = false;
            if (!empty($phoneKeys)) {
                foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                    $existingKeys = phoneDigitMatchKeys($existing->{$col} ?? '');
                    if ($existingKeys && array_intersect($phoneKeys, $existingKeys)) {
                        $phoneMatch = true;
                        break;
                    }
                }
            }

            return $emailMatch || $phoneMatch;
        })->values();
    }

    /**
     * Colorwing ↔ Print247 clones share email/phone on purpose.
     * Keep that pair (and siblings from the same source) out of dispute matching.
     */
    protected function cloneRelatedCustomerIds(int $customerId): array
    {
        if ($customerId < 1 || !Schema::hasColumn('customers', 'cloned_from_customer_id')) {
            return [];
        }

        $row = DB::table('customers')->where('id', $customerId)->first(['id', 'cloned_from_customer_id']);
        if (!$row) {
            return [];
        }

        $ids = [];
        $sourceId = (int) ($row->cloned_from_customer_id ?? 0);
        if ($sourceId > 0) {
            $ids[] = $sourceId;
            $siblingIds = DB::table('customers')
                ->where('cloned_from_customer_id', $sourceId)
                ->where('id', '!=', $customerId)
                ->pluck('id');
            foreach ($siblingIds as $siblingId) {
                $ids[] = (int) $siblingId;
            }
        }

        $childIds = DB::table('customers')
            ->where('cloned_from_customer_id', $customerId)
            ->pluck('id');
        foreach ($childIds as $childId) {
            $ids[] = (int) $childId;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * SQL expression that strips common non-digit characters from a column.
     */
    protected function sqlStripNonDigitsExpr(string $column): string
    {
        $safe = preg_replace('/[^a-z0-9_]/i', '', $column) ?: 'phone_no';

        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE("
            . "COALESCE(`{$safe}`, ''), "
            . "'+', ''), '-', ''), ' ', ''), '(', ''), ')', ''), '.', ''), '/', ''), 'x', '')";
    }

    public function zoho_project_post(Request $request)
    {
        if($request->id){
        $zoho = new ZohoWebhook();
        $zoho->url = $_SERVER['REMOTE_ADDR'];
        $zoho->request = json_encode($request->all());
        $zoho->type = "zoho_project_add_edit";
        $zoho->complete = 0;
        $zoho->ref_id = $request->id;
        $zoho->save();

        $user = User::where("zoho_client_id", $request->ownerid)->first();

        $project = Project::where("zoho_ref_id", $request->id)->first();
        if (!$project) {
            $project = new Project();
            $project->serial = generateUniqueSerialForProject();
        }
        $project->project_name = $request->project_name;
        $project->pipeline = $request->pipeline;
        $project->stage = $request->stage;
        $project->description = $request->description;
        $project->projectdetail = $request->projectdetail;
        $project->zoho_ref_id = $request->id;
        $project->user_id = @$user->id;
        $project->type = $request->type;
        $project->amount = $request->amount;
        $project->date = $request->date;
        $project->customer_id = $request->customer_id;
        $project->po_no = $request->po_no;
        $project->project_no = $request->ptoject_no;
        $project->save();
        $zoho->complete = 1;
        $zoho->save();}
    }

    public function fetchZohoContacts1()
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $fieldsArr = [
                "Email",
                "Lead_Source"
            ];
            $fields = implode(",", $fieldsArr);
            $allRecords = [];
            $page = 1;
            $perPage = 200; // Maximum allowed per page

            do {
                $response = Http::withHeaders($headers)->get("https://www.zohoapis.com/crm/v6/Leads", [
                        'fields' => $fields,
                        'page' => $page,
                        'per_page' => $perPage
                    ]
                );
                $data = $response->json()['data'] ?? [];
                $allRecords = array_merge($allRecords, $data);
                $page++;
            } while (count($data) == $perPage);
            $arr = [];
            foreach ($allRecords as $singlerecord) {
                if ($singlerecord['Lead_Source'] == "Ecommerce") {
                    array_push($arr, $singlerecord['Email']);
                }
            }


            dd($allRecords, $arr);


        } else {
            return $getToken;
        }
    }

    public function fetchZohoContacts()
    {
        $getToken = $this->zohoAuthService->getAccessToken();
        if ($getToken["status"] == "success") {
            $headers = [
                'Authorization' => 'Bearer ' . $getToken["token"],
                'Content-Type' => 'application/json',
            ];
            $fieldsArr = [
                "Owner",
                "Email",
                "id",
                "First_Name",
                "Full_Name",
                "Phone",
                "Account_Name",
                "Mobile",
                "Last_Name",
                "Lead_Source",
                "Tag",
                "Lead_Number",
                "Account_Name"
            ];
            $fields = implode(",", $fieldsArr);
            $allRecords = [];
            $page = 1;
            $perPage = 200; // Maximum allowed per page

            do {
                $response = Http::withHeaders($headers)->get("https://www.zohoapis.com/crm/v6/Contacts", [
                        'fields' => $fields,
                        'page' => $page,
                        'per_page' => $perPage
                    ]
                );
                $data = $response->json()['data'] ?? [];
                $allRecords = array_merge($allRecords, $data);
                $page++;
            } while (count($data) == $perPage);


            foreach ($allRecords as $singlerecord) {
//                dd($singlerecord);
                $tags = $singlerecord['Tag'];
                $tagNames = [];
                foreach ($tags as $tag) {
                    $tagNames[] = $tag['name'];
                }
                $jsonTagNames = json_encode($tagNames);
                $contact = Contact::where('zoho_id', $singlerecord['id'])->first();
//                dd($singlerecord['Account_Name']);
                if (@$singlerecord['Account_Name'] != null) {
                    $customer = Customer::withDisputed()
                        ->where('zoho_ref_id', $singlerecord['Account_Name']['id'])
                        ->first();
                }
                if (!$contact) {
                    $contact = new Contact();
                    $contact->f_name = $singlerecord['First_Name'];
                    $contact->l_name = $singlerecord['Last_Name'];
                    $contact->phone = $singlerecord['Phone'];
                    $contact->email = $singlerecord['Email'];
                    $contact->mobile = $singlerecord['Mobile'];
                    $contact->zoho_id = @$singlerecord['id'];
                    $contact->customer_id = @$customer->id;
                    $contact->save();
                }
                if ($customer) {
//                    if($singlerecord['Account_Name']['id']=="6374650000005489097"){
//                        dd($singlerecord,$jsonTagNames,$customer);
//                    }

                    $customer->zoho_lead_source = $singlerecord['Lead_Source'];
                    $customer->zoho_tags = $jsonTagNames;
                    $customer->save();
                }


            }


        } else {
            return $getToken;
        }
    }

}
