<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\UsShipmentTracking;

class ODFLShipmentTracking
{

    function trackODFLShipment($proNumber)
    {
        // Automatically get valid token (refreshes if expired)
        $token = $this->getODFLToken();
        $url = 'https://api.odfl.com/tracking/v2.0/shipment.track';

        $payload = json_encode([
            'referenceType'   => 'PRO',
            'referenceNumber' => $proNumber
        ], JSON_UNESCAPED_SLASHES);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
            'Connection: keep-alive'
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,

            // ⚡ SPEED OPTIMIZATIONS
            CURLOPT_CONNECTTIMEOUT => 3,   // fast fail
            CURLOPT_TIMEOUT        => 5,   // total max time
            CURLOPT_TCP_FASTOPEN   => true,
            CURLOPT_FORBID_REUSE   => false,
            CURLOPT_FRESH_CONNECT  => false,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2TLS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \Exception('ODFL cURL Error: ' . $error);
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            // Update status to error if tracking exists in DB
            $shipment = UsShipmentTracking::where('tracking_number', $proNumber)->first();
            if ($shipment) {
                $shipment->status = -1;
                $shipment->save();
            }
            throw new \Exception('ODFL Tracking failed with HTTP status: ' . $httpCode);
        }

        $jsonData = json_decode($response, true);

        if (!$jsonData || !isset($jsonData['ok']) || !$jsonData['ok']) {
            throw new \Exception('Invalid ODFL tracking response');
        }

        // Parse and structure the response
        return $this->parseTrackingResponse($jsonData, $proNumber);
    }



    /**
     * Get a valid ODFL token, automatically refreshing if expired or about to expire
     * 
     * @param bool $forceRefresh Force refresh even if token is still valid
     * @return string The valid session token
     * @throws \Exception
     */
    function getODFLToken($forceRefresh = false)
    {
        $odfl_token = DB::table("odfl_tokens")->first();
        
        // If no token exists, get a new one
        if (!$odfl_token) {
            return $this->refreshSessionToken();
        }
        
        // Check if token is expired or about to expire (refresh 5 minutes before expiration)
        $currentTime = time();
        $expiration = is_numeric($odfl_token->expiration) 
            ? (int)$odfl_token->expiration 
            : strtotime($odfl_token->expiration);
        
        // Add 5 minute buffer to refresh before actual expiration
        $refreshTime = $expiration - 300; // 5 minutes = 300 seconds
        
        if ($forceRefresh || $currentTime >= $refreshTime) {
            return $this->refreshSessionToken();
        }
        
        // Token is still valid
        return $odfl_token->token;
    }

    /**
     * Refresh the ODFL session token and save it to the database
     * 
     * @return string The new session token
     * @throws \Exception
     */
    function refreshSessionToken()
    {
        try {
            $username = config('sensitive.odfl.username');
            $password = config('sensitive.odfl.password');
            
            $response = $this->getODFLAuthToken($username, $password);
            
            // Check if request was successful
            if ($response['status'] !== 200) {
                throw new \Exception('ODFL Auth failed with HTTP status: ' . $response['status']);
            }
            
            $responseData = $response['response_json'];
            
            // Validate response structure
            if (!isset($responseData['sessionToken']) || !isset($responseData['expiration'])) {
                if (function_exists('logger')) {
                    logger()->error('ODFL Auth: Invalid response structure', [
                        'response' => $responseData,
                        'raw_response' => $response['response_raw']
                    ]);
                }
                throw new \Exception('ODFL Auth: Invalid response structure. Missing sessionToken or expiration.');
            }
            
            $sessionToken = $responseData['sessionToken'];
            $expiration = $responseData['expiration'];
            
            // Convert expiration to timestamp if it's a date string
            $expirationTimestamp = is_numeric($expiration) 
                ? (int)$expiration 
                : strtotime($expiration);
            
            if ($expirationTimestamp === false) {
                throw new \Exception('ODFL Auth: Invalid expiration format: ' . $expiration);
            }
            
            // Update or insert token in database
            $existingToken = DB::table("odfl_tokens")->first();
            
            if ($existingToken) {
                // Update existing token
                DB::table("odfl_tokens")
                    ->where('id', $existingToken->id)
                    ->update([
                        'token' => $sessionToken,
                        'expiration' => $expirationTimestamp,
                        'updated_at' => now(),
                    ]);
            } else {
                // Insert new token
                DB::table("odfl_tokens")->insert([
                    'token' => $sessionToken,
                    'expiration' => $expirationTimestamp,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            if (function_exists('logger')) {
                logger()->info('ODFL Token refreshed successfully', [
                    'expiration' => date('Y-m-d H:i:s', $expirationTimestamp),
                    'expires_in' => $expirationTimestamp - time() . ' seconds'
                ]);
            }
            
            return $sessionToken;
            
        } catch (\Exception $e) {
            if (function_exists('logger')) {
                logger()->error('ODFL Token refresh failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
            throw $e;
        }
    }




    function getODFLAuthToken($username, $password)
    {
        $url = 'https://api.odfl.com/auth/v1.0/token';

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($username . ':' . $password),
            'Connection: keep-alive'
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,

            // Timeout settings - increased for better reliability
            CURLOPT_CONNECTTIMEOUT => 10,   // Connection timeout: 10 seconds
            CURLOPT_TIMEOUT        => 30,   // Total timeout: 30 seconds
            CURLOPT_TIMEOUT_MS     => 30000, // Alternative timeout in milliseconds
            
            // Connection optimizations
            CURLOPT_TCP_FASTOPEN   => true,
            CURLOPT_FORBID_REUSE   => false,
            CURLOPT_FRESH_CONNECT  => false,
            
            // HTTP version - try HTTP/2 first, fallback to HTTP/1.1 if needed
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_0,
            
            // DNS and connection settings
            CURLOPT_DNS_CACHE_TIMEOUT => 300, // Cache DNS for 5 minutes
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_WHATEVER, // Allow IPv4 or IPv6
            
            // SECURITY
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2, // Use TLS 1.2 or higher
            
            // Additional options for better error handling
            CURLOPT_FAILONERROR => false, // Don't fail on HTTP error codes
            CURLOPT_VERBOSE => false, // Set to true for debugging
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $connectTime = curl_getinfo($ch, CURLINFO_CONNECT_TIME);
        $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        
        curl_close($ch);

        if ($response === false || $curlError) {
            $errorDetails = [
                'error' => $curlError,
                'errno' => $curlErrno,
                'url' => $url,
                'connect_time' => $connectTime,
                'total_time' => $totalTime,
            ];
            
            // Log detailed error information
            if (function_exists('logger')) {
                logger()->error('ODFL Auth cURL Error', $errorDetails);
            }
            
            throw new \Exception('ODFL Auth cURL Error: ' . $curlError . ' (Errno: ' . $curlErrno . ', Connect Time: ' . $connectTime . 's, Total Time: ' . $totalTime . 's)');
        }

        return [
            'status' => $httpCode,
            'response_raw' => $response,
            'response_json' => json_decode($response, true),
            'connect_time' => $connectTime,
            'total_time' => $totalTime,
        ];
    }

    /**
     * Parse ODFL tracking response
     */
    private function parseTrackingResponse($data, $trackingNumber)
    {
        if (!isset($data['traceInfo']) || empty($data['traceInfo'])) {
            throw new \Exception('No tracking information found in ODFL response');
        }

        $traceInfo = $data['traceInfo'][0];
        $trackDetails = $traceInfo['trackTraceDetail'] ?? [];

        // Get latest status (first item in trackTraceDetail is usually the latest)
        $latestStatus = !empty($trackDetails) ? $trackDetails[0] : null;
        $statusDescription = $latestStatus['status'] ?? 'Unknown';
        $statusCode = $this->getStatusCode($statusDescription);

        // Parse events
        $events = [];
        foreach ($trackDetails as $detail) {
            $events[] = [
                'date' => $detail['dateTime'] ?? null,
                'status' => $detail['status'] ?? null,
                'description' => $detail['desc'] ?? $detail['status'] ?? null,
                'location' => [
                    'city' => $detail['city'] ?? null,
                    'state' => $detail['state'] ?? null,
                    'zipCode' => $detail['zipCode'] ?? null,
                ]
            ];
        }

        // Get delivery date if delivered
        $deliveryDate = null;
        foreach ($trackDetails as $detail) {
            if (stripos($detail['status'] ?? '', 'delivered') !== false || stripos($detail['status'] ?? '', 'Delivered') !== false
               || stripos($detail['status'] ?? '', 'delivery') !== false) {
                $deliveryDate = $detail['dateTime'] ?? null;
                break;
            }
        }

        // Get pickup date (first event or pickup completed)
        $pickupDate = null;
        foreach ($trackDetails as $detail) {
            if (stripos($detail['status'] ?? '', 'pickup') !== false) {
                $pickupDate = $detail['dateTime'] ?? null;
                break;
            }
        }
        if (!$pickupDate && !empty($trackDetails)) {
            $pickupDate = end($trackDetails)['dateTime'] ?? null;
        }

        $result = [
            'tracking_number' => $trackingNumber,
            'status' => $statusCode,
            'status_description' => $statusDescription,
            'delivery_date' => $deliveryDate,
            'estimated_delivery' => $traceInfo['updatedEta'] ?? $traceInfo['standardEta'] ?? null,
            'service_type' => 'ODFL LTL',
            'package_count' => $traceInfo['pieces'] ?? 1,
            'weight' => [
                'value' => $traceInfo['weight'] ?? null,
                'unit' => 'LBS'
            ],
            'origin' => [
                'city' => $traceInfo['originSvcCity'] ?? null,
                'state' => $traceInfo['originSvcState'] ?? null,
                'zipCode' => $traceInfo['originSvcZip'] ?? null,
            ],
            'destination' => [
                'city' => $traceInfo['destSvcCity'] ?? null,
                'state' => $traceInfo['destSvcState'] ?? null,
                'zipCode' => $traceInfo['destSvcZip'] ?? null,
            ],
            'shipper' => [
                'city' => $traceInfo['shipperCity'] ?? null,
                'state' => $traceInfo['shipperState'] ?? null,
                'zipCode' => $traceInfo['shipperZip'] ?? null,
            ],
            'consignee' => [
                'city' => $traceInfo['consigneeCity'] ?? null,
                'state' => $traceInfo['consigneeState'] ?? null,
                'zipCode' => $traceInfo['consigneeZip'] ?? null,
            ],
            'appointment' => [
                'date' => $traceInfo['appointmentDate'] ?? null,
                'status' => $traceInfo['appointmentStatus'] ?? null,
                'begin_time' => $traceInfo['apptBeginDateTime'] ?? null,
                'end_time' => $traceInfo['apptEndDateTime'] ?? null,
            ],
            'shipment_events' => $events,
            'raw_data' => $traceInfo
        ];

        // Update database if record exists
        $this->updateShipmentInDB($trackingNumber, $result);

        return $result;
    }

    /**
     * Get status code for database
     * -1: Error/Invalid, 0: In Transit, 1: Partial Delivered, 2: Dispute, 3: Delivered
     */
    private function getStatusCode($statusDescription)
    {
        $status = strtolower($statusDescription ?? '');

        if (stripos($status, 'Delivery Confirmed') !== false || stripos($status, 'Delivered') !== false) {
            return 3; // Delivered
        } elseif (stripos($status, 'exception') !== false || stripos($status, 'error') !== false) {
            return -1; // Error/Exception
        } elseif (stripos($status, 'transit') !== false || 
                  stripos($status, 'picked') !== false || 
                  stripos($status, 'arrived') !== false ||
                  stripos($status, 'departed') !== false ||
                  stripos($status, 'appointment') !== false) {
            return 0; // In Transit
        }

        return 0; // Default: In Transit
    }

    /**
     * Update shipment tracking in database
     */
    private function updateShipmentInDB($trackingNumber, $result)
    {
        try {
            $shipment = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();

            if ($shipment) {
                $shipment->status = $result['status'];
                $shipment->delivery_date = $result['delivery_date'] ? date('Y-m-d H:i:s', strtotime($result['delivery_date'])) : null;
                $shipment->json = json_encode($result);
                $shipment->no_of_packages = $result['package_count'];
                $shipment->ship_via = "ODFL";

                // Set ship date from first event if not already set
                if (!$shipment->ship_date && isset($result['shipment_events']) && count($result['shipment_events']) > 0) {
                    $lastEvent = end($result['shipment_events']);
                    if (isset($lastEvent['date'])) {
                        $shipment->ship_date = date('Y-m-d', strtotime($lastEvent['date']));
                    }
                }

                // Calculate pending pieces
                if ($result['status'] == 3) {
                    $shipment->pending_pieces = 0;
                } else {
                    $shipment->pending_pieces = $result['package_count'];
                }

                $shipment->save();
            }
        } catch (\Exception $e) {
            // Log error but don't throw
            if (function_exists('logger')) {
                logger()->error('ODFL DB Update Error', [
                    'tracking_number' => $trackingNumber,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}
