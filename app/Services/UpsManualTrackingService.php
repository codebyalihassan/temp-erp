<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class UpsManualTrackingService
{
    protected $endpoint;
    protected $userid;
    protected $passwd;
    protected $access;

    public function __construct()
    {
        $this->access = env('UPS_ACCESS_KEY', '4DC2BD21899B2415');
        $this->userid = env('UPS_USERNAME', 'pakistan@print24');
        $this->passwd = env('UPS_PASSWORD', 'Importcontrol247!');
        // Try different endpoints - old XML API endpoint
        $this->endpoint = env('UPS_ENDPOINT', 'https://onlinetools.ups.com/ups.app/xml/Track'); // Production endpoint - old XML API
    }

    /**
     * Track a shipment by tracking number using simple XML (no SOAP)
     */
    public function track(string $trackingNumber): array
    {
        $xml = $this->buildXml($trackingNumber);

        // Send XML to UPS - credentials in XML, not headers
        $response = Http::withHeaders([
            'Content-Type' => 'application/xml',
        ])->withBody($xml, 'application/xml')
        ->post($this->endpoint);

        $body = $response->body();
        $httpStatus = $response->status();

        // Debug: Log the response for troubleshooting
        // Uncomment the line below to see raw response
        // \Log::info('UPS Response', ['status' => $httpStatus, 'body' => $body]);

        // Check for HTTP errors
        if ($response->failed()) {
            $errorMsg = "UPS Tracking HTTP request failed. Status: {$httpStatus}";
            if (!empty($body)) {
                $errorMsg .= " - Response: " . substr($body, 0, 500);
            }
            throw new \Exception($errorMsg);
        }

        // If body is empty, throw error
        if (empty($body)) {
            throw new \Exception("UPS Tracking returned empty response. HTTP Status: {$httpStatus}");
        }

        // Fix malformed XML declaration (UPS sometimes returns <?xmlversion instead of <?xml version)
        $body = preg_replace('/<\?xmlversion=/i', '<?xml version=', $body);
        $body = preg_replace('/<\?xml\s+version=/i', '<?xml version=', $body);

        // Parse XML response
        libxml_use_internal_errors(true);
        $xmlObj = simplexml_load_string($body);
        if ($xmlObj === false) {
            $errors = libxml_get_errors();
            // Try to extract useful error info
            $errorMessages = array_map(function($error) {
                return $error->message . ' (line ' . $error->line . ', column ' . $error->column . ')';
            }, $errors);
            throw new \Exception('Failed to parse UPS response XML: ' . implode('; ', $errorMessages));
        }

        // Convert XML to array
        $json = json_decode(json_encode($xmlObj), true);

        // Check for UPS error - ResponseStatusCode 0 = Failure, 1 = Success
        if (isset($json['Response']['ResponseStatusCode'])) {
            $statusCode = $json['Response']['ResponseStatusCode'];
            
            if ($statusCode == '0' || $statusCode != '1') {
                // Extract error details
                $errorCode = $json['Response']['Error']['ErrorCode'] ?? 'Unknown';
                $errorDescription = $json['Response']['Error']['ErrorDescription'] ?? 'Unknown error';
                $errorSeverity = $json['Response']['Error']['ErrorSeverity'] ?? '';
                
                $errorMsg = "UPS Error [{$errorCode}]: {$errorDescription}";
                
                // Special handling for rate limiting
                if ($errorCode == '10429') {
                    $errorMsg .= ' - Please wait a few moments before trying again.';
                }
                
                if ($errorSeverity) {
                    $errorMsg .= " (Severity: {$errorSeverity})";
                }
                
                throw new \Exception($errorMsg);
            }
        }

        return $json;
    }

    /**
     * Build simple XML request with credentials (no SOAP envelope)
     */
    protected function buildXml(string $trackingNumber): string
    {
        return <<<XML
<?xml version="1.0"?>
<AccessRequest>
    <AccessLicenseNumber>{$this->access}</AccessLicenseNumber>
    <UserId>{$this->userid}</UserId>
    <Password>{$this->passwd}</Password>
</AccessRequest>
<TrackRequest>
    <Request>
        <RequestAction>Track</RequestAction>
        <RequestOption>1</RequestOption>
    </Request>
    <TrackingNumber>{$trackingNumber}</TrackingNumber>
</TrackRequest>
XML;
    }
}
