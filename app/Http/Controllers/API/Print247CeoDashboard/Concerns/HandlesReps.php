<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\Models\ActiveScope;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesReps
{
    public function reps(Request $request): JsonResponse
    {
        $query = User::withoutGlobalScope(ActiveScope::class)
            ->with(['role:id,name', 'roles:id,name'])
            ->where(function ($q) {
                $roleNames = ['sales', 'e_com_user', 'usa-sale-agent', 'assistant-sales-manager', 'supervisor'];
                $q->whereHas('role', function ($r) use ($roleNames) {
                    $r->whereIn('name', $roleNames);
                })->orWhereHas('roles', function ($r) use ($roleNames) {
                    $r->whereIn('name', $roleNames);
                });
            });

        if ($request->filled('updated_since')) {
            $since = $this->parseUpdatedSince($request->input('updated_since'));
            if (!$since) {
                return $this->error('invalid_parameter', '`updated_since` must be an ISO 8601 timestamp', 422);
            }
            $query->where('updated_at', '>=', $since->copy()->timezone(config('app.timezone')));
        }

        $sort = $request->input('sort', 'name');
        $this->applySort($query, $sort === 'name' ? 'name' : $sort);

        $result = $this->paginateCollection($query, $request);

        $data = $result['items']->map(function (User $user) {
            // Ecommerce is usually a secondary Voyager role (roles pivot), while primary role stays "sales".
            $roleNames = [];
            if ($user->relationLoaded('role') || method_exists($user, 'role')) {
                $primary = optional($user->role)->name;
                if ($primary) {
                    $roleNames[] = $primary;
                }
            }
            if (method_exists($user, 'roles')) {
                foreach ($user->roles as $role) {
                    if (!empty($role->name)) {
                        $roleNames[] = $role->name;
                    }
                }
            }
            $roleNames = array_values(array_unique($roleNames));

            $department = 'sales';
            if (in_array('e_com_user', $roleNames, true)) {
                $department = 'ecommerce';
            } elseif ($this->rolesIndicateExhibitions($roleNames)) {
                $department = 'exhibitions';
            }

            // Prefer ecommerce / usa tag in team for filtering; else primary role
            $team = null;
            if (in_array('e_com_user', $roleNames, true)) {
                $team = 'e_com_user';
            } elseif (in_array('usa-sale-agent', $roleNames, true)) {
                $team = 'usa-sale-agent';
            } elseif (!empty($roleNames[0])) {
                $team = $roleNames[0];
            }

            return [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) ($user->email ?? ''),
                'zoho_user_id' => $user->zoho_client_id ? (string) $user->zoho_client_id : null,
                'department' => $department,
                'team' => $team,
                'roles' => $roleNames,
                'manager_id' => null,
                'active' => (bool) ($user->is_active ?? true),
                'started_at' => $this->toDateOnly($user->joining ?? null),
            ];
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }

    protected function rolesIndicateExhibitions(array $roleNames): bool
    {
        foreach ($roleNames as $name) {
            if (stripos($name, 'exhibit') !== false) {
                return true;
            }
        }

        return false;
    }
}
