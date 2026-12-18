<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserEcomRolePeriod;
use App\Services\EcomSaleRepHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EcomRoleConversionController extends Controller
{
    public function index(Request $request)
    {
        $history = app(EcomSaleRepHistory::class);
        $history->ensureTable();

        $status = $request->input('status', 'active'); // active | all | ended
        $query = UserEcomRolePeriod::query()
            ->with(['user:id,name,email', 'changer:id,name'])
            ->orderByDesc('started_at')
            ->orderByDesc('id');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'ended') {
            $query->whereNotNull('ended_at');
        }

        $periods = $query->get();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $liveEcomIds = $history->liveEcomUserIds();

        return view('vendor.voyager.ecom-role-conversion.browse', compact(
            'periods',
            'users',
            'status',
            'liveEcomIds'
        ));
    }

    public function convert(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'action' => 'required|in:assign,remove',
            'effective_at' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $history = app(EcomSaleRepHistory::class);
        $userId = (int) $validated['user_id'];
        $effectiveAt = !empty($validated['effective_at'])
            ? date('Y-m-d H:i:s', strtotime($validated['effective_at']))
            : date('Y-m-d H:i:s');
        $notes = $validated['notes'] ?? null;
        $changedBy = Auth::id() ? (int) Auth::id() : null;

        if ($validated['action'] === 'assign') {
            $history->assign($userId, $effectiveAt, $notes ?: 'Role converted to e-comm', 'manual', $changedBy);
            $message = 'User marked as e-comm from ' . $effectiveAt;
        } else {
            $closed = $history->remove($userId, $effectiveAt, $notes ?: 'Role converted from e-comm', 'manual', $changedBy);
            $message = $closed
                ? 'User removed from e-comm at ' . $effectiveAt
                : 'No active e-comm period found for this user.';
        }

        return redirect()
            ->route('admin.ecom-role-conversion.index')
            ->with(['message' => $message, 'alert-type' => 'success']);
    }

    public function sync(Request $request)
    {
        $startAt = $request->input('default_start_at')
            ? date('Y-m-d H:i:s', strtotime($request->input('default_start_at')))
            : date('Y-m-01 00:00:00', strtotime('2026-09-01'));

        $result = app(EcomSaleRepHistory::class)->syncFromLiveRoles(
            $startAt,
            Auth::id() ? (int) Auth::id() : null
        );

        $message = sprintf(
            'Synced from live e_com_user: opened %d, closed %d, already open %d (default start %s).',
            $result['opened'],
            $result['closed'],
            $result['already'],
            $startAt
        );

        return redirect()
            ->route('admin.ecom-role-conversion.index')
            ->with(['message' => $message, 'alert-type' => 'success']);
    }
}
