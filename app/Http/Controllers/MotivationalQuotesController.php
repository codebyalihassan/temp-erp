<?php

namespace App\Http\Controllers;

use App\Models\MotivationalQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MotivationalQuotesController extends Controller
{
    /**
     * Display a listing of motivational quotes
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $tabs = ['IT', 'Sales', 'Design', 'Accounts', 'Logistics'];
        return view('vendor.voyager.motivational-quotes.browse', compact('tabs'));
    }

    /**
     * Get table data for AJAX request
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTableData(Request $request)
    {
        $tab = $request->get('tab', 'IT');
        
        // Validate department
        $validDepartments = ['IT', 'Sales', 'Design', 'Accounts', 'Logistics'];
        if (!in_array($tab, $validDepartments)) {
            $tab = 'IT';
        }

        // Get all quotes for the selected department
        $quotes = MotivationalQuote::where('department', $tab)
            ->orderBy('day', 'asc')
            ->get();

        // Calculate counts for all departments
        $counts = [];
        foreach ($validDepartments as $dept) {
            $counts[$dept] = MotivationalQuote::where('department', $dept)->count();
        }

        // Generate HTML for table rows
        $html = '';
        if ($quotes->isEmpty()) {
            $html = '<tr><td colspan="6" class="text-center" style="padding: 20px;">No quotes found for ' . $tab . ' department.</td></tr>';
        } else {
            foreach ($quotes as $quote) {
                $statusBadge = $quote->is_active 
                    ? '<span class="badge badge-success">Active</span>' 
                    : '<span class="badge badge-secondary">Inactive</span>';
                
                $toggleStatus = $quote->is_active ? 0 : 1;
                $toggleText = $quote->is_active ? 'Deactivate' : 'Activate';
                $toggleClass = $quote->is_active ? 'btn-warning' : 'btn-success';
                
                $html .= '<tr data-quote-id="' . $quote->id . '">';
                $html .= '<td>' . $quote->id . '</td>';
                $html .= '<td style="max-width: 400px; word-wrap: break-word;">' . htmlspecialchars($quote->quote) . '</td>';
                $html .= '<td>' . $quote->day . '</td>';
                $html .= '<td>' . $statusBadge . '</td>';
                $html .= '<td style="white-space: nowrap;">';
                $html .= '<button type="button" class="btn btn-sm ' . $toggleClass . ' toggle-quote-status" ';
                $html .= 'data-id="' . $quote->id . '" data-status="' . $toggleStatus . '" ';
                $html .= 'title="' . $toggleText . '">';
                $html .= '<i class="voyager-' . ($quote->is_active ? 'lock' : 'unlock') . '"></i> ' . $toggleText;
                $html .= '</button> ';
                $html .= '<button type="button" class="btn btn-sm btn-info edit-quote" ';
                $html .= 'data-id="' . $quote->id . '" ';
                $html .= 'data-quote="' . htmlspecialchars($quote->quote, ENT_QUOTES) . '" ';
                $html .= 'data-department="' . $quote->department . '" ';
                $html .= 'data-day="' . $quote->day . '" ';
                $html .= 'title="Edit Quote">';
                $html .= '<i class="voyager-edit"></i> Edit';
                $html .= '</button> ';
                $html .= '</td>';
                $html .= '</tr>';
            }
        }

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'counts' => $counts
        ]);
    }

    /**
     * Toggle quote status (active/inactive)
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleStatus(Request $request, $id)
    {
        try {
            $quote = MotivationalQuote::findOrFail($id);
            $quote->is_active = $request->status;
            $quote->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Quote status updated successfully.',
                'is_active' => $quote->is_active
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update quote status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update quote
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'quote' => 'required|string|max:1000',
            'day' => 'required|integer',
            'department' => 'required|in:IT,Sales,Design,Accounts,Logistics',
        ]);

        try {
            $quote = MotivationalQuote::findOrFail($id);
            
            // Check if date change would create duplicate
            if ($quote->day != $request->day) {
                $existing = MotivationalQuote::where('department', $request->department)
                    ->where('day', $request->day)
                    ->where('id', '!=', $id)
                    ->first();
                
                if ($existing) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'A quote already exists for this department and day.'
                    ], 422);
                }
            }

            $quote->quote = $request->quote;
            $quote->day = $request->day;
            
            // Only update department if it's different
            if ($quote->department != $request->department) {
                // Check for duplicate in new department
                $existing = MotivationalQuote::where('department', $request->department)
                    ->where('day', $quote->day)
                    ->where('id', '!=', $id)
                    ->first();
                
                if ($existing) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'A quote already exists for the new department on this day.'
                    ], 422);
                }
                
                $quote->department = $request->department;
            }
            
            $quote->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Quote updated successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update quote: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change department of a quote
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function changeDepartment(Request $request, $id)
    {
        $request->validate([
            'department' => 'required|in:IT,Sales,Design,Accounts,Logistics',
        ]);

        try {
            $quote = MotivationalQuote::findOrFail($id);
            
            // Check if quote with same date exists in new department
            $existing = MotivationalQuote::where('department', $request->department)
                ->where('day', $quote->day)
                ->where('id', '!=', $id)
                ->first();
            
            if ($existing) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'A quote already exists for ' . $request->department . ' department on ' . $quote->day . '.'
                ], 422);
            }

            $oldDepartment = $quote->department;
            $quote->department = $request->department;
            $quote->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Quote moved from ' . $oldDepartment . ' to ' . $request->department . ' successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to change department: ' . $e->getMessage()
            ], 500);
        }
    }
}

