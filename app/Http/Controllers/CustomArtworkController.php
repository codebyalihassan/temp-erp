<?php

namespace App\Http\Controllers;

use App\Pdf;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CustomArtworkController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('custom-artwork.index');
    }

    /**
     * Get artworks for DataTable with AJAX
     */
    public function getArtworks(Request $request)
    {
        $query = Pdf::with(['customer:id,company_name', 'designer:id,name'])
            ->select('id', 'name', 'status', 'created_at', 'file', 'customer_id', 'designer_name');

        // Search functionality
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $query->where(function($q) use ($searchValue) {
                $q->where('name', 'LIKE', "%{$searchValue}%")
                  ->orWhere('status', 'LIKE', "%{$searchValue}%")
                  ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                      $customerQuery->where('company_name', 'LIKE', "%{$searchValue}%");
                  })
                  ->orWhereHas('designer', function($designerQuery) use ($searchValue) {
                      $designerQuery->where('name', 'LIKE', "%{$searchValue}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Date range filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
        }

        // Column sorting
        $columns = ['id', 'name', 'status', 'created_at'];
        if ($request->filled('order.0.column') && isset($columns[$request->input('order.0.column')])) {
            $column = $columns[$request->input('order.0.column')];
            $direction = $request->input('order.0.dir', 'asc');
            $query->orderBy($column, $direction);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // Get total records before pagination
        $totalRecords = $query->count();
        
        // Apply search and filters for filtered count
        $filteredQuery = Pdf::with(['customer:id,company_name', 'designer:id,name'])
            ->select('id', 'name', 'status', 'created_at', 'file', 'customer_id', 'designer_name');

        // Apply search
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $filteredQuery->where(function($q) use ($searchValue) {
                $q->where('name', 'LIKE', "%{$searchValue}%")
                  ->orWhere('status', 'LIKE', "%{$searchValue}%")
                  ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                      $customerQuery->where('company_name', 'LIKE', "%{$searchValue}%");
                  })
                  ->orWhereHas('designer', function($designerQuery) use ($searchValue) {
                      $designerQuery->where('name', 'LIKE', "%{$searchValue}%");
                  });
            });
        }

        // Apply status filter
        if ($request->filled('status') && $request->status !== 'all') {
            $filteredQuery->where('status', $request->status);
        }

        // Apply date range filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $filteredQuery->whereBetween('created_at', [$request->start_date, $request->end_date]);
        }

        $filteredRecords = $filteredQuery->count();

        // Pagination
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $query->skip($start)->take($length);

        $artworks = $query->get();

        $data = [];
        foreach ($artworks as $artwork) {
            $data[] = [
                'id' => $artwork->id,
                'name' => $artwork->name,
                'status' => $artwork->status_badge,
                'created_at' => $artwork->created_at_formatted,
                'customer' => $artwork->customer ? $artwork->customer->company_name : 'N/A',
                'designer' => $artwork->designer ? $artwork->designer->name : 'N/A',
                'file' => $artwork->file,
                'actions' => $this->getActionButtons($artwork)
            ];
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data
        ]);
    }

    /**
     * Get action buttons HTML
     */
    private function getActionButtons($artwork)
    {
        $buttons = '<div class="btn-group" role="group">';
        
        // Delete button
        $buttons .= '<button type="button" class="btn btn-sm btn-danger delete-btn" data-id="' . $artwork->id . '" title="Delete"><i class="fas fa-trash"></i></button>';
        
        
        $buttons .= '</div>';
        
        return $buttons;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = Customer::where('status_active', 1)->get(['id', 'company_name']);
        $designers = User::whereHas('roles', function($q) {
            $q->where('name', 'Designer');
        })->get(['id', 'name']);
        
        $statuses = [
            'pending' => 'Pending',
            'active' => 'Active',
            'hold' => 'On Hold',
            'complete' => 'Complete',
            'cancelled' => 'Cancelled'
        ];

        return view('custom-artwork.create', compact('customers', 'designers', 'statuses'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'status' => 'required|in:pending,active,hold,complete,cancelled',
            'customer_id' => 'required|exists:customers,id',
            'designer_name' => 'nullable|exists:users,id',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,ai,psd,eps|max:10240',
            'dimensions' => 'nullable|array',
            'dimensions.width' => 'nullable|numeric|min:0',
            'dimensions.height' => 'nullable|numeric|min:0',
            'dimensions.unit' => 'nullable|in:mm,cm,inch'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $artwork = new Pdf();
            $artwork->name = $request->name;
            $artwork->status = $request->status;
            $artwork->customer_id = $request->customer_id;
            $artwork->designer_name = $request->designer_name;
            $artwork->description = $request->description;
            $artwork->dimensions = $request->dimensions;

            // Handle file upload
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . '_' . Str::slug($request->name) . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('artworks', $fileName, 'public');
                
                $artwork->file = $filePath;
                $artwork->file_size = $file->getSize();
                $artwork->file_type = $file->getClientOriginalExtension();
            }

            $artwork->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Artwork created successfully',
                'redirect' => route('custom-artwork.index')
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create artwork: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $artwork = Pdf::with(['customer', 'designer', 'designerPdfLogs.designer'])
            ->findOrFail($id);

        return view('custom-artwork.show', compact('artwork'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $artwork = Pdf::findOrFail($id);
        
        $customers = Customer::where('status_active', 1)->get(['id', 'company_name']);
        $designers = User::whereHas('roles', function($q) {
            $q->where('name', 'Designer');
        })->get(['id', 'name']);
        
        $statuses = [
            'pending' => 'Pending',
            'active' => 'Active',
            'hold' => 'On Hold',
            'complete' => 'Complete',
            'cancelled' => 'Cancelled'
        ];

        return view('custom-artwork.edit', compact('artwork', 'customers', 'designers', 'statuses'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $artwork = Pdf::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'status' => 'required|in:pending,active,hold,complete,cancelled',
            'customer_id' => 'required|exists:customers,id',
            'designer_name' => 'nullable|exists:users,id',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,ai,psd,eps|max:10240',
            'dimensions' => 'nullable|array',
            'dimensions.width' => 'nullable|numeric|min:0',
            'dimensions.height' => 'nullable|numeric|min:0',
            'dimensions.unit' => 'nullable|in:mm,cm,inch'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $artwork->name = $request->name;
            $artwork->status = $request->status;
            $artwork->customer_id = $request->customer_id;
            $artwork->designer_name = $request->designer_name;
            $artwork->description = $request->description;
            $artwork->dimensions = $request->dimensions;

            // Handle file upload
            if ($request->hasFile('file')) {
                // Delete old file if exists
                if ($artwork->file && Storage::disk('public')->exists($artwork->file)) {
                    Storage::disk('public')->delete($artwork->file);
                }

                $file = $request->file('file');
                $fileName = time() . '_' . Str::slug($request->name) . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('artworks', $fileName, 'public');
                
                $artwork->file = $filePath;
                $artwork->file_size = $file->getSize();
                $artwork->file_type = $file->getClientOriginalExtension();
            }

            $artwork->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Artwork updated successfully',
                'redirect' => route('custom-artwork.show', $id)
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update artwork: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $artwork = Pdf::findOrFail($id);
        
        try {
            DB::beginTransaction();

            // Delete file if exists
            if ($artwork->file && Storage::disk('public')->exists($artwork->file)) {
                Storage::disk('public')->delete($artwork->file);
            }

            $artwork->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Artwork deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete artwork: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download artwork file
     */
    public function download($id)
    {
        $artwork = Pdf::findOrFail($id);
        
        if (!$artwork->file || !Storage::disk('public')->exists($artwork->file)) {
            abort(404, 'File not found');
        }

        return response()->download(storage_path('app/public/' . $artwork->file), $artwork->name . '.' . $artwork->file_type);
    }

    /**
     * Change artwork status
     */
    public function changeStatus(Request $request, $id)
    {
        $artwork = Pdf::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,active,hold,complete,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $artwork->status = $request->status;
            $artwork->save();

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully',
                'new_status' => $artwork->status
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics for dashboard
     */
    public function getStats()
    {
        $stats = [
            'total' => Pdf::count(),
            'pending' => Pdf::where('status', 'pending')->count(),
            'active' => Pdf::where('status', 'active')->count(),
            'complete' => Pdf::where('status', 'complete')->count(),
            'hold' => Pdf::where('status', 'hold')->count(),
            'cancelled' => Pdf::where('status', 'cancelled')->count(),
            'recent' => Pdf::with('customer')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(['id', 'name', 'status', 'created_at', 'customer_id'])
        ];

        return response()->json($stats);
    }

}
