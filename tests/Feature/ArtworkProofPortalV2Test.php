<?php

namespace Tests\Feature;

use App\LogsPdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArtworkProofPortalV2Test extends TestCase
{
    use DatabaseTransactions;

    private string $serial;
    private int $pdfId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serial = 'TEST' . Str::upper(Str::random(36));
        $this->pdfId = DB::table('pdfs')->insertGetId([
            'serial' => $this->serial,
            'name' => 'Customer Proof Portal Test',
            'file' => 'https://example.com/customer-proof.pdf',
            'status' => 1,
            'ap_status' => 0,
            'user_id' => 1,
            'size' => '6 x 8 x 3 in',
            'style' => 'Stand Up Pouch',
            'quantity' => '1500',
            'stock' => 'PET + MPET + PE',
            'printing' => 'CMYK 4/0',
            'finishing' => 'Matte Finish',
            'file_versions' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_pending_proof_renders_real_details_and_actions(): void
    {
        $this->get(route('pdf.approval.v2.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertSee('Customer Proof Portal Test')
            ->assertSee('Awaiting Approval')
            ->assertSee('6 x 8 x 3 in')
            ->assertSee('PET + MPET + PE')
            ->assertSee('Proof V2')
            ->assertSee('Request Changes')
            ->assertSee('Approve Artwork');
    }

    public function test_invalid_reference_has_a_customer_safe_error_page(): void
    {
        $this->get('/pdf/approve-v2/NOT-A-REAL-PROOF')
            ->assertNotFound()
            ->assertSee('Artwork unavailable')
            ->assertDontSee('Exception');
    }

    public function test_approval_requires_identity_and_acknowledgements(): void
    {
        $this->postJson(route('pdf.approval.v2.approve', ['serial' => $this->serial]), [])
            ->assertStatus(422)
            ->assertJson(['status' => 'error']);

        $this->assertDatabaseHas('pdfs', ['id' => $this->pdfId, 'ap_status' => 0]);
    }

    public function test_approval_is_audited_and_idempotent(): void
    {
        $payload = [
            'approved_by' => 'Portal Test Customer',
            'email' => 'customer@example.com',
            'acknowledgement' => '1',
            'color_acknowledgement' => '1',
        ];

        $this->postJson(route('pdf.approval.v2.approve', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => false]);

        $this->assertDatabaseHas('pdfs', ['id' => $this->pdfId, 'ap_status' => 1]);
        $this->assertDatabaseHas('logs_pdfs', [
            'pdf_id' => $this->pdfId,
            'status' => 'approve',
            'user_type' => 'Customer',
            'actor_name' => 'Portal Test Customer',
            'actor_email' => 'customer@example.com',
        ]);

        $this->postJson(route('pdf.approval.v2.approve', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => true]);

        $this->assertSame(1, LogsPdf::where('pdf_id', $this->pdfId)->where('status', 'approve')->count());
    }

    public function test_change_request_is_recorded_and_repeat_submission_is_idempotent(): void
    {
        $payload = [
            'requested_by' => 'Portal Test Customer',
            'email' => 'customer@example.com',
            'category' => 'position',
            'comments' => 'Please move the logo slightly to the right.',
        ];

        $this->postJson(route('pdf.approval.v2.request-changes', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => false]);

        $this->assertDatabaseHas('pdfs', ['id' => $this->pdfId, 'status' => 3, 'ap_status' => 0]);
        $this->assertDatabaseHas('logs_pdfs', [
            'pdf_id' => $this->pdfId,
            'status' => 'revision',
            'request_category' => 'position',
            'description' => 'Please move the logo slightly to the right.',
        ]);

        $this->postJson(route('pdf.approval.v2.request-changes', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => true]);

        $this->assertSame(1, LogsPdf::where('pdf_id', $this->pdfId)->where('status', 'revision')->count());
    }

    public function test_approved_proof_disables_customer_actions_after_refresh(): void
    {
        DB::table('pdfs')->where('id', $this->pdfId)->update(['ap_status' => 1]);

        $this->get(route('pdf.approval.v2.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertSee('Artwork Approved')
            ->assertDontSee('data-proof-form="approve"', false)
            ->assertDontSee('data-proof-form="changes"', false);
    }

    public function test_arbitrary_source_file_redirect_is_rejected(): void
    {
        $this->get(route('pdf.approval.v2.file', [
            'serial' => $this->serial,
            'link' => 'unrelated/private-file.ai',
            'sName' => 'imp',
        ]))->assertNotFound();
    }
}
