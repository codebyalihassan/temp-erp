<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-only page to toggle other users' settings.
 * The authenticated admin can NEVER change their own settings here.
 */
class UserSettingsController extends Controller
{
    /** Boolean columns admins may toggle on other users. */
    protected array $toggleable = [
        'holy_screen' => 'Holy Screen',
        'allow_password_login' => 'Password Login',
        'login_without_location' => 'Login Without Location',
        'is_active' => 'Active',
        'show_query_dimensions' => 'Show Query Dimensions',
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->ensureAdmin();
            return $next($request);
        });
    }

    protected function ensureAdmin(): void
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'hasRole') || !$user->hasRole('admin')) {
            abort(403, 'Only admin can manage user settings.');
        }
    }

    public function index(Request $request)
    {
        $authId = (int) auth()->id();

        $columns = ['id', 'name', 'email'];
        foreach (array_keys($this->toggleable) as $col) {
            if (Schema::hasColumn('users', $col) && !in_array($col, $columns, true)) {
                $columns[] = $col;
            }
        }

        // Include inactive users so admins can re-enable them.
        // Full list for client-side DataTables search/sort/paging.
        $users = User::query()
            ->withoutGlobalScope(\App\Models\ActiveScope::class)
            ->select($columns)
            ->orderBy('name')
            ->get();

        $availableSettings = [];
        foreach ($this->toggleable as $field => $label) {
            if (Schema::hasColumn('users', $field)) {
                $availableSettings[$field] = $label;
            }
        }

        return view('vendor.voyager.user-settings.browse', [
            'users' => $users,
            'availableSettings' => $availableSettings,
            'authId' => $authId,
        ]);
    }

    public function toggle(Request $request)
    {
        $this->ensureAdmin();

        $authId = (int) auth()->id();
        $userId = (int) $request->input('user_id', 0);
        $field = trim((string) $request->input('field', ''));

        if ($userId <= 0) {
            return $this->backWithError('User not found.');
        }

        // Hard rule: admin cannot change their own settings on this page.
        if ($userId === $authId) {
            return $this->backWithError('You cannot change your own settings here. Ask another admin.');
        }

        if ($field === '' || !isset($this->toggleable[$field])) {
            return $this->backWithError('Invalid setting field.');
        }

        if (!Schema::hasColumn('users', $field)) {
            return $this->backWithError("Column {$field} not found. Run the SQL/migration first.");
        }

        $user = User::query()
            ->withoutGlobalScope(\App\Models\ActiveScope::class)
            ->find($userId);
        if (!$user) {
            return $this->backWithError('User not found.');
        }

        // Extra safety: never allow toggling settings on yourself via spoofed id.
        if ((int) $user->id === $authId) {
            return $this->backWithError('You cannot change your own settings here.');
        }

        $current = (int) ($user->{$field} ?? 0);
        $user->{$field} = $current ? 0 : 1;
        $user->save();

        $label = $this->toggleable[$field];
        $status = $user->{$field} ? 'enabled' : 'disabled';

        return redirect()
            ->route('admin.user-settings')
            ->with([
                'message' => "{$label} {$status} for {$user->email}.",
                'alert-type' => 'success',
            ]);
    }

    protected function backWithError(string $message)
    {
        return redirect()
            ->route('admin.user-settings')
            ->with(['message' => $message, 'alert-type' => 'error']);
    }
}
