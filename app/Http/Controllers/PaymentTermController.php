<?php

namespace App\Http\Controllers;

use App\PaymentTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentTermController extends Controller
{
    public function index()
    {
        // Backfill legacy rows (IDs 1–5 etc.) that still have null schedule columns
        PaymentTerm::applyLegacySchedulesToExistingRows();

        $paymentTerms = PaymentTerm::orderBy('id')->paginate(50);

        return view('vendor.voyager.payment-terms.browse', compact('paymentTerms'));
    }

    public function create()
    {
        return view('vendor.voyager.payment-terms.create-edit', [
            'paymentTerm' => null,
            'view' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validator = $this->makeValidator($request);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        $data = $this->normalizedData($request);
        PaymentTerm::create($data);

        return redirect()
            ->to(url('admin/payment-terms'))
            ->with('success', 'Payment term created successfully.');
    }

    public function show($id)
    {
        $paymentTerm = $this->findWithLegacySchedule($id);

        return view('vendor.voyager.payment-terms.create-edit', [
            'paymentTerm' => $paymentTerm,
            'view' => 1,
        ]);
    }

    public function edit($id)
    {
        $paymentTerm = $this->findWithLegacySchedule($id);

        return view('vendor.voyager.payment-terms.create-edit', [
            'paymentTerm' => $paymentTerm,
            'view' => null,
        ]);
    }

    private function findWithLegacySchedule($id): PaymentTerm
    {
        $paymentTerm = PaymentTerm::findOrFail($id);
        if ($paymentTerm->scheduleColumnsUnset()) {
            $paymentTerm->fill(PaymentTerm::scheduleFromLegacy($paymentTerm));
            if ($paymentTerm->isDirty()) {
                $paymentTerm->save();
            }
        }

        return $paymentTerm;
    }

    public function update(Request $request, $id)
    {
        $paymentTerm = PaymentTerm::findOrFail($id);

        $validator = $this->makeValidator($request);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        $paymentTerm->update($this->normalizedData($request));

        return redirect()
            ->to(url('admin/payment-terms'))
            ->with('success', 'Payment term updated successfully.');
    }

    public function destroy($id)
    {
        $paymentTerm = PaymentTerm::findOrFail($id);

        // Protect legacy IDs that existing customers may already use
        if (in_array((int) $paymentTerm->id, [1, 2, 3, 4], true)) {
            return redirect()
                ->back()
                ->with([
                    'message' => 'Default payment terms (No/Partial/Half/Full) cannot be deleted.',
                    'alert-type' => 'error',
                ]);
        }

        $paymentTerm->delete();

        return redirect()
            ->to(url('admin/payment-terms'))
            ->with('success', 'Payment term deleted successfully.');
    }

    private function makeValidator(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'customer_display_name' => 'nullable|string|max:255',
            'due_days' => 'nullable|integer|min:0|max:365',
            'payment_type' => 'required|in:full,partial,cod,credit,split,half,no_payment,deposit_credit',
            'percent_required' => 'nullable|numeric|min:0|max:100',
            'before_production_percent' => 'nullable|numeric|min:0|max:100',
            'before_production_any' => 'nullable',
            'before_shipment_percent' => 'nullable|numeric|min:0|max:100',
            'after_ship_credit_days' => 'nullable|integer|min:0|max:365',
            'after_delivered' => 'nullable',
            'deliver_days' => 'nullable|integer|min:0|max:365',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return $validator;
    }

    private function normalizedData(Request $request): array
    {
        $paymentType = $request->input('payment_type');
        $prodPct = $request->filled('before_production_percent')
            ? (float) $request->input('before_production_percent')
            : 0;
        $shipPct = $request->filled('before_shipment_percent')
            ? (float) $request->input('before_shipment_percent')
            : 0;
        $prodAny = $request->boolean('before_production_any');
        $afterDelivered = $request->boolean('after_delivered');
        $dueDays = $request->filled('due_days') ? (int) $request->input('due_days') : null;
        $afterShip = $request->filled('after_ship_credit_days')
            ? (int) $request->input('after_ship_credit_days')
            : null;
        $deliverDays = $request->filled('deliver_days') ? (int) $request->input('deliver_days') : null;

        if ($afterShip === null && $dueDays && !$afterDelivered) {
            $afterShip = $dueDays;
        }
        if ($afterShip !== null && $afterShip <= 0) {
            $afterShip = null;
        }

        $percent = $prodPct > 0 ? $prodPct : null;
        if ($paymentType === PaymentTerm::TYPE_FULL && ($percent === null || $percent === '')) {
            $percent = 100;
        }

        $data = [
            'name' => trim((string) $request->input('name')),
            'due_days' => $dueDays,
            'payment_type' => $paymentType,
            'percent_required' => $percent,
            'before_production_percent' => $prodPct,
            'before_production_any' => $prodAny,
            'before_shipment_percent' => $shipPct,
            'after_ship_credit_days' => $afterShip,
            'after_delivered' => $afterDelivered,
            'deliver_days' => $deliverDays,
            'status' => $request->has('status') ? (int) $request->input('status') : 1,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('payment_terms', 'customer_display_name')) {
            $data['customer_display_name'] = $request->filled('customer_display_name')
                ? trim((string) $request->input('customer_display_name'))
                : null;
        }

        return $data;
    }
}
