<?php

namespace App\Services\DocuSeal;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DocuSealClient
{
    public function configured(): bool
    {
        return trim((string) config('services.docuseal.api_key')) !== '';
    }

    public function listTemplates(array $query = []): array
    {
        return $this->request('GET', '/templates', $query);
    }

    public function getTemplate(int $id): array
    {
        return $this->request('GET', '/templates/'.$id);
    }

    public function archiveTemplate(int $id): array
    {
        return $this->request('DELETE', '/templates/'.$id);
    }

    public function listSubmissions(array $query = []): array
    {
        return $this->request('GET', '/submissions', $query);
    }

    public function getSubmission(int $id): array
    {
        return $this->request('GET', '/submissions/'.$id);
    }

    public function updateSubmission(int $id, array $data): array
    {
        return $this->request('PUT', '/submissions/'.$id, [], $data);
    }

    public function listSubmitters(array $query = []): array
    {
        return $this->request('GET', '/submitters', $query);
    }

    public function getSubmitter(int $id): array
    {
        return $this->request('GET', '/submitters/'.$id);
    }

    public function updateSubmitter(int $id, array $data): array
    {
        return $this->request('PUT', '/submitters/'.$id, [], $data);
    }

    public function getSubmissionDocuments(int $id): array
    {
        return $this->request('GET', '/submissions/'.$id.'/documents');
    }

    public function createSubmission(array $data): array
    {
        return $this->request('POST', '/submissions', [], $data);
    }

    public function createSubmissionFromPdf(array $data): array
    {
        return $this->request('POST', '/submissions/pdf', [], $data);
    }

    public function archiveSubmission(int $id): array
    {
        return $this->request('DELETE', '/submissions/'.$id);
    }

    private function request(string $method, string $path, array $query = [], array $json = []): array
    {
        $key = trim((string) config('services.docuseal.api_key'));
        if ($key === '') {
            throw new RuntimeException('DocuSeal API key is not set. Add DOCUSEAL_API_KEY to the environment file.');
        }

        $url = rtrim((string) config('services.docuseal.base_url'), '/').$path;
        $pending = Http::withHeaders([
            'X-Auth-Token' => $key,
            'Accept' => 'application/json',
        ])->timeout((int) config('services.docuseal.timeout', 60));

        $options = $this->httpOptions();
        if ($options !== []) {
            $pending = $pending->withOptions($options);
        }

        $response = match (strtoupper($method)) {
            'GET' => $pending->get($url, $query),
            'POST' => $pending->post($url, $json),
            'PUT' => $pending->put($url, $json),
            'DELETE' => $pending->delete($url),
            default => throw new RuntimeException('Unsupported DocuSeal method.'),
        };

        return $this->decode($response);
    }

    private function httpOptions(): array
    {
        $configured = trim((string) (ini_get('curl.cainfo') ?: ini_get('openssl.cafile')));
        if ($configured !== '' && is_file($configured)) {
            return [];
        }

        foreach ([
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
        ] as $path) {
            if (is_file($path)) {
                return ['verify' => $path];
            }
        }

        return [];
    }

    private function decode(Response $response): array
    {
        $body = $response->json();
        if (!is_array($body)) {
            $body = ['message' => trim($response->body())];
        }

        if ($response->failed()) {
            $message = $body['error'] ?? $body['message'] ?? null;
            if ($message === null && isset($body['errors'])) {
                $message = json_encode($body['errors']);
            }
            if (is_array($message)) {
                $message = json_encode($message);
            }
            if (!is_string($message) || trim($message) === '') {
                $message = 'DocuSeal request failed (HTTP '.$response->status().').';
            }

            throw new RuntimeException($message);
        }

        return $body;
    }
}
