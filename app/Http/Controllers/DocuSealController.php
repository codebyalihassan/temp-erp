<?php

namespace App\Http\Controllers;

use App\Pdf;
use App\Services\DocuSeal\DocuSealClient;
use App\Services\DocuSeal\DocuSealProofService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DocuSealController extends Controller
{
    public function index(Request $request, DocuSealClient $client)
    {
        $this->authorizeAdministrator();

        $configured = $client->configured();
        $error = null;
        $templates = ['data' => [], 'pagination' => []];
        $submissions = ['data' => [], 'pagination' => []];
        $submission = null;
        $documents = [];

        if ($configured) {
            try {
                $templates = $client->listTemplates([
                    'limit' => 25,
                    'archived' => 'false',
                ]);
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }

            try {
                $query = ['limit' => 25];
                if ($request->filled('status')) {
                    $query['status'] = (string) $request->input('status');
                }
                if ($request->filled('after')) {
                    $query['after'] = (int) $request->input('after');
                }
                $submissions = $client->listSubmissions($query);
            } catch (RuntimeException $e) {
                $error = trim(($error ? $error.' ' : '').$e->getMessage());
            }

            if ($request->filled('submission')) {
                $submissionId = (int) $request->input('submission');
                try {
                    $submission = $client->getSubmission($submissionId);
                    $documentPayload = $client->getSubmissionDocuments($submissionId);
                    $documents = $documentPayload['documents'] ?? ($this->isList($documentPayload) ? $documentPayload : []);
                } catch (RuntimeException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $templateRows = $this->listData($templates);
        $submissionRows = $this->listData($submissions);

        return view('admin.integrations.docuseal', [
            'configured' => $configured,
            'baseUrl' => (string) config('services.docuseal.base_url'),
            'appUrl' => (string) config('services.docuseal.app_url'),
            'webhookUrl' => route('api.docuseal.webhook'),
            'webhookSecretSet' => trim((string) config('services.docuseal.webhook_secret')) !== '',
            'error' => $error,
            'templates' => $templateRows,
            'templatePagination' => $templates['pagination'] ?? [],
            'roles' => $this->rolesFromTemplates($templateRows),
            'submissions' => $submissionRows,
            'submissionPagination' => $submissions['pagination'] ?? [],
            'statusFilter' => (string) $request->input('status', ''),
            'submission' => $submission,
            'documents' => $documents,
            'webhooks' => $this->recentWebhooks(),
        ]);
    }

    public function send(Request $request, DocuSealClient $client)
    {
        $this->authorizeAdministrator();

        $data = $request->validate([
            'template_id' => ['required', 'integer', 'min:1'],
            'role' => ['required', 'string', 'max:80'],
            'signer_name' => ['required', 'string', 'max:120'],
            'signer_email' => ['required', 'email', 'max:180'],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:4000'],
        ]);

        $payload = [
            'template_id' => (int) $data['template_id'],
            'send_email' => $request->boolean('send_email'),
            'submitters' => [[
                'role' => $data['role'],
                'name' => $data['signer_name'],
                'email' => $data['signer_email'],
            ]],
        ];

        if (trim((string) ($data['subject'] ?? '')) !== '' || trim((string) ($data['body'] ?? '')) !== '') {
            $payload['message'] = array_filter([
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'] ?? null,
            ]);
        }

        try {
            $created = $client->createSubmission($payload);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->redirectToCreated($created, 'Signature request created.');
    }

    public function sendPdf(Request $request, DocuSealClient $client)
    {
        $this->authorizeAdministrator();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'role' => ['nullable', 'string', 'max:80'],
            'signer_name' => ['required', 'string', 'max:120'],
            'signer_email' => ['required', 'email', 'max:180'],
        ]);

        $role = trim((string) ($data['role'] ?? '')) !== '' ? $data['role'] : 'Signer';
        $file = $request->file('pdf');
        $binary = file_get_contents($file->getRealPath());
        if ($binary === false || $binary === '') {
            return back()->withInput()->with('error', 'The PDF could not be read.');
        }

        $document = [
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Document',
            'file' => base64_encode($binary),
        ];

        if ($request->boolean('add_signature_block')) {
            $document['fields'] = [
                [
                    'name' => 'Full Name',
                    'type' => 'text',
                    'role' => $role,
                    'required' => true,
                    'areas' => [['x' => 0.08, 'y' => 0.82, 'w' => 0.36, 'h' => 0.045, 'page' => 1]],
                ],
                [
                    'name' => 'Date',
                    'type' => 'date',
                    'role' => $role,
                    'required' => true,
                    'areas' => [['x' => 0.50, 'y' => 0.82, 'w' => 0.22, 'h' => 0.045, 'page' => 1]],
                ],
                [
                    'name' => 'Signature',
                    'type' => 'signature',
                    'role' => $role,
                    'required' => true,
                    'areas' => [['x' => 0.08, 'y' => 0.88, 'w' => 0.40, 'h' => 0.07, 'page' => 1]],
                ],
            ];
        }

        try {
            $created = $client->createSubmissionFromPdf([
                'name' => $data['name'],
                'send_email' => $request->boolean('send_email'),
                'documents' => [$document],
                'submitters' => [[
                    'role' => $role,
                    'name' => $data['signer_name'],
                    'email' => $data['signer_email'],
                ]],
            ]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->redirectToCreated($created, 'PDF sent for signature.');
    }

    public function sendProof(Request $request, string $serial, DocuSealProofService $proofs)
    {
        $this->authorizeAdministrator();

        $data = $request->validate([
            'signer_email' => ['required', 'email', 'max:180'],
            'signer_name' => ['nullable', 'string', 'max:120'],
        ]);

        $pdf = Pdf::where('serial', $serial)->first();
        if (!$pdf) {
            return $this->proofResponse($request, false, 'Artwork not found in this ERP, so the email was not sent.', 404);
        }

        try {
            $created = $proofs->sendPdf($pdf, [
                'email' => $data['signer_email'],
                'name' => $data['signer_name'] ?? '',
            ]);
        } catch (RuntimeException $e) {
            return $this->proofResponse($request, false, $e->getMessage(), 422);
        }

        $link = '';
        $submitters = $created['submitters'] ?? (array_is_list($created) ? $created : []);
        foreach ($submitters as $row) {
            if (is_array($row) && !empty($row['embed_src'])) {
                $link = (string) $row['embed_src'];
                break;
            }
        }
        $message = 'Email sent to '.$data['signer_email'].'. Only that inbox can approve. DocuSeal will ask for a code sent to this address.';
        if ($link !== '') {
            $message .= ' Link: '.$link;
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'link' => $link,
            ]);
        }

        return $this->redirectToCreated($created, $message);
    }

    private function proofResponse(Request $request, bool $ok, string $message, int $status)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => $ok, 'message' => $message], $status);
        }

        return back()->with([
            'alert-type' => $ok ? 'success' : 'error',
            'message' => $message,
        ]);
    }

    public function archiveSubmission(int $id, DocuSealClient $client)
    {
        $this->authorizeAdministrator();

        try {
            $client->archiveSubmission($id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.docuseal.index')->with('success', 'Submission archived.');
    }

    public function archiveTemplate(int $id, DocuSealClient $client)
    {
        $this->authorizeAdministrator();

        try {
            $client->archiveTemplate($id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.docuseal.index')->with('success', 'Template archived.');
    }

    public function webhook(Request $request)
    {
        $secret = trim((string) config('services.docuseal.webhook_secret'));
        if ($secret !== '') {
            $given = (string) ($request->header('X-Docuseal-Secret') ?: $request->query('secret', ''));
            if (!hash_equals($secret, $given)) {
                return response()->json(['message' => 'Invalid webhook secret.'], 401);
            }
        }

        $payload = $request->json()->all();
        if ($payload === []) {
            $payload = $request->all();
        }

        $event = (string) ($payload['event_type'] ?? 'unknown');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $record = [
            'received_at' => now()->toDateTimeString(),
            'event_type' => $event,
            'submission_id' => $data['submission_id'] ?? $data['id'] ?? null,
            'email' => $data['email'] ?? null,
            'status' => $data['status'] ?? null,
            'name' => $data['name'] ?? ($data['template']['name'] ?? null),
        ];

        $this->storeWebhook($record);
        Log::info('DocuSeal webhook', $record);

        return response()->json(['ok' => true]);
    }

    private function redirectToCreated(array $created, string $message)
    {
        $links = $this->signingLinks($created);
        $submissionId = $links[0]['submission_id'] ?? null;

        return redirect()
            ->route('admin.docuseal.index', array_filter(['submission' => $submissionId]))
            ->with('success', $message)
            ->with('signing_links', $links);
    }

    private function signingLinks(array $payload): array
    {
        $rows = $this->isList($payload) ? $payload : [$payload];
        $appUrl = rtrim((string) config('services.docuseal.app_url'), '/');
        $links = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $url = (string) ($row['embed_src'] ?? '');
            if ($url === '' && !empty($row['slug'])) {
                $url = $appUrl.'/s/'.$row['slug'];
            }
            if ($url === '' && empty($row['email']) && empty($row['submission_id'])) {
                continue;
            }

            $links[] = [
                'name' => (string) ($row['name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'role' => (string) ($row['role'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'url' => $url,
                'submission_id' => $row['submission_id'] ?? $row['id'] ?? null,
            ];
        }

        return $links;
    }

    private function listData(array $payload): array
    {
        if (isset($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }

        return $this->isList($payload) ? $payload : [];
    }

    private function rolesFromTemplates(array $templates): array
    {
        $roles = [];
        foreach ($templates as $template) {
            foreach ($template['submitters'] ?? [] as $submitter) {
                $name = trim((string) ($submitter['name'] ?? ''));
                if ($name !== '') {
                    $roles[$name] = $name;
                }
            }
        }

        return array_values($roles);
    }

    private function recentWebhooks(): array
    {
        $path = storage_path('app/docuseal-webhooks.json');
        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function storeWebhook(array $record): void
    {
        $path = storage_path('app/docuseal-webhooks.json');
        $events = [];
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $events = $decoded;
            }
        }

        array_unshift($events, $record);
        $events = array_slice($events, 0, 30);
        file_put_contents($path, json_encode($events, JSON_PRETTY_PRINT), LOCK_EX);
    }

    private function isList(array $value): bool
    {
        if ($value === []) {
            return true;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(auth()->check() && checkUserRoles('admin', 'developer'), 403);
    }
}
