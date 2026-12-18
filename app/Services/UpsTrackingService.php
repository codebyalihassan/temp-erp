<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\UsShipmentTracking;

class UpsTrackingService
{
    protected $baseUrl;
    protected $clientId;
    protected $clientSecret;
    protected $customTrackingUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.ups.base_url', 'https://onlinetools.ups.com'), '/');
        $this->clientId = config('sensitive.ups.client_id');
        $this->clientSecret = config('sensitive.ups.client_secret');
        //  $this->customTrackingUrl = config('services.ups.custom_tracking_url', 'http://103.177.240.250/tracking/track.php');
       $this->customTrackingUrl = config('services.ups.custom_tracking_url', 'https://track-print247-shipment.vercel.app/api/track');
    }

    private function getAccessToken()
    {
        $response = Http::asForm()->withHeaders([
            'Authorization' => 'Basic ' . base64_encode("{$this->clientId}:{$this->clientSecret}")
        ])->post("{$this->baseUrl}/security/v1/oauth/token", [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->failed()) {
            throw new \Exception('Failed to get UPS access token: ' . $response->body());
        }

        return $response->json()['access_token'];
    }

    /**
     * When the API returns Shipment as a list, pick the shipment that matches the tracking number
     * (master inquiry or any package), otherwise the first entry.
     *
     * @param  array<int, array<string, mixed>>  $shipments
     * @return array<string, mixed>
     */
    private function selectShipmentForTracking(array $shipments, string $trackingNumber): array
    {
        if ($shipments === []) {
            throw new \Exception('No shipment entries in response');
        }

        foreach ($shipments as $ship) {
            if (!is_array($ship)) {
                continue;
            }
            $inquiry = $ship['InquiryNumber']['Value'] ?? $ship['InquiryNumber']['value'] ?? null;
            if ($inquiry === $trackingNumber) {
                return $ship;
            }
            $packages = $ship['Package'] ?? $ship['package'] ?? null;
            if ($packages === null) {
                continue;
            }
            if (!is_array($packages) || $this->isAssociativeArray($packages)) {
                $packages = [$packages];
            }
            foreach ($packages as $pkg) {
                $pkg = is_array($pkg) ? $pkg : (array) $pkg;
                $tn = $pkg['TrackingNumber'] ?? $pkg['trackingNumber'] ?? null;
                if ($tn === $trackingNumber) {
                    return $ship;
                }
            }
        }

        return $shipments[0];
    }

    /**
     * @param  array<mixed>  $arr
     */
    private function isAssociativeArray(array $arr): bool
    {
        return array_keys($arr) !== range(0, count($arr) - 1);
    }

    public function track(string $trackingNumber)
    {
        try {
            // Multi-carton international responses can be large / slow (cold start + 10+ packages)
            $response = Http::timeout(90)
                ->retry(2, 1500)
                ->withHeaders([
                    'ngrok-skip-browser-warning' => 'true',
                    'User-Agent' => 'Mozilla/5.0',
                    'Accept' => 'application/json',
                ])
                ->get($this->customTrackingUrl, [
                    'tracking' => $trackingNumber,
                ]);

            // Network / proxy outage — do NOT mark tracking invalid (number may be fine)
            if ($response->failed()) {
                throw new \Exception('UPS Tracking failed: ' . $response->body());
            }

            $jsonData = $response->json();
            if (!is_array($jsonData)) {
                throw new \Exception('UPS Tracking failed: invalid JSON response');
            }

            // Custom vercel proxy error shape:
            // { success:false, message:"...151044 No tracking information available...", fault:{...} }
            if (array_key_exists('success', $jsonData) && $jsonData['success'] === false) {
                $errorDesc = $this->extractUpsProxyErrorMessage($jsonData);
                if ($this->isDefinitiveUpsTrackingFailure($errorDesc, $jsonData)) {
                    $this->markTrackingFailedIfStillOpen($trackingNumber);
                }
                throw new \Exception('UPS Tracking error: ' . $errorDesc);
            }

            // Check if response has error
            if (isset($jsonData['Response']['ResponseStatus']['Code']) &&
                (string) $jsonData['Response']['ResponseStatus']['Code'] !== '1') {
                $errorDesc = $jsonData['Response']['ResponseStatus']['Description'] ?? 'Unknown error';
                if ($this->isDefinitiveUpsTrackingFailure($errorDesc, $jsonData)) {
                    $this->markTrackingFailedIfStillOpen($trackingNumber);
                }
                throw new \Exception('UPS Tracking error: ' . $errorDesc);
            }

            // Convert JSON response to object format similar to SOAP response
            return $this->processTrackingResponse($jsonData, $trackingNumber);
        } catch (\Exception $ex) {
            throw $ex;
        }
    }

    /**
     * Only treat real UPS "no such tracking / purged" answers as invalid.
     * Transient proxy/API issues must not flip a good number to status -1.
     */
    private function isDefinitiveUpsTrackingFailure(string $errorDesc, array $jsonData = []): bool
    {
        $haystack = strtolower($errorDesc . ' ' . json_encode($jsonData));

        return str_contains($haystack, '151044')
            || str_contains($haystack, 'no tracking information')
            || str_contains($haystack, 'tracking information not available')
            || str_contains($haystack, 'invalid tracking')
            || str_contains($haystack, 'not found');
    }

    /**
     * Only mark open/in-transit rows as failed. Delivered (3) / dispute (2) keep stored history.
     */
    private function markTrackingFailedIfStillOpen(string $trackingNumber): void
    {
        UsShipmentTracking::where('tracking_number', $trackingNumber)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', [2, 3]);
            })
            ->update(['status' => -1]);
    }

    private function extractUpsProxyErrorMessage(array $jsonData): string
    {
        $message = (string) ($jsonData['message'] ?? '');
        if (preg_match('/"Description"\s*:\s*"([^"]+)"/', $message, $m)) {
            return $m[1];
        }
        $faultDesc = data_get($jsonData, 'fault.Envelope.Body.Fault.detail.Errors.ErrorDetail.PrimaryErrorCode.Description');
        if (is_string($faultDesc) && $faultDesc !== '') {
            return $faultDesc;
        }
        if ($message !== '') {
            return $message;
        }

        return 'No tracking information available';
    }

    private function processTrackingResponse($jsonData, $trackingNumber)
    {
        // Convert array to object for easier processing
        $resp = json_decode(json_encode($jsonData));
        // Find the correct shipment matching the tracking number
        $shipment = null;

        // Check for custom tracking endpoint response structure (Response.Shipment)
        if (isset($jsonData['Shipment'])) {
            $shipmentData = $jsonData['Shipment'];
            if (is_array($shipmentData) && !empty($shipmentData) && !$this->isAssociativeArray($shipmentData)) {
                $shipmentData = $this->selectShipmentForTracking($shipmentData, $trackingNumber);
            }
            $shipment = json_decode(json_encode($shipmentData));
        } elseif (isset($resp->Shipment)) {
            $shipment = $resp->Shipment;
        } elseif (isset($jsonData['trackResponse']['shipment'])) {
            $shipments = is_array($jsonData['trackResponse']['shipment'])
                ? $jsonData['trackResponse']['shipment']
                : [$jsonData['trackResponse']['shipment']];

            // Find shipment with matching tracking number
            $foundShipmentData = null;
            foreach ($shipments as $ship) {
                // Check different possible fields for tracking number
                $shipTrackingNumber = $ship['trackingNumber']
                    ?? $ship['inquiryNumber']['value']
                    ?? $ship['inquiryNumber']['Value']
                    ?? null;

                if ($shipTrackingNumber === $trackingNumber) {
                    $foundShipmentData = $ship;
                    $shipment = json_decode(json_encode($ship));
                    break;
                }
            }

            // If no exact match, use first shipment (for CIE testing environment)
            if (!$shipment && !empty($shipments)) {
                $foundShipmentData = $shipments[0];
                $shipment = json_decode(json_encode($shipments[0]));

            }
        } elseif (isset($resp->trackResponse->shipment)) {
            $shipments = is_array($resp->trackResponse->shipment)
                ? $resp->trackResponse->shipment
                : [$resp->trackResponse->shipment];

            // Find shipment with matching tracking number
            $foundShipmentData = null;
            foreach ($shipments as $ship) {
                $shipTrackingNumber = $ship->trackingNumber
                    ?? $ship->inquiryNumber->value
                    ?? $ship->inquiryNumber->Value
                    ?? null;

                if ($shipTrackingNumber === $trackingNumber) {
                    $foundShipmentData = $ship;
                    $shipment = $ship;
                    break;
                }
            }

            // If no exact match, use first shipment
            if (!$shipment && !empty($shipments)) {
                $foundShipmentData = $shipments[0];
                $shipment = $shipments[0];

            }
        } elseif (isset($resp->shipment)) {
            $shipment = is_array($resp->shipment) ? $resp->shipment[0] : $resp->shipment;
            $foundShipmentData = null; // Not available in this branch
        } else {
            // Try to find Shipment in root level (custom endpoint format)

            if (isset($jsonData['Shipment'])) {
                $shipment = json_decode(json_encode($jsonData['Shipment']));
            } elseif (isset($resp->Shipment)) {
                $shipment = $resp->Shipment;
            } else {
                throw new \Exception('Invalid tracking response structure. Response keys: ' . implode(', ', array_keys($jsonData)));
            }
        }

        if (!$shipment) {
            throw new \Exception('No shipment found in response for tracking number: ' . $trackingNumber);
        }

        $resp->Shipment = $shipment;

        // Check for total package count in shipment metadata (UPS API sometimes provides this)
        $apiTotalPackageCount = null;
        if (isset($shipment->numberOfPackages)) {
            $apiTotalPackageCount = $shipment->numberOfPackages;
        } elseif (isset($shipment->NumberOfPackages)) {
            $apiTotalPackageCount = $shipment->NumberOfPackages;
        } elseif (isset($shipment->packageCount)) {
            $apiTotalPackageCount = $shipment->packageCount;
        } elseif (isset($shipment->PackageCount)) {
            $apiTotalPackageCount = $shipment->PackageCount;
        } elseif (isset($foundShipmentData) && is_array($foundShipmentData)) {
            if (isset($foundShipmentData['numberOfPackages'])) {
                $apiTotalPackageCount = $foundShipmentData['numberOfPackages'];
            } elseif (isset($foundShipmentData['NumberOfPackages'])) {
                $apiTotalPackageCount = $foundShipmentData['NumberOfPackages'];
            }
        } elseif (isset($foundShipmentData) && is_object($foundShipmentData)) {
            if (isset($foundShipmentData->numberOfPackages)) {
                $apiTotalPackageCount = $foundShipmentData->numberOfPackages;
            } elseif (isset($foundShipmentData->NumberOfPackages)) {
                $apiTotalPackageCount = $foundShipmentData->NumberOfPackages;
            }
        } elseif (isset($jsonData['trackResponse']['shipment'][0]['numberOfPackages'])) {
            $apiTotalPackageCount = $jsonData['trackResponse']['shipment'][0]['numberOfPackages'];
        }
        // dd($apiTotalPackageCount);

        // Handle Package array - Custom endpoint uses 'Package' (uppercase)
        // Collect ALL packages from ALL shipments in response (for multi-carton shipments)
        $allPackages = [];

        // First, get packages from the matching shipment
        $packages = null;
        if (isset($shipment->Package)) {
            $packages = $shipment->Package;
        } elseif (isset($shipment->package)) {
            $packages = $shipment->package;
        } elseif (isset($shipment->packages)) {
            $packages = $shipment->packages;
        } elseif (isset($shipment->Packages)) {
            $packages = $shipment->Packages;
        } elseif (isset($foundShipmentData) && is_array($foundShipmentData)) {
            if (isset($foundShipmentData['package'])) {
                $packages = $foundShipmentData['package'];
            } elseif (isset($foundShipmentData['Package'])) {
                $packages = $foundShipmentData['Package'];
            }
        } elseif (isset($foundShipmentData) && is_object($foundShipmentData)) {
            if (isset($foundShipmentData->package)) {
                $packages = $foundShipmentData->package;
            } elseif (isset($foundShipmentData->Package)) {
                $packages = $foundShipmentData->Package;
            }
        } elseif (isset($jsonData['trackResponse']['shipment'][0]['package'])) {
            $packages = $jsonData['trackResponse']['shipment'][0]['package'];
        } elseif (isset($jsonData['trackResponse']['shipment'][0]['Package'])) {
            $packages = $jsonData['trackResponse']['shipment'][0]['Package'];
        } elseif (isset($jsonData['Shipment']['Package'])) {
            $packages = $jsonData['Shipment']['Package'];
        }

        // Add packages from matching shipment (deep-cast so nested Status/Address are objects)
        if ($packages) {
            // Single package object/assoc array → wrap as list
            if (is_object($packages) || (is_array($packages) && $this->isAssociativeArray($packages))) {
                $packages = [$packages];
            }
            $packages = array_map(static function ($pkg) {
                return json_decode(json_encode($pkg));
            }, array_values($packages));
            $allPackages = array_merge($allPackages, $packages);
        }

        // Custom proxy: Shipment is often a list — merge packages from every shipment entry
        if (isset($jsonData['Shipment']) && is_array($jsonData['Shipment']) && !$this->isAssociativeArray($jsonData['Shipment'])) {
            foreach ($jsonData['Shipment'] as $ship) {
                if (!is_array($ship)) {
                    continue;
                }
                $inquiry = $ship['InquiryNumber']['Value'] ?? $ship['InquiryNumber']['value'] ?? null;
                // Matching shipment already added above
                if ($inquiry === $trackingNumber) {
                    continue;
                }
                $otherPackages = $ship['Package'] ?? $ship['package'] ?? null;
                if (!$otherPackages) {
                    continue;
                }
                if (!is_array($otherPackages) || $this->isAssociativeArray($otherPackages)) {
                    $otherPackages = [$otherPackages];
                }
                foreach ($otherPackages as $pkg) {
                    $allPackages[] = json_decode(json_encode($pkg));
                }
            }
        }

        // Also collect packages from ALL other shipments in the response
        // This ensures we get all cartons/packages that belong to the same shipment group
        if (isset($jsonData['trackResponse']['shipment'])) {
            $allShipments = is_array($jsonData['trackResponse']['shipment'])
                ? $jsonData['trackResponse']['shipment']
                : [$jsonData['trackResponse']['shipment']];

            foreach ($allShipments as $ship) {
                // Skip if this is the shipment we already processed
                $shipTrackingNumber = $ship['trackingNumber']
                    ?? $ship['inquiryNumber']['value']
                    ?? $ship['inquiryNumber']['Value']
                    ?? null;

                if ($shipTrackingNumber === $trackingNumber) {
                    continue; // Already processed
                }

                // Get packages from this shipment
                $otherPackages = null;
                if (isset($ship['package'])) {
                    $otherPackages = $ship['package'];
                } elseif (isset($ship['Package'])) {
                    $otherPackages = $ship['Package'];
                }

                if ($otherPackages) {
                    if (!is_array($otherPackages)) {
                        $otherPackages = [$otherPackages];
                    }
                    $allPackages = array_merge($allPackages, $otherPackages);
                }
            }
        } elseif (isset($resp->trackResponse->shipment)) {
            $allShipments = is_array($resp->trackResponse->shipment)
                ? $resp->trackResponse->shipment
                : [$resp->trackResponse->shipment];

            foreach ($allShipments as $ship) {
                // Skip if this is the shipment we already processed
                $shipTrackingNumber = $ship->trackingNumber
                    ?? $ship->inquiryNumber->value
                    ?? $ship->inquiryNumber->Value
                    ?? null;

                if ($shipTrackingNumber === $trackingNumber) {
                    continue; // Already processed
                }

                // Get packages from this shipment
                $otherPackages = null;
                if (isset($ship->package)) {
                    $otherPackages = $ship->package;
                } elseif (isset($ship->Package)) {
                    $otherPackages = $ship->Package;
                }

                if ($otherPackages) {
                    if (!is_array($otherPackages)) {
                        $otherPackages = [$otherPackages];
                    }
                    $allPackages = array_merge($allPackages, $otherPackages);
                }
            }
        }

        // Use all collected packages
        $packages = !empty($allPackages) ? $allPackages : $packages;

        if (!$packages || empty($packages)) {
            throw new \Exception('No package information found in shipment');
        }

        // Ensure packages is an array - handle both single package and array of packages
        if (!is_array($packages)) {
            // Convert single package to array
            $packages = [$packages];
        }

        // Log package count for debugging
        $originalPackageCount = count($packages);


        $resp->Shipment->Package = [];

        $deliver_count = 0;
        $resp->pick_up_date = 0;

        // Process each package - ensure all packages are tracked and saved
        foreach ($packages as $key => $pkg) {
            try {
                $package = is_object($pkg) ? $pkg : (object)$pkg;

                // Handle Activity array - Custom endpoint uses 'Activity' (uppercase)
                $activities = [];
                if (isset($package->Activity)) {
                    $activities = is_array($package->Activity) ? $package->Activity : [$package->Activity];
                } elseif (isset($package->activity)) {
                    $activities = is_array($package->activity) ? $package->activity : [$package->activity];
                }

                // Ensure activities is array
                if (!is_array($activities)) {
                    $activities = [$activities];
                }

                // Convert activities to objects
                foreach ($activities as $idx => $act) {
                    if (!is_object($act)) {
                        $activities[$idx] = (object)$act;
                    }
                }

                $package->Activity = $activities;

                // Check if delivered - check latest activity (first in array is usually latest)
                $latestActivity = !empty($activities) ? $activities[0] : null;
                if ($latestActivity) {
                    $status = $latestActivity->Status ?? $latestActivity->status ?? null;
                    if ($status && !is_object($status)) {
                        $status = json_decode(json_encode($status));
                    }
                    $statusDesc = '';
                    if (is_object($status)) {
                        $statusDesc = $status->Description ?? $status->description ?? $status->Code ?? $status->code ?? '';
                    }

                    // Check for delivered status - Custom endpoint uses Status.Type = 'D' or Code = 'FS'
                    $statusType = is_object($status)
                        ? ($status->Type ?? $status->type ?? '')
                        : '';
                    $statusCode = is_object($status)
                        ? ($status->Code ?? $status->code ?? '')
                        : '';

                    if ($statusDesc == 'Delivered' || $statusType == 'D' || $statusCode == 'FS') {
                        $deliver_count++;
                        $package->type_status = 1;
                    } else {
                        $package->type_status = 0;
                    }
                } else {
                    $package->type_status = 0;
                }

                // Format first activity date/time - Custom endpoint uses Date and Time (uppercase)
                if (!empty($activities) && isset($activities[0])) {
                    $firstAct = $activities[0];
                    $actDate = $firstAct->Date ?? $firstAct->date ?? null;
                    $actTime = $firstAct->Time ?? $firstAct->time ?? null;

                    if ($actDate) {
                        // Format date from YYYYMMDD to readable format
                        if (strlen($actDate) == 8 && is_numeric($actDate)) {
                            $year = substr($actDate, 0, 4);
                            $month = substr($actDate, 4, 2);
                            $day = substr($actDate, 6, 2);
                            $actDate = "$year-$month-$day";
                        }

                        // Format time from HHMMSS to readable format
                        $formattedTime = '00:00:00';
                        if ($actTime) {
                            if (strlen($actTime) == 6 && is_numeric($actTime)) {
                                $hour = substr($actTime, 0, 2);
                                $minute = substr($actTime, 2, 2);
                                $second = substr($actTime, 4, 2);
                                $formattedTime = "$hour:$minute:$second";
                            } else {
                                $formattedTime = date('H:i:s', strtotime($actTime));
                            }
                        }

                        $date = date('m-d-Y', strtotime($actDate));
                        $package->timestamp = $date . " " . $formattedTime;

                        $status = $firstAct->Status ?? $firstAct->status ?? null;
                        if ($status) {
                            $package->description = is_object($status)
                                ? ($status->Description ?? $status->description ?? $status->Code ?? $status->code ?? '')
                                : '';
                        }
                    }
                }

                // Format weight - Custom endpoint uses 'PackageWeight' (uppercase)
                if (isset($package->PackageWeight)) {
                    $pkgWeight = $package->PackageWeight;
                    $weight = $pkgWeight->Weight ?? null;
                    $unitObj = $pkgWeight->UnitOfMeasurement ?? null;
                    $unit = is_object($unitObj) ? ($unitObj->Code ?? $unitObj->code ?? 'LBS') : 'LBS';
                    if ($weight) {
                        $package->total_weight = $weight . " " . $unit;
                    }
                } elseif (isset($package->packageWeight)) {
                    $pkgWeight = $package->packageWeight;
                    $weight = $pkgWeight->weight ?? $pkgWeight->Weight ?? null;
                    $unitObj = $pkgWeight->unitOfMeasurement ?? $pkgWeight->UnitOfMeasurement ?? null;
                    $unit = is_object($unitObj) ? ($unitObj->code ?? $unitObj->Code ?? 'LBS') : 'LBS';
                    if ($weight) {
                        $package->total_weight = $weight . " " . $unit;
                    }
                }

                // Process all activities for this package
                foreach ($package->Activity as $actKey => $detail) {
                    if (!is_object($detail)) {
                        $detail = json_decode(json_encode($detail));
                        $package->Activity[$actKey] = $detail;
                    }
                    $status = $detail->Status ?? $detail->status ?? null;
                    if ($status && !is_object($status)) {
                        $status = json_decode(json_encode($status));
                        $detail->Status = $status;
                    }
                    $statusDesc = '';
                    if (is_object($status)) {
                        $statusDesc = $status->Description ?? $status->description ?? $status->Code ?? $status->code ?? '';
                    }

                    // Set pick up date from PickupDate or first Origin Scan found (only if not already set)
                    if ($resp->pick_up_date == 0) {
                        // First try to get from Shipment PickupDate
                        if (isset($shipment->PickupDate)) {
                            $pickupDate = $shipment->PickupDate;
                            if ($pickupDate) {
                                // Format date from YYYYMMDD to readable format
                                if (strlen($pickupDate) == 8 && is_numeric($pickupDate)) {
                                    $year = substr($pickupDate, 0, 4);
                                    $month = substr($pickupDate, 4, 2);
                                    $day = substr($pickupDate, 6, 2);
                                    $pickupDate = "$year-$month-$day";
                                }
                                $resp->pick_up_date = date('m-d-Y', strtotime($pickupDate));
                                $resp->pick_up_date_ship = $pickupDate;
                            }
                        }
                        $statusCode = is_object($status) ? ($status->Code ?? $status->code ?? '') : '';
                        // If still not set, try Origin Scan
                        if ($resp->pick_up_date == 0 && ($statusDesc == 'Origin Scan' || $statusCode == 'OR')) {
                            $actDate = $detail->Date ?? $detail->date ?? null;
                            if ($actDate) {
                                // Format date from YYYYMMDD to readable format
                                if (strlen($actDate) == 8 && is_numeric($actDate)) {
                                    $year = substr($actDate, 0, 4);
                                    $month = substr($actDate, 4, 2);
                                    $day = substr($actDate, 6, 2);
                                    $actDate = "$year-$month-$day";
                                }
                                $resp->pick_up_date = date('m-d-Y', strtotime($actDate));
                                $resp->pick_up_date_ship = $actDate;
                            }
                        }
                    }

                    $actDate = $detail->Date ?? $detail->date ?? null;
                    $actTime = $detail->Time ?? $detail->time ?? null;

                    if ($actDate) {
                        // Format date from YYYYMMDD to readable format
                        if (strlen($actDate) == 8 && is_numeric($actDate)) {
                            $year = substr($actDate, 0, 4);
                            $month = substr($actDate, 4, 2);
                            $day = substr($actDate, 6, 2);
                            $actDate = "$year-$month-$day";
                        }

                        // Format time from HHMMSS to readable format
                        $formattedTime = '00:00:00';
                        if ($actTime) {
                            if (strlen($actTime) == 6 && is_numeric($actTime)) {
                                $hour = substr($actTime, 0, 2);
                                $minute = substr($actTime, 2, 2);
                                $second = substr($actTime, 4, 2);
                                $formattedTime = "$hour:$minute:$second";
                            } else {
                                $formattedTime = date('H:i:s', strtotime($actTime));
                            }
                        }

                        $date1 = date('m-d-Y', strtotime($actDate));
                        $detail->timestamp = $date1 . " " . $formattedTime;
                    }

                    $location = $detail->ActivityLocation ?? $detail->activityLocation ?? null;
                    if ($location && !is_object($location)) {
                        $location = json_decode(json_encode($location));
                    }
                    if (is_object($location)) {
                        $addr = $location->Address ?? $location->address ?? null;
                        if (is_object($addr)) {
                            $city = $addr->City ?? $addr->city ?? '';
                            $state = $addr->StateProvinceCode ?? $addr->stateProvinceCode ?? '';
                            $postalCode = $addr->PostalCode ?? $addr->postalCode ?? '';
                            $country = $addr->CountryCode ?? $addr->countryCode ?? '';
                            $detail->full_address = trim(($city ? $city . ", " : "") . ($state ? $state . " " : "") . ($postalCode ? $postalCode . " " : "") . ($country ?: ""));
                        }
                    }

                    $detail->description = $statusDesc;
                }

                // If no pick up date found yet, use last activity from this package
                if ($resp->pick_up_date == 0 && !empty($package->Activity)) {
                    $last = $package->Activity[count($package->Activity) - 1];
                    $lastDate = $last->Date ?? $last->date ?? null;
                    if ($lastDate) {
                        // Format date from YYYYMMDD to readable format
                        if (strlen($lastDate) == 8 && is_numeric($lastDate)) {
                            $year = substr($lastDate, 0, 4);
                            $month = substr($lastDate, 4, 2);
                            $day = substr($lastDate, 6, 2);
                            $lastDate = "$year-$month-$day";
                        }
                        $resp->pick_up_date = date('m-d-Y', strtotime($lastDate));
                        $resp->pick_up_date_ship = $lastDate;
                    }
                }

                // Add package to response - ensure all packages are saved
                $resp->Shipment->Package[] = $package;
            } catch (\Exception $e) {
                // Log error but continue processing other packages

                // Continue to next package instead of breaking
                continue;
            }
        }

        // Calculate totals and verify all packages were processed
        $total = count($resp->Shipment->Package);

        // Use API's total package count if available and different from array count
        // This handles cases where API returns total count but not all packages in array
        if ($apiTotalPackageCount !== null && $apiTotalPackageCount > $total) {

            // Use the API's total count as it's more accurate
            $total = $apiTotalPackageCount;
        }

        $pending = $total - $deliver_count;
        $resp->Shipment->totalpackage = $total;
        $resp->Shipment->pending = $pending;
        $resp->Shipment->deliver_count = $deliver_count;

        // Verify all packages were processed - log warning if any are missing
        if ($total != $originalPackageCount && $apiTotalPackageCount === null) {

        } else {

        }

        // Format delivery address - handle both camelCase and ShipmentAddress array
        if (isset($shipment->shipTo)) {
            $addr = $shipment->shipTo->address ?? $shipment->shipTo->Address ?? null;
            if ($addr) {
                $resp->delivery_address = ($addr->postalCode ?? $addr->PostalCode ?? '') . " " .
                                         ($addr->stateProvinceCode ?? $addr->StateProvinceCode ?? '') . " " .
                                         ($addr->city ?? $addr->City ?? '') . " ," .
                                         ($addr->countryCode ?? $addr->CountryCode ?? '');
            }
        } elseif (isset($shipment->ShipmentAddress)) {
            // SOAP format - array of addresses
            $addresses = is_array($shipment->ShipmentAddress) ? $shipment->ShipmentAddress : [$shipment->ShipmentAddress];
            if (isset($addresses[1]) && isset($addresses[1]->Address)) {
                $addr = $addresses[1]->Address;
                $resp->delivery_address = ($addr->PostalCode ?? '') . " " .
                                         ($addr->StateProvinceCode ?? '') . " " .
                                         ($addr->City ?? '') . " ," .
                                         ($addr->CountryCode ?? '');
            } elseif (isset($addresses[0]) && isset($addresses[0]->Address)) {
                $addr = $addresses[0]->Address;
                $resp->delivery_address = ($addr->PostalCode ?? '') . " " .
                                         ($addr->StateProvinceCode ?? '') . " " .
                                         ($addr->City ?? '') . " ," .
                                         ($addr->CountryCode ?? '');
            }
        }

        // Format total weight - Custom endpoint uses 'ShipmentWeight' (uppercase)
        if (isset($shipment->ShipmentWeight)) {
            $sw = $shipment->ShipmentWeight;
            $weight = $sw->Weight ?? null;
            $unitObj = $sw->UnitOfMeasurement ?? null;
            $unit = is_object($unitObj) ? ($unitObj->Code ?? $unitObj->code ?? 'LBS') : 'LBS';
            if ($weight) {
                $resp->total_weight = $weight . " " . $unit;
            }
        } elseif (isset($shipment->shipmentWeight)) {
            $sw = $shipment->shipmentWeight;
            $weight = $sw->weight ?? $sw->Weight ?? null;
            $unitObj = $sw->unitOfMeasurement ?? $sw->UnitOfMeasurement ?? null;
            $unit = is_object($unitObj) ? ($unitObj->code ?? $unitObj->Code ?? 'LBS') : 'LBS';
            if ($weight) {
                $resp->total_weight = $weight . " " . $unit;
            }
        }

        // Format service description - Custom endpoint uses 'Service' (uppercase)
        if (isset($shipment->Service)) {
            $resp->description = $shipment->Service->Description ?? '';
        } elseif (isset($shipment->service)) {
            $service = $shipment->service;
            $resp->description = is_object($service)
                ? ($service->description ?? $service->Description ?? '')
                : '';
        }

        // One tracking row (packing lists linked via pivot)
        $us = UsShipmentTracking::where('tracking_number', $trackingNumber)->first();

        if (!$us) {
            return $resp;
        }

        $deliveryDateTime = null;
        $newStatus = 0;
        if ($total == $deliver_count) {
            $newStatus = 3;
            if (!empty($resp->Shipment->Package[0]->Activity[0])) {
                $firstActivity = $resp->Shipment->Package[0]->Activity[0];
                $actDate = $firstActivity->Date ?? $firstActivity->date ?? null;
                $actTime = $firstActivity->Time ?? $firstActivity->time ?? null;

                if ($actDate) {
                    if (strlen($actDate) == 8 && is_numeric($actDate)) {
                        $year = substr($actDate, 0, 4);
                        $month = substr($actDate, 4, 2);
                        $day = substr($actDate, 6, 2);
                        $actDate = "$year-$month-$day";
                    }

                    $formattedTime = '00:00:00';
                    if ($actTime) {
                        if (strlen($actTime) == 6 && is_numeric($actTime)) {
                            $hour = substr($actTime, 0, 2);
                            $minute = substr($actTime, 2, 2);
                            $second = substr($actTime, 4, 2);
                            $formattedTime = "$hour:$minute:$second";
                        } else {
                            $formattedTime = date('H:i:s', strtotime($actTime));
                        }
                    }

                    $date5 = date('Y-m-d', strtotime($actDate));
                    $deliveryDateTime = $date5 . ' ' . $formattedTime;
                    $resp->delivery_date = $date5;
                }
            }
        } elseif ($deliver_count > 0) {
            $newStatus = 1;
        }

        if ($us && ($us->exp_date_check || isset($us->deliveryDetail->date))) {
            if ($us->exp_date_check) {
                $resp->exp_delivery_date = date('m-d-Y', strtotime($us->exp_date));
            } elseif (isset($us->deliveryDetail->date)) {
                $resp->exp_delivery_date = date('m-d-Y', strtotime($us->deliveryDetail->date));
            }
        }

        $sort_package = $this->package_sort($resp->Shipment->Package);
        $resp->Shipment->Package = $sort_package;
        $shipDate = date('Y-m-d', strtotime($resp->pick_up_date_ship ?? now()));
        $json = json_encode($resp);

        $us->status = $newStatus;
        if ($deliveryDateTime) {
            $us->delivery_date = $deliveryDateTime;
        }
        $us->ship_date = $shipDate;
        $us->pending_pieces = $resp->Shipment->pending;
        $us->no_of_packages = $total;
        $us->json = $json;
        $us->save();

        return [$resp, $us];
    }

    private function package_sort($packages)
    {
        for ($i = 0; $i < count($packages); $i++) {
            foreach ($packages as $key => $package) {
                if ((count($packages) - 1) == $key) {
                    break;
                }
                try {
                    $typeStatus1 = $packages[$key]->type_status ?? 0;
                    $typeStatus2 = $packages[$key + 1]->type_status ?? 0;
                    if ($typeStatus1 > $typeStatus2) {
                        $temp = $packages[$key + 1];
                        $packages[$key + 1] = $packages[$key];
                        $packages[$key] = $temp;
                    }
                } catch (\Exception $e) {
                    // Continue on error
                }
            }
        }
        return $packages;
    }
}
