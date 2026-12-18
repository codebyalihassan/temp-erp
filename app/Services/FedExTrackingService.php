<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\UsShipmentTracking;

class FedExTrackingService
{
    protected $baseUrl;
    protected $apiKey;
    protected $secretKey;
    protected $accountNumber;
    protected $accessToken;

    public function __construct()
    {
        $this->baseUrl = env('FEDEX_BASE_URL', 'https://apis.fedex.com');
        $this->apiKey = env('FEDEX_API_KEY', 'l704bb7f93b6b0450cb9ed606840bd2f85');
        $this->secretKey = env('FEDEX_SECRET_KEY', '994159724a2c457cb3311b3be4e95238');
        $this->accountNumber = env('FEDEX_ACCOUNT_NUMBER', '208449161');
    }

    /**
     * Get OAuth access token from FedEx
     */
    private function getAccessToken()
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            $response = Http::asForm()
                ->withHeaders([
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ])
                ->post("{$this->baseUrl}/oauth/token", [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->apiKey,
                    'client_secret' => $this->secretKey
                ]);

            if ($response->failed()) {
                throw new \Exception('Failed to get FedEx access token: ' . $response->body());
            }

            $data = $response->json();
            $this->accessToken = $data['access_token'];

            return $this->accessToken;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Track shipment by tracking number
     */
    public function track(string $trackingNumber)
    {
        try {
            $token = $this->getAccessToken();

            $payload = [
                'includeDetailedScans' => true,
                'trackingInfo' => [
                    [
                        'trackingNumberInfo' => [
                            'trackingNumber' => $trackingNumber
                        ]
                    ]
                ]
            ];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer {$token}",
                'X-locale' => 'en_US'
            ])->post("{$this->baseUrl}/track/v1/trackingnumbers", $payload);

            if ($response->failed()) {
                // Update status to error if tracking exists in DB
                $shipment = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();
                if ($shipment) {
                    $shipment->status = -1;
                    $shipment->save();
                }

                throw new \Exception('FedEx Tracking failed: ' . $response->body());
            }

            $jsonData = $response->json();

            // Parse and structure the response
            return $this->parseTrackingResponse($jsonData, $trackingNumber);

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Parse FedEx tracking response
     */
    private function parseTrackingResponse($data, $trackingNumber)
    {
        if (!isset($data['output']['completeTrackResults'][0])) {
            throw new \Exception('Invalid FedEx tracking response');
        }

        $trackResult = $data['output']['completeTrackResults'][0];
        $trackInfo = $trackResult['trackResults'][0] ?? null;

        if (!$trackInfo) {
            throw new \Exception('No tracking information found');
        }

        $result = [
            'tracking_number' => $trackingNumber,
            'status' => $this->getStatusCode($trackInfo),
            'status_description' => $trackInfo['latestStatusDetail']['description'] ?? 'Unknown',
            'delivery_date' => $trackInfo['deliveryDetails']['actualDeliveryTimestamp'] ?? null,
            'estimated_delivery' => $trackInfo['estimatedDeliveryTimeWindow']['window']['ends'] ?? null,
            'service_type' => $trackInfo['serviceDetail']['description'] ?? 'Unknown',
            'package_count' => $trackInfo['packageDetails']['count'] ?? 1,
            'weight' => [
                'value' => $trackInfo['packageDetails']['packagingDescription']['description'] ?? null,
                'unit' => $trackInfo['packageDetails']['weightAndDimensions']['weight'][0]['unit'] ?? null
            ],
            'origin' => [
                'city' => $trackInfo['originLocation']['locationContactAndAddress']['address']['city'] ?? null,
                'state' => $trackInfo['originLocation']['locationContactAndAddress']['address']['stateOrProvinceCode'] ?? null,
                'country' => $trackInfo['originLocation']['locationContactAndAddress']['address']['countryCode'] ?? null,
                'postal_code' => $trackInfo['originLocation']['locationContactAndAddress']['address']['postalCode'] ?? null,
            ],
            'destination' => [
                'city' => $trackInfo['destinationLocation']['locationContactAndAddress']['address']['city'] ?? null,
                'state' => $trackInfo['destinationLocation']['locationContactAndAddress']['address']['stateOrProvinceCode'] ?? null,
                'country' => $trackInfo['destinationLocation']['locationContactAndAddress']['address']['countryCode'] ?? null,
                'postal_code' => $trackInfo['destinationLocation']['locationContactAndAddress']['address']['postalCode'] ?? null,
            ],
            'shipment_events' => $this->parseEvents($trackInfo['scanEvents'] ?? []),
            'raw_data' => $trackInfo
        ];

        // Update database if record exists
        $this->updateShipmentInDB($trackingNumber, $result);

        return $result;
    }

    /**
     * Parse tracking events/scans
     */
    private function parseEvents($events)
    {
        $parsedEvents = [];

        foreach ($events as $event) {
            $parsedEvents[] = [
                'date' => $event['date'] ?? null,
                'event_type' => $event['eventType'] ?? null,
                'event_description' => $event['eventDescription'] ?? null,
                'location' => [
                    'city' => $event['scanLocation']['city'] ?? null,
                    'state' => $event['scanLocation']['stateOrProvinceCode'] ?? null,
                    'country' => $event['scanLocation']['countryCode'] ?? null,
                ],
                'derived_status' => $event['derivedStatus'] ?? null
            ];
        }

        return $parsedEvents;
    }

    /**
     * Get status code for database
     * -1: Error/Invalid, 0: In Transit, 1: Partial Delivered, 2: Dispute, 3: Delivered
     */
    private function getStatusCode($trackInfo)
    {
        $statusCode = $trackInfo['latestStatusDetail']['code'] ?? '';
        $description = strtolower($trackInfo['latestStatusDetail']['description'] ?? '');

        if (strpos($description, 'delivered') !== false) {
            return 3; // Delivered
        } elseif ((strpos($description, 'exception') !== false || strpos($description, 'error') !== false) && $description !== 'shipment exception'){
            return -1; // Error/Exception
        } elseif (strpos($description, 'transit') !== false || strpos($description, 'picked') !== false || strpos($description, 'in progress') !== false) {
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
            // One tracking row; packing lists linked via pivot
            $shipment = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();
            if (!$shipment) {
                return;
            }

            $deliveryDate = $result['delivery_date'];
            if (!$deliveryDate) {
                $lastEvent = @$result['shipment_events'][0];
                if ($lastEvent && $lastEvent['derived_status'] == 'Delivered') {
                    $deliveryDate = $lastEvent['date'];
                }
            }

            $shipDateFromEvents = null;
            if (isset($result['shipment_events']) && count($result['shipment_events']) > 0) {
                $lastEvent = end($result['shipment_events']);
                if (isset($lastEvent['date'])) {
                    $shipDateFromEvents = date('Y-m-d', strtotime($lastEvent['date']));
                }
            }

            $pendingPieces = ((int) $result['status'] === 3) ? 0 : $result['package_count'];
            $json = json_encode($result);

            // FedEx returns ISO-8601 with timezone offset (2026-10-28T13:56:52-04:00).
            // Normalize to Y-m-d H:i:s so the DB column accepts it.
            $deliveryDate = $this->normalizeDateTime($result['delivery_date'] ?: $deliveryDate);

            $shipment->status = $result['status'];
            $shipment->delivery_date = $deliveryDate;
            $shipment->json = $json;
            $shipment->no_of_packages = $result['package_count'];
            $shipment->ship_via = 'Fadex';
            $shipment->pending_pieces = $pendingPieces;
            if (!$shipment->ship_date && $shipDateFromEvents) {
                $shipment->ship_date = $shipDateFromEvents;
            }
            $shipment->save();
        } catch (\Throwable $e) {
            Log::error('FedEx updateShipmentInDB failed', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage(),
            ]);

            // Fallback: at least persist the status so list/cron stay correct
            try {
                UsShipmentTracking::where('tracking_number', $trackingNumber)->update([
                    'status' => $result['status'],
                    'pending_pieces' => ((int) $result['status'] === 3) ? 0 : $result['package_count'],
                    'json' => json_encode($result),
                ]);
            } catch (\Throwable $e2) {
                Log::error('FedEx updateShipmentInDB fallback failed', [
                    'tracking_number' => $trackingNumber,
                    'error' => $e2->getMessage(),
                ]);
            }
        }
    }

    private function normalizeDateTime($value)
    {
        if (!$value) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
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

