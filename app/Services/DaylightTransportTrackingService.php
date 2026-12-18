<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\UsShipmentTracking;

class DaylightTransportTrackingService
{
    protected $baseUrl;
    protected $apiKey;
    protected $apiSecret;
    protected $accessToken;

    public function __construct()
    {
        $this->baseUrl = "https://api.dylt.com";
        $this->apiKey = config('sensitive.daylight.api_key');
        $this->apiSecret = config('sensitive.daylight.api_secret');
    }

    /**
     * Get OAuth access token from Daylight Transport API
     * Uses client_credentials flow with read:ship scope
     */
    private function getAccessToken()
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            if (empty($this->apiKey) || empty($this->apiSecret)) {
                Log::warning('Daylight Transport API credentials missing');
                return null;
            }

            // OAuth2 client credentials flow - try POST method first (standard OAuth2)
            $tokenUrl = "{$this->baseUrl}/oauth/client_credential/accesstoken?grant_type=client_credentials";

            $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
                ->acceptJson()
                ->post($tokenUrl);
            $statusCode = $response->status();
            $responseBody = $response->body();


            if ($response->failed()) {
                Log::error('Daylight Transport OAuth Token Error', [
                    'status' => $statusCode,
                    'response' => $responseBody
                ]);
                throw new \Exception('Failed to get Daylight Transport access token (Status: ' . $statusCode . '): ' . $responseBody);
            }

            // Try to decode JSON
            $data = $response->json();
            
            // If json() returns null, log the raw response
            if ($data === null) {
                Log::error('Daylight Transport OAuth Response Not JSON', [
                    'status' => $statusCode,
                    'raw_response' => $responseBody,
                    'response_type' => gettype($responseBody)
                ]);
                
                // Try to parse as JSON manually
                $decoded = json_decode($responseBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                } else {
                    throw new \Exception('Invalid JSON response from OAuth endpoint. Raw response: ' . substr($responseBody, 0, 500));
                }
            }
            
            // Check for access_token in various possible formats
            $accessToken = $data['access_token'] ?? $data['accessToken'] ?? $data['token'] ?? null;
            
            if (!$accessToken) {
                Log::error('Daylight Transport OAuth Response Missing Token', [
                    'response' => $data,
                    'response_keys' => is_array($data) ? array_keys($data) : 'not_array'
                ]);
                throw new \Exception('Access token not found in OAuth response. Response: ' . json_encode($data));
            }

            $this->accessToken = $accessToken;
            
            Log::info('Daylight Transport OAuth Token Retrieved Successfully', [
                'token_length' => strlen($accessToken)
            ]);
            
            return $this->accessToken;
            
        } catch (\Exception $e) {
            Log::error('Daylight Transport token retrieval failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Track shipment by tracking number (probill)
     */
    public function track(string $trackingNumber)
    {
        try {
            // Get OAuth access token first
            $token = $this->getAccessToken();

            if (!$token) {
                throw new \Exception('Failed to obtain OAuth access token from Daylight Transport API');
            }

            // Use standard API endpoint: GET /externalTrace/{probill}
            // Use Bearer token from OAuth
            $headers = [
                'Accept' => 'application/json',
                'Authorization' => "Bearer {$token}"
            ];

            $url = "{$this->baseUrl}/externalTrace/{$trackingNumber}";
            
            // Log request for debugging
            Log::info('Daylight Transport API Request', [
                'url' => $url,
                'tracking_number' => $trackingNumber
            ]);

            // Use the externalTrace endpoint with probill (tracking number) in the URL path
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->get($url);

            $statusCode = $response->status();
            $responseBody = $response->body();

            // Log response for debugging
            Log::info('Daylight Transport API Response', [
                'tracking_number' => $trackingNumber,
                'status' => $statusCode,
                'response' => $responseBody
            ]);

            // Check if response failed
            if ($response->failed()) {
                // Update status to error if tracking exists in DB
                $shipment = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();
                if ($shipment) {
                    $shipment->status = -1;
                    $shipment->save();
                }

                throw new \Exception('Daylight Transport Tracking failed (Status: ' . $statusCode . '): ' . $responseBody);
            }

            // Try to decode JSON
            $jsonData = $response->json();

            // If json() returns null, the response might not be valid JSON
            if ($jsonData === null && !empty($responseBody)) {
                Log::warning('Daylight Transport API returned non-JSON response', [
                    'tracking_number' => $trackingNumber,
                    'response' => $responseBody
                ]);
                throw new \Exception('Invalid JSON response from Daylight Transport API: ' . substr($responseBody, 0, 200));
            }

            // Check if response is empty or has error
            if (empty($jsonData)) {
                throw new \Exception('Empty response from Daylight Transport API');
            }

            // Check for error in response
            if (isset($jsonData['error']) || isset($jsonData['Error']) || isset($jsonData['message'])) {
                $errorMsg = $jsonData['error'] ?? $jsonData['Error'] ?? $jsonData['message'] ?? 'Unknown error';
                throw new \Exception('Daylight Transport API error: ' . $errorMsg);
            }

            // Parse and structure the response
            return $this->parseTrackingResponse($jsonData, $trackingNumber);

        } catch (\Exception $e) {
            Log::error('Daylight Transport Tracking Exception', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Parse custom tracking response (from custom endpoint)
     */
    private function parseCustomTrackingResponse($jsonData, $trackingNumber)
    {
        // Handle custom endpoint response format
        // This will need to be adjusted based on actual response structure
        
        if (isset($jsonData['error']) || isset($jsonData['Error'])) {
            throw new \Exception('Daylight Transport tracking error: ' . ($jsonData['error'] ?? $jsonData['Error'] ?? 'Unknown error'));
        }

        // Convert to standard format
        $result = [
            'tracking_number' => $trackingNumber,
            'status' => $this->getStatusCodeFromCustom($jsonData),
            'status_description' => $jsonData['status_description'] ?? $jsonData['StatusDescription'] ?? $jsonData['current_status'] ?? 'Unknown',
            'delivery_date' => $jsonData['delivery_date'] ?? $jsonData['DeliveryDate'] ?? null,
            'estimated_delivery' => $jsonData['estimated_delivery'] ?? $jsonData['EstimatedDelivery'] ?? null,
            'service_type' => $jsonData['service_type'] ?? $jsonData['ServiceType'] ?? 'Daylight Transport',
            'package_count' => $jsonData['package_count'] ?? $jsonData['PackageCount'] ?? 1,
            'weight' => [
                'value' => $jsonData['weight']['value'] ?? $jsonData['Weight']['Value'] ?? null,
                'unit' => $jsonData['weight']['unit'] ?? $jsonData['Weight']['Unit'] ?? 'LBS'
            ],
            'origin' => [
                'city' => $jsonData['origin']['city'] ?? $jsonData['Origin']['City'] ?? null,
                'state' => $jsonData['origin']['state'] ?? $jsonData['Origin']['State'] ?? null,
                'country' => $jsonData['origin']['country'] ?? $jsonData['Origin']['Country'] ?? null,
                'postal_code' => $jsonData['origin']['postal_code'] ?? $jsonData['Origin']['PostalCode'] ?? null,
            ],
            'destination' => [
                'city' => $jsonData['destination']['city'] ?? $jsonData['Destination']['City'] ?? null,
                'state' => $jsonData['destination']['state'] ?? $jsonData['Destination']['State'] ?? null,
                'country' => $jsonData['destination']['country'] ?? $jsonData['Destination']['Country'] ?? null,
                'postal_code' => $jsonData['destination']['postal_code'] ?? $jsonData['Destination']['PostalCode'] ?? null,
            ],
            'shipment_events' => $this->parseCustomEvents($jsonData['events'] ?? $jsonData['Events'] ?? $jsonData['tracking_events'] ?? []),
            'raw_data' => $jsonData
        ];

        // Update database if record exists
        $this->updateShipmentInDB($trackingNumber, $result);

        return $result;
    }

    /**
     * Parse standard API tracking response from /externalTrace/{probill}
     */
    private function parseTrackingResponse($data, $trackingNumber)
    {
        // Log raw response for debugging
        Log::info('Daylight Transport Parsing Response', [
            'tracking_number' => $trackingNumber,
            'data_keys' => is_array($data) ? array_keys($data) : 'not_array'
        ]);

        // Map the Daylight externalTrace response shape (e.g. billNumber/currentStatus/statHistArr)
        $result = $this->mapDaylightTracking($data, $trackingNumber);

        // Update database if record exists
        $this->updateShipmentInDB($trackingNumber, $result);

        return $result;
    }

    /**
     * Normalize Daylight tracking payload (externalTrace)
     */
    private function mapDaylightTracking(array $data, string $trackingNumber): array
    {
        // Unwrap common envelope keys first
        $trackInfo = $data['externalTraceResp'] ?? $data['tracking'] ?? $data['shipment'] ?? $data['data'] ?? $data['result'] ?? $data;
        if (is_array($trackInfo) && isset($trackInfo[0]) && is_array($trackInfo[0])) {
            $trackInfo = $trackInfo[0];
        }
        if (!is_array($trackInfo)) {
            $trackInfo = $data;
        }

        // Special handling for Daylight externalTrace fields
        $origin = [
            'city' => $trackInfo['shipperCity'] ?? ($trackInfo['origin']['city'] ?? null),
            'state' => $trackInfo['shipperState'] ?? ($trackInfo['origin']['state'] ?? null),
            'country' => $trackInfo['origin']['country'] ?? null,
            'postal_code' => $trackInfo['shipperZip'] ?? ($trackInfo['origin']['postal_code'] ?? null),
        ];
        $destination = [
            'city' => $trackInfo['consigneeCity'] ?? ($trackInfo['destination']['city'] ?? null),
            'state' => $trackInfo['consigneeState'] ?? ($trackInfo['destination']['state'] ?? null),
            'country' => $trackInfo['destination']['country'] ?? null,
            'postal_code' => $trackInfo['consigneeZip'] ?? ($trackInfo['destination']['postal_code'] ?? null),
        ];

        $events = $this->parseDaylightEvents($trackInfo['statHistArr'] ?? $trackInfo['events'] ?? []);

        return [
            'tracking_number' => $trackingNumber,
            'status' => $this->getStatusCode($trackInfo),
            'status_description' => $trackInfo['currentStatus'] ?? $trackInfo['current_status'] ?? $trackInfo['status_description'] ?? 'Unknown',
            'delivery_date' => $trackInfo['actualDeliveryDate'] ?? $trackInfo['delivery_date'] ?? null,
            'estimated_delivery' => $trackInfo['expectedDeliveryDate'] ?? $trackInfo['estimated_delivery'] ?? null,
            'service_type' => $trackInfo['serviceLevel'] ?? $trackInfo['service_type'] ?? $trackInfo['service'] ?? 'Daylight Transport',
            'package_count' => $trackInfo['package_count'] ?? $trackInfo['total_packages'] ?? 1,
            'weight' => [
                'value' => $trackInfo['weight']['value'] ?? $trackInfo['weight'] ?? null,
                'unit' => $trackInfo['weight']['unit'] ?? 'LBS'
            ],
            'origin' => $origin,
            'destination' => $destination,
            'shipment_events' => $events,
            'raw_data' => $trackInfo
        ];
    }

    /**
     * Map Daylight statHistArr to generic shipment events
     */
    private function parseDaylightEvents($events): array
    {
        if (empty($events) || !is_array($events)) {
            return [];
        }

        $parsed = [];
        foreach ($events as $event) {
            $location = [
                'state' => $event['termId'] ?? null,
            ];
            $parsed[] = [
                'date' => $event['date'] ?? null,
                'event_type' => $event['status'] ?? null,
                'event_description' => $event['status'] ?? null,
                'location' => $location,
                'full_address' => $location['state'] ?? null,
                'derived_status' => $event['status'] ?? null
            ];
        }

        // Newest first (so DELIVERED / latest scan shows on top)
        usort($parsed, function($a, $b) {
            $dateA = $a['date'] ? strtotime($a['date']) : 0;
            $dateB = $b['date'] ? strtotime($b['date']) : 0;
            return $dateB - $dateA;
        });

        return $parsed;
    }

    /**
     * Parse tracking events/scans from custom endpoint
     */
    private function parseCustomEvents($events)
    {
        $parsedEvents = [];

        if (empty($events) || !is_array($events)) {
            return $parsedEvents;
        }

        foreach ($events as $event) {
            $parsedEvents[] = [
                'date' => $event['date'] ?? $event['Date'] ?? $event['timestamp'] ?? null,
                'event_type' => $event['event_type'] ?? $event['EventType'] ?? $event['type'] ?? null,
                'event_description' => $event['event_description'] ?? $event['EventDescription'] ?? $event['description'] ?? null,
                'location' => [
                    'city' => $event['location']['city'] ?? $event['Location']['City'] ?? null,
                    'state' => $event['location']['state'] ?? $event['Location']['State'] ?? null,
                    'country' => $event['location']['country'] ?? $event['Location']['Country'] ?? null,
                ],
                'derived_status' => $event['derived_status'] ?? $event['DerivedStatus'] ?? $event['status'] ?? null
            ];
        }

        return $parsedEvents;
    }

    /**
     * Parse tracking events/scans
     */
    private function parseEvents($events)
    {
        $parsedEvents = [];

        if (empty($events) || !is_array($events)) {
            return $parsedEvents;
        }

        foreach ($events as $event) {
            // Extract location information from various possible formats
            $location = [];
            if (isset($event['location']) && is_array($event['location'])) {
                $location = [
                    'city' => $event['location']['city'] ?? $event['location']['City'] ?? null,
                    'state' => $event['location']['state'] ?? $event['location']['State'] ?? $event['location']['stateOrProvinceCode'] ?? null,
                    'country' => $event['location']['country'] ?? $event['location']['Country'] ?? $event['location']['countryCode'] ?? null,
                    'postal_code' => $event['location']['postal_code'] ?? $event['location']['PostalCode'] ?? $event['location']['postalCode'] ?? null,
                ];
            } elseif (isset($event['scanLocation']) && is_array($event['scanLocation'])) {
                // Alternative location format
                $location = [
                    'city' => $event['scanLocation']['city'] ?? null,
                    'state' => $event['scanLocation']['stateOrProvinceCode'] ?? null,
                    'country' => $event['scanLocation']['countryCode'] ?? null,
                    'postal_code' => $event['scanLocation']['postalCode'] ?? null,
                ];
            }
            
            // Build full address string
            $fullAddress = trim(
                ($location['city'] ?? '') . 
                (isset($location['city']) && isset($location['state']) ? ', ' : '') . 
                ($location['state'] ?? '') . 
                (isset($location['state']) && isset($location['postal_code']) ? ' ' : '') . 
                ($location['postal_code'] ?? '') .
                (isset($location['postal_code']) && isset($location['country']) ? ', ' : '') . 
                ($location['country'] ?? '')
            );
            
            $parsedEvents[] = [
                'date' => $event['date'] ?? $event['timestamp'] ?? $event['Date'] ?? $event['Timestamp'] ?? null,
                'event_type' => $event['event_type'] ?? $event['type'] ?? $event['EventType'] ?? $event['Type'] ?? null,
                'event_description' => $event['event_description'] ?? $event['description'] ?? $event['EventDescription'] ?? $event['Description'] ?? null,
                'location' => $location,
                'full_address' => $fullAddress ?: null,
                'derived_status' => $event['derived_status'] ?? $event['status'] ?? $event['DerivedStatus'] ?? $event['Status'] ?? null
            ];
        }
        
        // Sort events by date (oldest first) so first event is pickup/shipment accepted
        usort($parsedEvents, function($a, $b) {
            $dateA = $a['date'] ? strtotime($a['date']) : 0;
            $dateB = $b['date'] ? strtotime($b['date']) : 0;
            return $dateA - $dateB;
        });

        return $parsedEvents;
    }

    /**
     * Get status code from custom response
     */
    private function getStatusCodeFromCustom($jsonData)
    {
        $status = strtolower($jsonData['status'] ?? $jsonData['Status'] ?? $jsonData['current_status'] ?? '');
        $description = strtolower($jsonData['status_description'] ?? $jsonData['StatusDescription'] ?? '');

        if (strpos($status, 'delivered') !== false || strpos($description, 'delivered') !== false) {
            return 3; // Delivered
        } elseif (strpos($status, 'exception') !== false || strpos($status, 'error') !== false) {
            return -1; // Error/Exception
        } elseif (strpos($status, 'transit') !== false || strpos($status, 'picked') !== false || strpos($status, 'in progress') !== false) {
            return 0; // In Transit
        }

        return 0; // Default: In Transit
    }

    /**
     * Get status code for database
     * -1: Error/Invalid, 0: In Transit, 1: Partial Delivered, 2: Dispute, 3: Delivered
     */
    private function getStatusCode($trackInfo)
    {
        $status = strtolower($trackInfo['status'] ?? $trackInfo['current_status'] ?? $trackInfo['currentStatus'] ?? '');
        $description = strtolower($trackInfo['status_description'] ?? $trackInfo['description'] ?? $trackInfo['currentStatus'] ?? '');

        if (strpos($status, 'delivered') !== false || strpos($description, 'delivered') !== false) {
            return 3; // Delivered
        } elseif (strpos($status, 'exception') !== false || strpos($status, 'error') !== false) {
            return -1; // Error/Exception
        } elseif (strpos($status, 'transit') !== false || strpos($status, 'picked') !== false || strpos($status, 'in progress') !== false) {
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
                // Update status
                $shipment->status = $result['status'];
                $shipment->ship_via ="DayLight";

                // Update delivery date - format properly if available
                if (!empty($result['delivery_date'])) {
                    // Try to parse and format the delivery date
                    $deliveryDate = $result['delivery_date'];
                    if (is_string($deliveryDate)) {
                        $parsedDate = strtotime($deliveryDate);
                        if ($parsedDate !== false) {
                            $shipment->delivery_date = date('Y-m-d H:i:s', $parsedDate);
                        } else {
                            $shipment->delivery_date = $deliveryDate;
                        }
                    } else {
                        $shipment->delivery_date = $deliveryDate;
                    }
                } else {
                    $shipment->delivery_date = null;
                }
                
                // Update package count
                $shipment->no_of_packages = $result['package_count'] ?? 1;
                
                // Set ship date from OLDEST event (order-independent) if not already set
                if (!$shipment->ship_date && isset($result['shipment_events']) && count($result['shipment_events']) > 0) {
                    $oldestTs = null;
                    foreach ($result['shipment_events'] as $ev) {
                        if (!isset($ev['date']) || !$ev['date']) {
                            continue;
                        }
                        $ts = strtotime($ev['date']);
                        if ($ts === false) {
                            continue;
                        }
                        if ($oldestTs === null || $ts < $oldestTs) {
                            $oldestTs = $ts;
                        }
                    }
                    if ($oldestTs !== null) {
                        $shipment->ship_date = date('Y-m-d', $oldestTs);
                    }
                }
                
                // Get current location from LATEST/most recent event (order-independent)
                $currentLocation = null;
                if (isset($result['shipment_events']) && count($result['shipment_events']) > 0) {
                    $latestEvent = null;
                    $latestTs = null;
                    foreach ($result['shipment_events'] as $ev) {
                        $ts = (isset($ev['date']) && $ev['date']) ? strtotime($ev['date']) : false;
                        if ($ts === false) {
                            continue;
                        }
                        if ($latestTs === null || $ts > $latestTs) {
                            $latestTs = $ts;
                            $latestEvent = $ev;
                        }
                    }
                    if ($latestEvent === null) {
                        $latestEvent = $result['shipment_events'][0];
                    }
                    if (isset($latestEvent['location']) && !empty($latestEvent['location'])) {
                        $loc = $latestEvent['location'];
                        $currentLocation = [
                            'city' => $loc['city'] ?? null,
                            'state' => $loc['state'] ?? null,
                            'country' => $loc['country'] ?? null,
                            'full_address' => trim(
                                ($loc['city'] ?? '') . 
                                (isset($loc['city']) && isset($loc['state']) ? ', ' : '') . 
                                ($loc['state'] ?? '') . 
                                (isset($loc['state']) && isset($loc['country']) ? ' ' : '') . 
                                ($loc['country'] ?? '')
                            )
                        ];
                    }
                }
                
                // Add current location to result for JSON storage
                $result['current_location'] = $currentLocation;
                
                // Add formatted delivery address
                if (isset($result['destination'])) {
                    $dest = $result['destination'];
                    $result['delivery_address'] = trim(
                        ($dest['city'] ?? '') . 
                        (isset($dest['city']) && isset($dest['state']) ? ', ' : '') . 
                        ($dest['state'] ?? '') . 
                        (isset($dest['state']) && isset($dest['postal_code']) ? ' ' : '') . 
                        ($dest['postal_code'] ?? '') .
                        (isset($dest['postal_code']) && isset($dest['country']) ? ', ' : '') . 
                        ($dest['country'] ?? '')
                    );
                }
                
                // Save all data as JSON
                $shipment->json = json_encode($result);
                
                // Calculate pending pieces
                if ($result['status'] == 3) {
                    // Delivered - no pending pieces
                    $shipment->pending_pieces = 0;
                } elseif ($result['status'] == 1) {
                    // Partial delivered - calculate based on delivered packages
                    // For now, set to package_count, can be improved later
                    $shipment->pending_pieces = $result['package_count'] ?? 1;
                } else {
                    // In transit - all packages pending
                    $shipment->pending_pieces = $result['package_count'] ?? 1;
                }

                $shipment->save();
                
                // Log successful update with location info
                if ($currentLocation) {
                    Log::info('Daylight Transport Shipment Updated', [
                        'tracking_number' => $trackingNumber,
                        'status' => $result['status'],
                        'current_location' => $currentLocation['full_address'] ?? 'N/A',
                        'ship_date' => $shipment->ship_date,
                        'delivery_date' => $shipment->delivery_date
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to update Daylight Transport shipment in DB: ' . $e->getMessage(), [
                'tracking_number' => $trackingNumber,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Track multiple shipments
     */
    public function trackMultiple(array $trackingNumbers)
    {
        $results = [];

        foreach ($trackingNumbers as $trackingNumber) {
            try {
                $results[$trackingNumber] = $this->track($trackingNumber);
            } catch (\Exception $e) {
                $results[$trackingNumber] = [
                    'error' => true,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get simplified tracking status
     */
    public function getSimpleStatus(string $trackingNumber)
    {
        try {
            $result = $this->track($trackingNumber);

            return [
                'tracking_number' => $trackingNumber,
                'status' => $result['status_description'],
                'delivery_date' => $result['delivery_date'],
                'estimated_delivery' => $result['estimated_delivery'],
                'current_location' => $result['shipment_events'][0]['location'] ?? null,
                'delivered' => $result['status'] == 3
            ];
        } catch (\Exception $e) {
            return [
                'tracking_number' => $trackingNumber,
                'error' => true,
                'message' => $e->getMessage()
            ];
        }
    }
}

