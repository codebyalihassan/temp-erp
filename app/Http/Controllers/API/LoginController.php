<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Invoice;
use App\InvoicePaymentHead;
use App\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;

class LoginController extends Controller
{
    /**
     * Generate a secure signed token and save to database
     */
    private function generateToken($userId, $expiresAt, $staticRefreshToken)
    {
        // Create token payload
        $payload = [
            'expires_at' => $expiresAt->timestamp,
            'created_at' => now()->timestamp,
        ];
        
        // Encrypt the payload to create a signed token
        $token = Crypt::encrypt(json_encode($payload));
        
        // Save token to database (allow multiple tokens per user)
        $apiToken = ApiToken::create([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expiresAt,
        ]);
        
        return $token;
    }
    
    /**
     * Validate and decode token
     */
    private function validateToken($token)
    {
        try {
            $decrypted = Crypt::decrypt($token);
            $payload = json_decode($decrypted, true);
            
            // Check if token is expired
            if (isset($payload['expires_at']) && $payload['expires_at'] < now()->timestamp) {
                return null;
            }
            
            return $payload;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get static refresh token
     */
    private function getStaticRefreshToken()
    {
        // Static refresh token from config
        return config('api.static_refresh_token', env('STATIC_REFRESH_TOKEN', 'print247_static_refresh_token_2024_secure_key_64_characters_long_string_here'));
    }

    /**
     * Get access token using static refresh token
     */
    public function getAccessToken(Request $request)
    {
        try {
            $refreshToken = $request->input('refresh_token') ?? $request->header('X-Refresh-Token');
            
            if (!$refreshToken) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Refresh token not provided'
                ], 400);
            }

            // Check static refresh token
            $staticRefreshToken = $this->getStaticRefreshToken();
            
            if ($refreshToken !== $staticRefreshToken) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid refresh token'
                ], 401);
            }

            // Get API user ID
            $apiUserId = config('api.api_user_id', env('API_USER_ID', 1));
            
            // Clean up expired tokens before generating new one
            ApiToken::where('expires_at', '<', now())->delete();
            
            // Generate new access token and save to database (1 hour expiry)
            $newExpiresAt = now()->addHour();
            $newToken = $this->generateToken($apiUserId, $newExpiresAt, $staticRefreshToken);

            return response()->json([
                'status' => 'success',
                'token' => $newToken,
                'expires_at' => $newExpiresAt->toDateTimeString(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token refresh failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logout - Revoke token from database
     */
    public function logout(Request $request)
    {
        try {
            $token = $request->header('Authorization');
            if ($token) {
                // Remove 'Bearer ' prefix if present
                $token = str_replace('Bearer ', '', $token);
                
                // Delete token from database
                $apiToken = ApiToken::where('token', $token)->first();
                if ($apiToken) {
                    $apiToken->delete();
                    return response()->json([
                        'status' => 'Logout successful',
                        'message' => 'Token revoked successfully'
                    ]);
                }
            }
            
            return response()->json([
                'status' => 'error',
                'message' => 'Token not found'
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Logout failed'
            ], 500);
        }
    }



    public function login2(Request $request)
    {
        return "Please Login";
        //
    }
    public function change_uuid(Request $request){

        $user=User::find($request->user_id);
$user->uuid=$request->uuid;
$user->save();
return $user;
    }

    /**
     * Runtime Commission Report
     * Usage: Add ?comm=1&customer_id=2081&from_date=2024-01-01&to_date=2024-12-31 to the request
     */
    public function commissionReport(Request $request)
    {
        if (@$_REQUEST['comm'] == 1 || $request->has('comm')) {
            
            $customerId = $request->input('customer_id', '2081');
            $invoiceId = $request->input('invoice_id');
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            
            // Start from Payment Head instead of Invoice
            $paymentHeadQuery = InvoicePaymentHead::whereHas('paymentDetails', function ($q) {
                $q->whereNull('deleted_at')
                  ->whereHas('invoice', function($invoiceQ) {
                      $invoiceQ->where('status', 2);
                  });
            })
            ->with([
                'paymentDetails' => function($q) {
                    $q->whereNull('deleted_at')
                      ->whereHas('invoice', function($invoiceQ) {
                          $invoiceQ->where('status', 2);
                      });
                },
                'paymentDetails.invoice' => function($q) {
                    $q->where('status', 2);
                },
                'paymentDetails.invoice.estimate_detail',
                'paymentDetails.invoice.customer.referral_name'
            ]);
            
            // Filter by payment head date if provided
            if ($fromDate || $toDate) {
                if ($fromDate && $toDate) {
                    $paymentHeadQuery->whereBetween('date', [$fromDate, $toDate]);
                } elseif ($fromDate) {
                    $paymentHeadQuery->where('date', '>=', $fromDate);
                } elseif ($toDate) {
                    $paymentHeadQuery->where('date', '<=', $toDate);
                }
            }

            
            // Filter by customer
            if ($customerId && $customerId != 'all') {
                $paymentHeadQuery->where('customer_id', $customerId);
            }
            
            $paymentHeads = $paymentHeadQuery->get();
            // Group payments by invoice
            $invoicesMap = [];
            foreach ($paymentHeads as $paymentHead) {
                foreach ($paymentHead->paymentDetails as $paymentDetail) {
                    if (!$paymentDetail->invoice) {
                        continue;
                    }
                    
                    $invoiceIdKey = $paymentDetail->invoice_id;
                    
                    // Filter by specific invoice ID if provided
                    if ($invoiceId && $invoiceIdKey != $invoiceId) {
                        continue;
                    }
                    
                    if (!isset($invoicesMap[$invoiceIdKey])) {
                        // Reload invoice with all necessary relationships
                        $invoice = Invoice::with([
                            'estimate_detail',
                            'customer.referral_name',
                            'customer_payment_status_detail'
                        ])->find($invoiceIdKey);
                        
                        if (!$invoice) {
                            continue;
                        }
                        
                        $invoicesMap[$invoiceIdKey] = [
                            'invoice' => $invoice,
                            'payments' => []
                        ];
                    }
                    
                    $invoicesMap[$invoiceIdKey]['payments'][] = $paymentDetail;
                }
            }
            
            // Convert to array for processing
            $invoices = collect($invoicesMap)->map(function($item) {
                return $item['invoice'];
            });
            
            $reportData = [];
            $summary = [
                'total_invoices' => 0,
                'total_referral_amount' => 0,
                'total_commission_full' => 0,
                'total_commission_partial' => 0,
                'total_commission' => 0
            ];
            
            foreach ($invoices as $inv) {
                // Get payments from payment head (already filtered)
                $invoiceKey = $inv->id;
                if (!isset($invoicesMap[$invoiceKey])) {
                    continue;
                }
                
                $filteredPayments = collect($invoicesMap[$invoiceKey]['payments']);
                
                if ($filteredPayments->count() == 0) {
                    continue;
                }
                
                // Get all payment status for invoice for calculating total paid
                $payment_status = $inv->customer_payment_status_detail ?? collect();
                
                // Calculate total referral amount from all invoice details
                $totalReferralAmount = 0;
                $detailsData = [];
                
                foreach ($inv->estimate_detail as $dt) {
                    // Check if JSON has referral_totalprice
                    if (!empty($dt->json)) {
                        $jsonData = json_decode($dt->json, true);
                        if (is_array($jsonData) && isset($jsonData['referral_totalprice'])) {
                            $referralTotalPrice = floatval($jsonData['referral_totalprice']);
                            $totalReferralAmount += $referralTotalPrice;
                            
                            $detailsData[] = [
                                'detail_id' => $dt->id,
                                'referral_totalprice' => $referralTotalPrice
                            ];
                        }
                    }
                }
                
                // Skip if no referral_totalprice found
                if ($totalReferralAmount <= 0) {
                    continue;
                }
                
                $invoiceTotal = $inv->total ?? 0;
                
                // Calculate total paid from filtered payments for this invoice
                $totalPaid = $filteredPayments->sum('amount');
                
                if ($totalPaid <= 0) {
                    continue;
                }
                
                // Calculate commission by weight for invoice: (total_paid / invoice_total) * referral_totalprice
                $commissionAmount = 0;
                $paymentWeight = 0;
                if ($invoiceTotal > 0) {
                    $paymentWeight = $totalPaid / $invoiceTotal;
                    $commissionAmount = $totalReferralAmount * $paymentWeight;
                }
                
                // Determine payment status based on total paid
                $result = "partially";
                if ($invoiceTotal > 0 && $totalPaid >= $invoiceTotal) {
                    $result = "fully";
                }
                
                // Get payment head dates and payment dates
                $paymentHeadDates = $filteredPayments->map(function($payment) {
                    return $payment->paymentHead ? $payment->paymentHead->date : null;
                })->filter()->sort();
                
                $paymentDates = $filteredPayments->pluck('payment_date')->filter()->sort();
                
                // Get first and last payment head dates
                $firstPaymentHeadDate = $paymentHeadDates->first();
                $lastPaymentHeadDate = $paymentHeadDates->last();
                
                $firstPaymentDate = $filteredPayments->min('payment_date') ?? $filteredPayments->min('created_at') ?? null;
                $lastPaymentDate = $filteredPayments->max('payment_date') ?? $filteredPayments->max('created_at') ?? null;
                
                // Get payment IDs and payment head IDs for reference
                $paymentIds = $filteredPayments->pluck('id')->toArray();
                $paymentHeadIds = $filteredPayments->pluck('payment_head_id')->filter()->unique()->values()->toArray();
                
                $reportData[] = [
                    'invoice_id' => $inv->id,
                    'invoice_total' => round($invoiceTotal, 2),
                    'total_paid' => round($totalPaid, 2),
                    'remaining_balance' => round($invoiceTotal - $totalPaid, 2),
                    'payment_weight' => round($paymentWeight * 100, 2),
                    'payment_status' => $result,
                    'payments_count' => $filteredPayments->count(),
                    'total_payments_count' => $payment_status->count(),
                    'payment_ids' => $paymentIds,
                    'payment_head_ids' => $paymentHeadIds,
                    'first_payment_head_date' => $firstPaymentHeadDate,
                    'last_payment_head_date' => $lastPaymentHeadDate,
                    'first_payment_date' => $firstPaymentDate,
                    'last_payment_date' => $lastPaymentDate,
                    'referral_id' => $inv->customer->referral_id ?? null,
                    'referral_name' => $inv->customer->referral_name->name ?? 'N/A',
                    'customer_id' => $inv->customer_id,
                    'customer_name' => $inv->customer->name ?? 'N/A',
                    'total_referral_amount' => round($totalReferralAmount, 2),
                    'commission_amount' => round($commissionAmount, 2),
                    'details' => $detailsData,
                    'calculation' => [
                        'total_paid' => round($totalPaid, 2),
                        'invoice_total' => round($invoiceTotal, 2),
                        'referral_totalprice' => round($totalReferralAmount, 2),
                        'weight' => round($paymentWeight, 4),
                        'formula' => "({$totalPaid} / {$invoiceTotal}) × {$totalReferralAmount} = {$commissionAmount}"
                    ]
                ];
                
                // Update summary
                $summary['total_invoices']++;
                $summary['total_referral_amount'] += $totalReferralAmount;
                if ($result == "fully") {
                    $summary['total_commission_full'] += $commissionAmount;
                } else {
                    $summary['total_commission_partial'] += $commissionAmount;
                }
                $summary['total_commission'] += $commissionAmount;
            }
            
            // Round summary values
            $summary['total_referral_amount'] = round($summary['total_referral_amount'], 2);
            $summary['total_commission_full'] = round($summary['total_commission_full'], 2);
            $summary['total_commission_partial'] = round($summary['total_commission_partial'], 2);
            $summary['total_commission'] = round($summary['total_commission'], 2);
            
            return response()->json([
                'status' => 'success',
                'filters' => [
                    'customer_id' => $customerId,
                    'invoice_id' => $invoiceId ?? 'all',
                    'from_date' => $fromDate ?? 'all',
                    'to_date' => $toDate ?? 'all',
                    'date_type' => 'payment_head'
                ],
                'summary' => $summary,
                'data' => $reportData,
                'count' => count($reportData)
            ], 200, [], JSON_PRETTY_PRINT);
        }
        
            return response()->json([
                'status' => 'info',
                'message' => 'Add ?comm=1&customer_id=2081&from_date=2024-01-01&to_date=2024-12-31 to generate commission report',
                'usage' => [
                    '?comm=1' => 'Enable commission report',
                    '&customer_id=2081' => 'Filter by customer ID (optional)',
                    '&invoice_id=123' => 'Filter by invoice ID (optional)',
                    '&from_date=2024-01-01' => 'Filter from date - Payment Head date (YYYY-MM-DD) (optional)',
                    '&to_date=2024-12-31' => 'Filter to date - Payment Head date (YYYY-MM-DD) (optional)'
                ]
            ]);
    }
}
