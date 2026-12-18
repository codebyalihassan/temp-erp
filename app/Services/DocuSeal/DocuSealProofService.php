<?php

namespace App\Services\DocuSeal;

use App\Pdf;
use App\Services\ZohoSign\ArtworkSignatureService;
use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DocuSealProofService
{
    private DocuSealClient $client;

    private ArtworkSignatureService $signers;

    public function __construct(DocuSealClient $client, ArtworkSignatureService $signers)
    {
        $this->client = $client;
        $this->signers = $signers;
    }

    public function sendPdf(Pdf $pdf, array $signerOverride = []): array
    {
        if (trim((string) $pdf->file) === '') {
            throw new RuntimeException('This artwork has no proof file to send.');
        }

        $pdf->loadMissing(['customer', 'invoice_detail']);
        $pdf->loadCount('revision');
        $signer = $this->signers->signerFor($pdf);
        $title = trim((string) (optional($pdf->customer)->company_name ?: optional($pdf->customer)->name));
        if ($title !== '' && trim((string) $pdf->name) !== '') {
            $title .= ' - '.$pdf->name;
        }
        if ($title === '') {
            $title = trim((string) $pdf->name) ?: 'Artwork proof';
        }

        $name = trim((string) ($signerOverride['name'] ?? ''));
        if ($name === '') {
            $name = $signer['name'] !== '' ? $signer['name'] : 'Customer';
        }
        $email = trim((string) ($signerOverride['email'] ?? ''));
        if ($email === '' && !empty($signer['valid'])) {
            $email = (string) $signer['email'];
        }

        return $this->sendPackage($title, $this->rowsFromPdf($pdf), (string) $pdf->file, [
            'name' => $name,
            'email' => $email,
        ]);
    }

    public function rowsFromPdf(Pdf $pdf): array
    {
        $finishings = explode(' + ', (string) $pdf->finishing);
        if (!in_array('Spot UV', $finishings, true) && !in_array('3D Raised Spot UV', $finishings, true)) {
            $finishings = array_filter($finishings, function ($item) {
                return stripos($item, 'diff for all') === false && stripos($item, 'same for all') === false;
            });
        }
        $extra = trim((string) preg_replace('/\+\s*$/', '', str_replace('No. of Layers', '', implode(' + ', $finishings))));

        $rows = [
            'Customer Name' => optional($pdf->customer)->company_name ?: optional($pdf->customer)->name,
            'Job Name' => $pdf->name,
            'Size' => $pdf->size,
            'Style' => $pdf->style,
            'Quantity' => $pdf->quantity,
            'Material' => $pdf->stock,
            'Finishing' => $pdf->printing,
            'Extra Finishing' => $extra,
            'Revisions' => (string) ($pdf->revision_count ?? 0),
        ];

        $detail = null;
        if ($pdf->invoice_detail && $pdf->invoice_detail->json) {
            $decoded = json_decode($pdf->invoice_detail->json);
            $detail = is_object($decoded) ? $decoded : null;
        }

        if ($detail && !empty($detail->all_finishing) && is_array($detail->all_finishing)) {
            $layers = array_filter($detail->all_finishing, function ($finish) {
                return (int) ($finish->finishing_id ?? 0) === 287;
            });
            $layer = $layers ? reset($layers) : null;
            if ($layer && ($layer->value ?? '') !== '') {
                $rows['No of Layers'] = $layer->value;
            }
        }

        if ($pdf->invoice_detail === null && $pdf->design_type === 'Design_Manual' && (int) $pdf->product_type === 3) {
            $rows['Core Dia'] = $pdf->core_dia;
            $rows['Maximum Roll Dia'] = $pdf->maximum_roll_dia;
            $rows['Direction'] = $pdf->direction;
        } elseif ($detail && (int) ($detail->type ?? 0) === 3) {
            $rows['Core Dia'] = $detail->core_dia ?? '';
            $rows['Maximum Roll Dia'] = $detail->maximum_roll_dia ?? '';
            $rows['Direction'] = $detail->direction ?? '';
        }

        return array_filter($rows, function ($value) {
            return trim((string) $value) !== '';
        });
    }

    public function sendPackage(string $title, array $rows, string $artwork, array $signer = []): array
    {
        $role = 'Signer';
        $submitter = [
            'role' => $role,
            'name' => trim((string) ($signer['name'] ?? '')) !== '' ? $signer['name'] : 'Customer',
        ];
        $email = trim((string) ($signer['email'] ?? ''));
        if ($email !== '') {
            $submitter['email'] = $email;
            $submitter['send_email'] = true;
            $submitter['require_email_2fa'] = true;
        }

        $created = $this->client->createSubmissionFromPdf([
            'name' => $title,
            'send_email' => $email !== '',
            'message' => [
                'subject' => 'Print247 proof approval: '.$title,
                'body' => 'Please review the final specifications and design proof, then sign: {{submitter.link}}',
            ],
            'documents' => [
                [
                    'name' => 'Final Specifications',
                    'file' => base64_encode($this->renderSpecificationPdf($title, $rows, $submitter['name'])),
                    'fields' => $this->signatureFields($role),
                ],
                [
                    'name' => 'Design Proof',
                    'file' => base64_encode($this->artworkBytes($artwork)),
                ],
            ],
            'submitters' => [$submitter],
        ]);

        if ($email !== '') {
            $link = $this->signingLink($created);
            $mail = $this->emailSigningLink($email, $submitter['name'], $title, $link);
            if (!$mail['ok']) {
                throw new RuntimeException('The DocuSeal link was created, but the email was not sent. '.$mail['message'].($link !== '' ? ' Link: '.$link : ''));
            }
        }

        return $created;
    }

    public function emailSigningLink(string $email, string $name, string $title, string $link): array
    {
        $email = trim($email);
        $link = trim($link);
        if ($email === '' || $link === '') {
            return ['ok' => false, 'message' => 'Email or signing link is missing.'];
        }

        $safeName = e($name !== '' ? $name : 'there');
        $safeTitle = e($title);
        $safeLink = e($link);
        $html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#111827;">'
            .'<p>Hello '.$safeName.',</p>'
            .'<p>Please review and sign the Print247 proof for <strong>'.$safeTitle.'</strong>.</p>'
            .'<p>The packet includes the final specifications and the design proof.</p>'
            .'<p>Only this email address can approve. When the link opens, DocuSeal sends a one-time code to this inbox.</p>'
            .'<p><a href="'.$safeLink.'" style="display:inline-block;background:#148a69;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:4px;">Open and sign</a></p>'
            .'<p>If the button does not open, use this link:<br><a href="'.$safeLink.'">'.$safeLink.'</a></p>'
            .'</div>';

        $endpoint = rtrim((string) config('services.account_mail.base_url', 'https://zoho-chat-node-t3qv.vercel.app'), '/').'/api/send-account-mail';
        try {
            $pending = Http::timeout((int) config('services.account_mail.timeout', 60))->acceptJson()->asJson();
            $options = $this->httpOptions();
            if ($options !== []) {
                $pending = $pending->withOptions($options);
            }
            $response = $pending->post($endpoint, [
                'to' => $email,
                'subject' => 'Print247 proof approval: '.$title,
                'text' => "Hello ".($name !== '' ? $name : 'there').",\n\nPlease review and sign the Print247 proof for {$title}.\n\nOnly this email address can approve. DocuSeal will send a one-time code to this inbox when the link is opened.\n\n{$link}\n",
                'html' => $html,
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $data = $response->json();
        if ($response->successful() && is_array($data) && !empty($data['success'])) {
            $from = (string) data_get($data, 'data.from', '');
            $messageId = (string) data_get($data, 'data.messageId', '');

            return [
                'ok' => true,
                'message' => 'Email accepted'.($from !== '' ? ' from '.$from : '').'.',
                'from' => $from,
                'message_id' => $messageId,
            ];
        }

        $message = is_array($data) ? (string) ($data['error'] ?? $data['message'] ?? '') : '';
        if ($message === '') {
            $message = 'Account mail returned HTTP '.$response->status().'.';
        }

        return ['ok' => false, 'message' => $message];
    }

    private function signingLink(array $created): string
    {
        $rows = isset($created['submitters']) && is_array($created['submitters'])
            ? $created['submitters']
            : (array_is_list($created) ? $created : [$created]);

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (!empty($row['embed_src'])) {
                return (string) $row['embed_src'];
            }
            if (!empty($row['slug'])) {
                return rtrim((string) config('services.docuseal.app_url'), '/').'/s/'.$row['slug'];
            }
        }

        return '';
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

    public function renderSpecificationPdf(string $title, array $rows, string $signerName = ''): string
    {
        $body = '';
        $index = 0;
        foreach ($rows as $label => $value) {
            $shade = $index % 2 === 0 ? ' class="shade"' : '';
            $body .= '<tr'.$shade.'><td class="k">'.e($label).'</td><td class="v">'.e((string) $value).'</td></tr>';
            $index++;
        }

        $name = trim($signerName) !== '' ? $signerName : 'Customer';
        $date = now()->format('m/d/Y');
        $logoPath = public_path('images/print247_brand_logo.png');
        $logoSrc = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : '';

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            @page { margin: 28pt 32pt 156pt 32pt; }
            body { font-family: DejaVu Sans, sans-serif; color: #1f2933; font-size: 11pt; }
            .brand { padding: 0 0 8pt; border-bottom: 2pt solid #0f766e; }
            .logo { height: 34pt; width: 140pt; }
            h1 { font-size: 16pt; text-align: center; color: #134e4a; margin: 14pt 0 2pt; }
            .job { text-align: center; color: #64748b; font-size: 9.5pt; margin: 0 0 12pt; }
            table.specs { width: 100%; border-collapse: collapse; }
            table.specs td { padding: 6pt 8pt; border-bottom: 0.6pt solid #e2e8f0; vertical-align: top; }
            table.specs td.k { width: 34%; font-weight: bold; color: #134e4a; }
            table.specs tr.shade td { background: #f0fdfa; }
            .note { margin-top: 12pt; background: #f8fafc; border-left: 3pt solid #0f766e; padding: 8pt 10pt; font-size: 8.5pt; line-height: 1.45; color: #334155; }
            .sign-footer { position: fixed; left: 32pt; right: 32pt; bottom: 18pt; height: 122pt; background: #ffffff; border-top: 2pt solid #0f766e; }
            .sign-title { font-size: 8pt; letter-spacing: 1.2pt; color: #0f766e; font-weight: bold; margin: 8pt 0 8pt; }
            table.sign { width: 100%; border-collapse: collapse; }
            table.sign td { width: 33%; vertical-align: top; padding-right: 14pt; }
            .cap { font-size: 8pt; color: #64748b; }
            .val { font-size: 11pt; color: #0f172a; border-bottom: 0.8pt solid #cbd5e1; height: 16pt; padding-top: 3pt; }
            .sign-line { border-bottom: 1.2pt solid #0f766e; height: 16pt; padding-top: 3pt; }
            .hint { margin-top: 4pt; font-size: 7.5pt; color: #94a3b8; }
        </style></head><body>
            <div class="brand"><img class="logo" src="'.$logoSrc.'" alt="Print247"></div>
            <h1>Final Specifications</h1>
            <div class="job">'.e($title).'</div>
            <table class="specs">'.$body.'</table>
            <div class="note">Please review the attached Design Proof and these specifications. Confirm that every detail is included and that nothing is missing, including the shipping address. Once this approval is signed and production starts, Print247 is not liable for errors or omissions in the approved specification.</div>
            <div class="sign-footer">
                <div class="sign-title">CUSTOMER APPROVAL</div>
                <table class="sign">
                    <tr>
                        <td><div class="cap">Full name</div><div class="val">'.e($name).'</div></td>
                        <td><div class="cap">Date</div><div class="val">'.e($date).'</div></td>
                        <td><div class="cap">Signature</div><div class="sign-line"></div></td>
                    </tr>
                </table>
                <div class="hint">Name and date are filled automatically. Sign on the line.</div>
            </div>
        </body></html>';

        $bytes = DomPdf::loadHTML($html)->setPaper('letter', 'portrait')->output();
        if (!is_string($bytes) || strncmp($bytes, '%PDF-', 5) !== 0) {
            throw new RuntimeException('The specification page could not be created.');
        }

        return $bytes;
    }

    private function artworkBytes(string $artwork): string
    {
        if (preg_match('#^https?://#i', $artwork)) {
            $pending = Http::timeout(120)->withOptions($this->httpOptions());
            $response = $pending->get($artwork);
            $bytes = $response->body();
            if (!$response->successful() || strncmp($bytes, '%PDF-', 5) !== 0) {
                throw new RuntimeException('The design proof could not be downloaded.');
            }

            return $bytes;
        }
        if (strncmp($artwork, '%PDF-', 5) === 0) {
            return $artwork;
        }
        if (is_file($artwork)) {
            $bytes = file_get_contents($artwork);
            if ($bytes === false || strncmp($bytes, '%PDF-', 5) !== 0) {
                throw new RuntimeException('The design proof could not be read.');
            }

            return $bytes;
        }

        throw new RuntimeException('The proof file is not a PDF URL or file.');
    }

    private function signatureFields(string $role): array
    {
        return [
            [
                'name' => 'Signature',
                'type' => 'signature',
                'role' => $role,
                'required' => true,
                'areas' => [['x' => 0.633, 'y' => 0.676, 'w' => 0.239, 'h' => 0.027, 'page' => 1]],
            ],
        ];
    }
}
