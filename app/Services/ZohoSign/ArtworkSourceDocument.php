<?php

namespace App\Services\ZohoSign;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ArtworkSourceDocument
{
    public function download(string $url): string
    {
        $this->assertSafeUrl($url);

        $response = Http::withHeaders([
            'Accept' => 'application/pdf',
            'User-Agent' => 'Print247-Zoho-Sign/1.0',
        ])->withOptions(['allow_redirects' => false])
            ->timeout(45)
            ->get($url);

        if (!$response->successful()) {
            throw new RuntimeException('The current artwork could not be downloaded (HTTP ' . $response->status() . ').');
        }

        $body = $response->body();
        $maxBytes = max(1024, (int) config('zoho_sign.source_max_bytes', 26214400));
        if ($body === '' || strlen($body) > $maxBytes) {
            throw new RuntimeException('The artwork PDF is empty or exceeds the configured signing size limit.');
        }

        if (strncmp($body, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The current artwork is not a valid PDF document.');
        }

        return $body;
    }

    private function assertSafeUrl(string $url): void
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException('Artwork signing requires a valid HTTPS artwork URL.');
        }

        if (parse_url($url, PHP_URL_USER) || parse_url($url, PHP_URL_PASS)) {
            throw new RuntimeException('Artwork URLs containing credentials are not allowed.');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowedHosts = config('zoho_sign.source_allowed_hosts', []);
        // dd($allowedHosts, $host);
        if ($allowedHosts && !$this->hostIsAllowed($host, $allowedHosts)) {
            throw new RuntimeException('The artwork host is not in the Zoho Sign allow-list.');
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$addresses) {
            throw new RuntimeException('The artwork host could not be resolved.');
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException('Private or reserved artwork hosts are not allowed.');
            }
        }
    }

    private function hostIsAllowed(string $host, array $allowedHosts): bool
    {
        foreach ($allowedHosts as $allowedHost) {
            $allowedHost = strtolower(ltrim(trim((string) $allowedHost), '.'));
            if ($allowedHost !== '' && ($host === $allowedHost || substr($host, -strlen('.' . $allowedHost)) === '.' . $allowedHost)) {
                return true;
            }
        }

        return false;
    }
}
