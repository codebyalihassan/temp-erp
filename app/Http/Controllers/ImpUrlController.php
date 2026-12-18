<?php

namespace App\Http\Controllers;

use App\ImpUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ImpUrlController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $impUrls = ImpUrl::orderBy('sort_order', 'asc')->get();
        return view('vendor.voyager.imp-urls.browse', compact('impUrls'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $maxSortOrder = ImpUrl::max('sort_order') ?? 0;
        return view('vendor.voyager.imp-urls.create-edit', ['maxSortOrder' => $maxSortOrder]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|url|max:255',
        ]);

        try {
            $maxSortOrder = ImpUrl::max('sort_order') ?? 0;
            
            $impUrl = new ImpUrl();
            $impUrl->name = $request->name;
            $impUrl->sort_order = $maxSortOrder + 1;
            $impUrl->save();

            return redirect('admin/imp-urls')->with(['message' => 'Created Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        // Only admin can edit
        if (!checkUserRoles('admin')) {
            return redirect('admin/imp-urls')->with(['message' => 'You do not have permission to edit records. Only administrators can edit.', 'alert-type' => 'error']);
        }
        
        $impUrl = ImpUrl::findOrFail($id);
        return view('vendor.voyager.imp-urls.create-edit', compact('impUrl'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Only admin can update
        if (!checkUserRoles('admin')) {
            return redirect('admin/imp-urls')->with(['message' => 'You do not have permission to update records. Only administrators can update.', 'alert-type' => 'error']);
        }
        
        $request->validate([
            'name' => 'required|url|max:255',
        ]);

        try {
            $impUrl = ImpUrl::findOrFail($id);
            $impUrl->name = $request->name;
            $impUrl->save();

            return redirect('admin/imp-urls')->with(['message' => 'Updated Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Only admin can delete
        if (!checkUserRoles('admin')) {
            return redirect('admin/imp-urls')->with(['message' => 'You do not have permission to delete records. Only administrators can delete.', 'alert-type' => 'error']);
        }
        
        try {
            $impUrl = ImpUrl::findOrFail($id);
            $deletedSortOrder = $impUrl->sort_order;
            
            // Delete the record
            $impUrl->delete();
            
            // Reorder remaining records
            ImpUrl::where('sort_order', '>', $deletedSortOrder)
                ->decrement('sort_order');

            return redirect('admin/imp-urls')->with(['message' => 'Deleted Successfully', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    /**
     * Update sort order after drag and drop
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function updateSortOrder(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:imp_urls,id',
            'items.*.sort_order' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();
            
            foreach ($request->items as $item) {
                ImpUrl::where('id', $item['id'])
                    ->update(['sort_order' => $item['sort_order']]);
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Sort order updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}

