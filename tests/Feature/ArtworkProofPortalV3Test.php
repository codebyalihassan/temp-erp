<?php

namespace Tests\Feature;

use App\LogsPdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArtworkProofPortalV3Test extends TestCase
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
        $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]))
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
        $this->get('/pdf/approve-v3/NOT-A-REAL-PROOF')
            ->assertNotFound()
            ->assertSee('Artwork unavailable')
            ->assertDontSee('Exception');
    }

    public function test_approval_requires_identity_and_acknowledgements(): void
    {
        $this->postJson(route('pdf.approval.v3.approve', ['serial' => $this->serial]), [])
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

        $this->postJson(route('pdf.approval.v3.approve', ['serial' => $this->serial]), $payload)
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

        $this->postJson(route('pdf.approval.v3.approve', ['serial' => $this->serial]), $payload)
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

        $this->postJson(route('pdf.approval.v3.request-changes', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => false]);

        $this->assertDatabaseHas('pdfs', ['id' => $this->pdfId, 'status' => 3, 'ap_status' => 0]);
        $this->assertDatabaseHas('logs_pdfs', [
            'pdf_id' => $this->pdfId,
            'status' => 'revision',
            'request_category' => 'position',
            'description' => 'Please move the logo slightly to the right.',
        ]);

        $this->postJson(route('pdf.approval.v3.request-changes', ['serial' => $this->serial]), $payload)
            ->assertOk()
            ->assertJson(['status' => 'success', 'already_processed' => true]);

        $this->assertSame(1, LogsPdf::where('pdf_id', $this->pdfId)->where('status', 'revision')->count());
    }

    public function test_approved_proof_disables_customer_actions_after_refresh(): void
    {
        DB::table('pdfs')->where('id', $this->pdfId)->update(['ap_status' => 1]);

        $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertSee('Artwork Approved')
            ->assertDontSee('data-proof-form="approve"', false)
            ->assertDontSee('data-proof-form="changes"', false);
    }

    public function test_arbitrary_source_file_redirect_is_rejected(): void
    {
        $this->get(route('pdf.approval.v3.file', [
            'serial' => $this->serial,
            'link' => 'unrelated/private-file.ai',
            'sName' => 'imp',
        ]))->assertNotFound();
    }

    public function test_artwork_frame_is_always_square_and_label_roll_fields_are_conditional(): void
    {
        DB::table('pdfs')->where('id', $this->pdfId)->update([
            'product' => 51,
            'product_type' => 3,
            'direction' => 'Right Side First',
            'core_dia' => 3,
            'no_of_label_per_roll' => 750,
            'maximum_roll_dia' => 12,
        ]);

        $response = $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]));

        $response
            ->assertOk()
            ->assertSee('proof-artboard--flat', false)
            ->assertDontSee('proof-artboard--roll', false)
            ->assertDontSee('data-roll-visual', false)
            ->assertSee('ROLLING DIRECTION')
            ->assertSee('data-selected-direction="Right Side First"', false)
            ->assertSee('Core Dia')
            ->assertSee('No of label per roll')
            ->assertSee('Maximum roll dia');

        $this->assertSame(8, substr_count($response->getContent(), 'data-direction-option'));
        $response->assertSee('direction-option direction-option--selected', false);
    }

    public function test_product_52_and_mylar_invoice_detail_show_their_required_fields(): void
    {
        DB::table('invoice_details')->insert([
            'invoice_id' => DB::table('invoices')->value('id') ?: 1,
            'pdf_id' => $this->pdfId,
            'type' => 2,
            'status' => 1,
            'json' => json_encode(['thickness_micro' => '90']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pdfs')->where('id', $this->pdfId)->update([
            'product' => 52,
            'product_type' => null,
            'outer_diameter' => '15 in',
            'core_diameter' => '3 in',
            'ups_on_roll' => 4,
            'eye_mark' => 'left_side',
            'direction' => 'Right Side First',
            'roll_direction' => 'Head First',
            'thickness_micron' => null,
        ]);

        $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertSee('Outer Diameter')
            ->assertSee('Core Diameter')
            ->assertSee('Ups on Roll')
            ->assertSee('Eye Mark')
            ->assertSee('Left Side')
            ->assertSee('Roll Direction')
            ->assertSee('Head First')
            ->assertSee('data-selected-direction="Head First"', false)
            ->assertSee('Microns')
            ->assertSee('90 microns')
            ->assertDontSee('production-check', false)
            ->assertDontSee('ARTWORK GUIDE');
    }

    public function test_malformed_mylar_snapshot_is_safe_and_non_mylar_does_not_show_microns(): void
    {
        DB::table('invoice_details')->insert([
            'invoice_id' => DB::table('invoices')->value('id') ?: 1,
            'pdf_id' => $this->pdfId,
            'type' => 2,
            'status' => 1,
            'json' => '{invalid-json',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertSee('Microns')
            ->assertSee('Not provided');

        DB::table('invoice_details')->where('pdf_id', $this->pdfId)->update(['type' => 3]);
        DB::table('pdfs')->where('id', $this->pdfId)->update(['thickness_micron' => 120]);

        $this->get(route('pdf.approval.v3.show', ['serial' => $this->serial]))
            ->assertOk()
            ->assertDontSee('Microns')
            ->assertDontSee('120 microns');
    }
}
