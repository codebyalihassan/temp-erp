<?php

namespace App\Http\Controllers;

use App\DieBoard;
use App\Models\UsCustomerOrderImg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DieBoardController extends Controller
{
    public function index()
    {
        $dieBoards = DieBoard::with(['dieProducts.orderSubCategory'])
            ->orderByDesc('id')
            ->paginate(50);

        return view('vendor.voyager.die-board.browse', compact('dieBoards'));
    }

    public function create()
    {
        $subCategories = UsCustomerOrderImg::where('type', 2)->orderBy('img_name')->get();

        return view('vendor.voyager.die-board.create-edit', [
            'dieBoard' => null,
            'subCategories' => $subCategories,
            'view' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sheet_length' => 'required|numeric|min:0',
            'sheet_width' => 'required|numeric|min:0',
            'image' => 'required|string|max:8192',
        ]);
        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        try {
            $rows = $this->validatedDieProductRows($request);
        } catch (ValidationException $e) {
            return redirect()->back()->withInput()->withErrors($e->errors());
        }

        DB::transaction(function () use ($request, $rows) {
            $dieBoard = DieBoard::create([
                'name' => $request->input('name'),
                'image' => $request->input('image'),
                'sheet_length' => $request->input('sheet_length'),
                'sheet_width' => $request->input('sheet_width'),
            ]);
            foreach ($rows as $r) {
                $dieBoard->dieProducts()->create($r);
            }
        });

        return redirect()
            ->to(url('admin/die-boards'))
            ->with('success', 'Die board created successfully.');
    }

    public function show($id)
    {
        $dieBoard = DieBoard::with(['dieProducts.orderSubCategory'])->findOrFail($id);
        $subCategories = UsCustomerOrderImg::where('type', 2)->orderBy('img_name')->get();

        return view('vendor.voyager.die-board.create-edit', [
            'dieBoard' => $dieBoard,
            'subCategories' => $subCategories,
            'view' => 1,
        ]);
    }

    public function edit($id)
    {
        $dieBoard = DieBoard::with(['dieProducts.orderSubCategory'])->findOrFail($id);
        $subCategories = UsCustomerOrderImg::where('type', 2)->orderBy('img_name')->get();

        return view('vendor.voyager.die-board.create-edit', [
            'dieBoard' => $dieBoard,
            'subCategories' => $subCategories,
            'view' => null,
        ]);
    }

    public function update(Request $request, $id)
    {
        $dieBoard = DieBoard::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sheet_length' => 'nullable|numeric|min:0',
            'sheet_width' => 'nullable|numeric|min:0',
            'image' => 'nullable|string|max:8192',
            'status' => 'nullable|integer|in:0,1',
        ]);
        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        try {
            $rows = $this->validatedDieProductRows($request);
        } catch (ValidationException $e) {
            return redirect()->back()->withInput()->withErrors($e->errors());
        }

        DB::transaction(function () use ($request, $dieBoard, $rows) {
            $dieBoard->update([
                'name' => $request->input('name'),
                'image' => $request->filled('image') ? $request->input('image') : $dieBoard->image,
                'sheet_length' => $request->input('sheet_length'),
                'sheet_width' => $request->input('sheet_width'),
                'status' => $request->has('status') ? (int) $request->input('status') : $dieBoard->status,
            ]);
            $dieBoard->dieProducts()->delete();
            foreach ($rows as $r) {
                $dieBoard->dieProducts()->create($r);
            }
        });

        return redirect()
            ->to(url('admin/die-boards'))
            ->with('success', 'Die board updated successfully.');
    }

    public function destroy($id)
    {
        $dieBoard = DieBoard::findOrFail($id);
        $dieBoard->delete();

        return redirect()
            ->to(url('admin/die-boards'))
            ->with('success', 'Die board deleted.');
    }

    public function subcategoryLabels($product_id)
    {
        $product = UsCustomerOrderImg::findOrFail((int) $product_id);
        $labels = json_decode((string) ($product->dimension_name ?? '[]'), true);
        if (! is_array($labels)) {
            $labels = [];
        }

        return response()->json([
            'labels' => array_values($labels),
        ]);
    }

    protected function validatedDieProductRows(Request $request): array
    {
        $products = $request->input('products');
        if (! is_array($products) || count($products) < 1) {
            throw ValidationException::withMessages([
                'products' => 'Add at least one product with dimensions and ups.',
            ]);
        }

        $out = [];
        foreach ($products as $i => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    "products.$i" => 'Invalid row.',
                ]);
            }

            $pid = (int) ($row['product_id'] ?? 0);
            $sub = UsCustomerOrderImg::find($pid);
            if (! $sub) {
                throw ValidationException::withMessages([
                    "products.$i.product_id" => 'Select a valid product.',
                ]);
            }

            $labels = json_decode((string) ($sub->dimension_name ?? '[]'), true);
            if (! is_array($labels)) {
                $labels = [];
            }
            if (count($labels) === 0) {
                throw ValidationException::withMessages([
                    "products.$i.product_id" => 'This product has no dimension labels.',
                ]);
            }

            $dims = $row['dimensions'] ?? [];
            if (! is_array($dims)) {
                $dims = [];
            }

            $values = [];
            foreach ($labels as $j => $_label) {
                if (! array_key_exists($j, $dims) || $dims[$j] === '' || $dims[$j] === null) {
                    throw ValidationException::withMessages([
                        "products.$i.dimensions.$j" => 'This field is required.',
                    ]);
                }
                if (! is_numeric($dims[$j])) {
                    throw ValidationException::withMessages([
                        "products.$i.dimensions.$j" => 'Must be a number.',
                    ]);
                }
                $values[] = (string) $dims[$j];
            }

            $ups = (int) ($row['ups'] ?? 0);
            if ($ups < 1) {
                throw ValidationException::withMessages([
                    "products.$i.ups" => 'Ups must be at least 1.',
                ]);
            }

            $out[] = [
                'product_id' => $pid,
                'dimensions' => $values,
                'ups' => $ups,
            ];
        }

        return $out;
    }
}
