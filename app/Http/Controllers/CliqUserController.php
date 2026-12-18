<?php

namespace App\Http\Controllers;

use App\Models\CliqUser;
use App\Services\Zoho\ZohoCliqUserService;
use Illuminate\Http\Request;

class CliqUserController extends Controller
{
    public function index()
    {
        if (!checkUserRoles('admin', 'developer')) {
            abort(403, 'You are not authorized to view this page.');
        }

        $totalCount = CliqUser::count();
        $linkedCount = CliqUser::whereNotNull('user_id')->count();

        return view('vendor.voyager.cliq-users.browse', compact('totalCount', 'linkedCount'));
    }

    public function show(Request $request,$id)
    {
        if (!checkUserRoles('admin', 'developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $search = trim((string) $request->get('search', ''));
        $filter = (string) $request->get('filter', 'all');

        $query = CliqUser::with('user:id,name,email')
            ->orderBy('display_name')
            ->orderBy('email_id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('email_id', 'like', '%' . $search . '%')
                    ->orWhere('display_name', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('cliq_user_id', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($filter === 'linked') {
            $query->whereNotNull('user_id');
        } elseif ($filter === 'unlinked') {
            $query->whereNull('user_id');
        }

        $cliqUsers = $query->get();

        $html = '';
        if ($cliqUsers->isEmpty()) {
            $html = '<tr><td colspan="9" class="text-center" style="padding: 20px;">No Cliq users found. Click <strong>Sync Cliq Users</strong> to import from Zoho Cliq.</td></tr>';
        } else {
            foreach ($cliqUsers as $cliqUser) {
                $linkedBadge = $cliqUser->user_id
                    ? '<span class="badge badge-success">Linked</span>'
                    : '<span class="badge badge-warning">Unlinked</span>';

                $erpUserCell = $cliqUser->user
                    ? '<div><strong>' . e($cliqUser->user->name) . '</strong><br><small>' . e($cliqUser->user->email) . '</small></div>'
                    : '<span class="text-muted">No ERP user match</span>';

                $html .= '<tr>';
                $html .= '<td>' . e($cliqUser->id) . '</td>';
                $html .= '<td>' . e($cliqUser->display_name ?: '-') . '</td>';
                $html .= '<td>' . e($cliqUser->name ?: '-') . '</td>';
                $html .= '<td><a href="mailto:' . e($cliqUser->email_id) . '">' . e($cliqUser->email_id) . '</a></td>';
                $html .= '<td>' . e($cliqUser->cliq_user_id ?: '-') . '</td>';
                $html .= '<td>' . e($cliqUser->user_type ?: '-') . '</td>';
                $html .= '<td>' . $linkedBadge . '</td>';
                $html .= '<td>' . $erpUserCell . '</td>';
                $html .= '<td>' . ($cliqUser->last_synced_at ? $cliqUser->last_synced_at->format('Y-m-d H:i') : '-') . '</td>';
                $html .= '</tr>';
            }
        }

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'counts' => [
                'all' => CliqUser::count(),
                'linked' => CliqUser::whereNotNull('user_id')->count(),
                'unlinked' => CliqUser::whereNull('user_id')->count(),
            ],
        ]);
    }

    public function store(ZohoCliqUserService $cliqUserService)
    {
        if (!checkUserRoles('admin', 'developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $result = $cliqUserService->syncUsers();

        if (($result['status'] ?? '') !== 'success') {
            return response()->json($result, 502);
        }

        return response()->json($result);
    }
}
