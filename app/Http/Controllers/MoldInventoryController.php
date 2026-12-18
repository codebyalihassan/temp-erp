<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Mold;
use App\InventoryStock;
use App\InventoryTransaction;
use App\Models\Customer;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Exception;

class MoldInventoryController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    private function isAdmin()
    {
        return checkUserRoles("admin","developer");
    }

    private function canSales()
    {
        return checkUserRoles("admin","developer","sales");
    }

    private function canProduction()
    {
        return checkUserRoles("admin","developer","logistics");
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $threshold = (int) setting('admin.mold_inventory_low_stock_limit', 50);

        $totalTypes = Mold::count();
        $totalOnHand = InventoryStock::sum('on_hand_quantity');
        $totalReserved = InventoryStock::sum('reserved_quantity');
        $totalAvailable = InventoryStock::sum('available_quantity');

        $lowStockMolds = InventoryStock::with('mold')
            ->where('available_quantity', '<', $threshold)
            ->get();

        $molds = Mold::where('status', 'active')->orderBy('ct_size')->get();

        $customerIds = InventoryTransaction::whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id');

        $customers = Customer::whereIn('id', $customerIds)
            ->select('id', 'company_name')
            ->orderBy('company_name')
            ->get();

        return view('vendor.voyager.inventory.index', compact(
            'totalTypes',
            'totalOnHand',
            'totalReserved',
            'totalAvailable',
            'lowStockMolds',
            'threshold',
            'molds',
            'customers'
        ));
    }

    public function getMolds(Request $request)
    {
        $query = Mold::with('stock');

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('ct_size', 'like', "%{$search}%")
                  ->orWhere('mm', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $molds = $query->orderBy('ct_size')->orderBy('mm')->get();
        return response()->json($molds);
    }

    public function store(Request $request)
    {
        if (!$this->isAdmin()) {
            return response()->json(['error' => 'Unauthorized. Admin role required.'], 403);
        }

        $request->validate([
            'ct_size' => 'required|integer|min:1|max:100',
            'mm' => [
                'required',
                'integer',
                'min:1',
                'max:100',
                Rule::unique('molds')->where(function ($query) use ($request) {
                    return $query->where('ct_size', $request->ct_size);
                }),
            ],
            'description' => 'nullable',
            'initial_on_hand' => 'required|integer|min:0'
        ]);
        
        // dd($request->all());
        try {
            $mold = DB::transaction(function () use ($request) {
                $mold = new Mold();
                $mold->ct_size = $request->ct_size;
                $mold->mm = $request->mm;
                $mold->description = $request->description;
                $mold->status = 'active';
                $mold->save();

                $inventory = new InventoryStock();
                $inventory->mold_id = $mold->id;
                $inventory->on_hand_quantity = $request->initial_on_hand;
                $inventory->reserved_quantity = 0;
                $inventory->available_quantity = $request->initial_on_hand;
                $inventory->save();

                $transaction = new InventoryTransaction();
                $transaction->transaction_date = now();
                $transaction->mold_id = $mold->id;
                $transaction->transaction_type = 'stock_in';
                $transaction->reference_number = 'INITIAL-STOCK';
                $transaction->quantity = $request->initial_on_hand;
                $transaction->balance_before = 0;
                $transaction->balance_after = $request->initial_on_hand;
                $transaction->user_id = Auth::id();
                $transaction->remarks = 'Mold creation initial stock setup.';
                $transaction->save();

                return $mold;
            });

            return response()->json(['success' => true, 'message' => 'Mold created successfully.', 'data' => $mold]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            return response()->json(['error' => 'Unauthorized. Admin role required.'], 403);
        }

        $mold = Mold::findOrFail($id);

        $request->validate([
            'ct_size' => 'required|integer|min:1|max:100',
            'mm' => [
                'required',
                'integer',
                'min:1',
                'max:100',
                Rule::unique('molds')->where(function ($query) use ($request) {
                    return $query->where('ct_size', $request->ct_size);
                })->ignore($id),
            ],
            'description' => 'nullable',
            'status' => 'required|in:active,inactive'
        ]);

        try {
            $mold->ct_size = $request->ct_size;
            $mold->mm = $request->mm;
            $mold->description = $request->description;
            $mold->status = $request->status;
            $mold->save();
            return response()->json(['success' => true, 'message' => 'Mold updated successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function destroy($id)
    {
        if (!checkUserRoles("developer")) {
            return response()->json(['error' => 'Unauthorized. Developer role required.'], 403);
        }

        try {
            $mold = Mold::findOrFail($id);
            $mold->delete();
            return response()->json(['success' => true, 'message' => 'Mold deleted successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function adjustStock(Request $request)
    {
        if (!$this->isAdmin()) {
            return response()->json(['error' => 'Unauthorized. Admin role required.'], 403);
        }

        $request->validate([
            'mold_id' => 'required|exists:molds,id',
            'new_on_hand' => 'required|integer|min:0',
            'remarks' => 'nullable|string'
        ]);

        try {
            $stock = $this->inventoryService->adjustStock(
                $request->mold_id,
                $request->new_on_hand,
                Auth::id(),
                $request->remarks
            );
            return response()->json(['success' => true, 'message' => 'Stock adjusted successfully.', 'data' => $stock]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getLedger(Request $request)
    {
        $query = InventoryTransaction::with(['mold', 'user', 'customer:id,company_name']);

        if ($request->filled('mold_id')) {
            $query->where('mold_id', $request->mold_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        $customerUsageTotal = null;
        if ($request->filled('customer_id')) {
            $customerUsageTotal = (int) InventoryTransaction::where('customer_id', $request->customer_id)
                ->where('transaction_type', 'consumption')
                ->sum(DB::raw('ABS(quantity)'));
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->get();

        return response()->json([
            'data' => $transactions,
            'customer_usage_total' => $customerUsageTotal,
        ]);
    }

    public function export(Request $request)
    {
        $type = $request->get('report_type', 'inventory');
        $format = $request->get('format', 'csv');

        if ($type === 'inventory') {
            $query = InventoryStock::with('mold');
            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->whereHas('mold', function ($q) use ($search) {
                    $q->where('ct_size', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            $data = $query->get();
            $headers = ['Mold', 'On Hand', 'Reserved', 'Available', 'Last Updated'];
            $map = function ($item) {
                return [
                    $item->mold->mold_name,
                    $item->on_hand_quantity,
                    $item->reserved_quantity,
                    $item->available_quantity,
                    $item->updated_at->toDateTimeString()
                ];
            };
            $title = 'Inventory_Report';
        } elseif ($type === 'reservation') {
            $data = InventoryTransaction::with(['mold'])
                ->where('transaction_type', 'reservation')
                ->get();
            $headers = ['Reference Query ID', 'Query Detail ID', 'Mold Code', 'Mold Name', 'Reserved Quantity', 'Date'];
            $map = function ($item) {
                return [
                    $item->query_id,
                    $item->query_detail_id,
                    $item->mold->mold_code,
                    $item->mold->mold_name,
                    $item->quantity,
                    $item->transaction_date
                ];
            };
            $title = 'Reservation_Report';
        } else {
            $data = InventoryTransaction::with(['mold'])
                ->where('transaction_type', 'consumption')
                ->get();
            $headers = ['Reference Number', 'Mold Code', 'Mold Name', 'Consumed Quantity', 'Date'];
            $map = function ($item) {
                return [
                    $item->reference_number,
                    $item->mold->mold_code,
                    $item->mold->mold_name,
                    abs($item->quantity),
                    $item->transaction_date
                ];
            };
            $title = 'Consumption_Report';
        }

        if ($format === 'pdf') {
            $html = '<h2>' . str_replace('_', ' ', $title) . '</h2>';
            $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse; width:100%;">';
            $html .= '<thead><tr>';
            foreach ($headers as $header) {
                $html .= '<th>' . $header . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($data as $item) {
                $html .= '<tr>';
                $row = $map($item);
                foreach ($row as $val) {
                    $html .= '<td>' . htmlspecialchars((string)$val) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';

            $pdf = \PDF::loadHTML($html);
            return $pdf->download($title . '_' . date('Ymd_His') . '.pdf');
        } else {
            $filename = $title . '_' . date('Ymd_His') . '.csv';
            $callback = function () use ($data, $headers, $map) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $headers);
                foreach ($data as $item) {
                    fputcsv($file, $map($item));
                }
                fclose($file);
            };

            return response()->stream($callback, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }
    }
}
