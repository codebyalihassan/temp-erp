<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BiotechSyncEmployeeController extends Controller
{
    public function index()
    {
        $employee = $this->fetchBiotechEmployees();
        $this->syncBiotechNames($employee);

        $allDepartments = $this->groupUsersByDepartment();

        return view('vendor.voyager.biotech_sync_employee.browse', compact('allDepartments', 'employee'));
    }

    public function show()
    {
        $employee = $this->fetchBiotechEmployees();
        $this->syncBiotechNames($employee);

        $allDepartments = $this->groupUsersByDepartment();

        return view('vendor.voyager.biotech_sync_employee.tabs', compact('allDepartments', 'employee'))->render();
    }

    public function store(Request $request)
    {
        if (!$request->id) {
            return response()->json(['message' => 'User ID Not Found']);
        }

        $user = User::find($request->id);
        if (!$user) {
            return response()->json(['message' => 'User Not Found']);
        }

        if ((string) $request->emp_id === '0' || $request->emp_id === 0 || $request->emp_id === null || $request->emp_id === '') {
            $user->biotech_employee_id = null;
            $user->emp_code = null;
            $user->real_name = null;
            $user->save();

            return response()->json(['message' => 'success']);
        }

        $check = User::where('biotech_employee_id', $request->emp_id)
            ->where('id', '!=', $request->id)
            ->count();

        if ($check > 0) {
            return response()->json(['message' => 'Duplicate Employee']);
        }

        $user->biotech_employee_id = $request->emp_id;
        $user->save();

        return response()->json(['message' => 'success']);
    }

    private function fetchBiotechEmployees(?string $url = null)
    {
        $url = $url ?: 'https://erp.biotecherp.work/api/get_employee';
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        $employee = json_decode($response);
        return is_object($employee) ? $employee : (object) [];
    }

    private function syncBiotechNames($employee): void
    {
        $users = User::query()
            ->whereNotNull('biotech_employee_id')
            ->where('biotech_employee_id', '!=', '')
            ->get();

        foreach ($users as $dt) {
            $key = $dt->biotech_employee_id;
            if (!isset($employee->$key)) {
                continue;
            }
            $dt->real_name = trim((@$employee->$key->f_name ?? '') . ' ' . (@$employee->$key->l_name ?? ''));
            $dt->emp_code = @$employee->$key->emp_id;
            $dt->save();
        }
    }

    /**
     * Same department grouping pattern as /admin/department-users-print.
     *
     * @return array<string, Collection>
     */
    private function groupUsersByDepartment(): array
    {
        $departmentHeads = [
            'sales' => ['email' => 'sean.archer@print247.us', 'hasRole' => 'sales', 'hasNotRoles' => ['e_com_user']],
            'ecommerce' => ['email' => 'chris.walker@print247.us', 'hasRole' => 'sales', 'hasRoles' => ['e_com_user']],
            'design' => ['email' => 'aceeli.design@print247.us', 'hasRole' => 'Designer'],
            'accounts' => ['email' => 'accounts@print247.us', 'hasRole' => 'accountant'],
            'it' => ['email' => 'it@print247.us', 'hasRoles' => ['it_department']],
            'logistics' => ['email' => 'logistics@print247.us', 'hasRole' => 'logistic'],
        ];

        $ceoIds = [18, 19];
        $userSelect = ['id', 'name', 'email', 'biotech_employee_id', 'emp_code', 'real_name', 'is_active'];

        $ceos = User::query()
            ->select($userSelect)
            ->whereIn('id', $ceoIds)
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', '!=', 0);
            })
            ->orderByRaw('FIELD(id, ' . implode(',', $ceoIds) . ')')
            ->get();

        $assignedUserIds = $ceos->pluck('id');
        $allDepartments = [
            'ceo' => $ceos,
        ];

        foreach ($departmentHeads as $department => $head) {
            $hasRole = $head['hasRole'] ?? null;
            $hasRoles = $head['hasRoles'] ?? [];
            $hasNotRoles = $head['hasNotRoles'] ?? [];

            $depHead = User::where('email', $head['email'])
                ->select($userSelect)
                ->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', '!=', 0);
                })
                ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                    $q->whereNotIn('id', $assignedUserIds->all());
                })
                ->first();

            $departmentUsers = User::query()
                ->select($userSelect)
                ->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', '!=', 0);
                })
                ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                    $q->whereNotIn('id', $assignedUserIds->all());
                })
                ->when($depHead, function ($q) use ($depHead) {
                    $q->where('id', '!=', $depHead->id);
                });

            if ($hasRole) {
                $departmentUsers->whereHas('role', function ($q) use ($hasRole) {
                    $q->where('name', $hasRole);
                });
            }

            if ($hasRoles) {
                $departmentUsers->where(function ($q) use ($hasRoles) {
                    $q->whereHas('role', function ($r) use ($hasRoles) {
                        $r->whereIn('name', $hasRoles);
                    })->orWhereHas('roles', function ($r) use ($hasRoles) {
                        $r->whereIn('name', $hasRoles);
                    });
                });
            }

            if ($hasNotRoles) {
                $departmentUsers->whereDoesntHave('role', function ($q) use ($hasNotRoles) {
                    $q->whereIn('name', $hasNotRoles);
                })->whereDoesntHave('roles', function ($q) use ($hasNotRoles) {
                    $q->whereIn('name', $hasNotRoles);
                });
            }

            $users = $departmentUsers->orderBy('id')->get();

            if ($depHead) {
                $users = collect([$depHead])->merge($users)->values();
            }

            $allDepartments[$department] = $users;
            $assignedUserIds = $assignedUserIds->merge($users->pluck('id'));
        }

        $allDepartments['other'] = User::query()
            ->select($userSelect)
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', '!=', 0);
            })
            ->when($assignedUserIds->isNotEmpty(), function ($q) use ($assignedUserIds) {
                $q->whereNotIn('id', $assignedUserIds->unique()->filter()->values()->all());
            })
            ->orderBy('name')
            ->get();

        return $allDepartments;
    }
}
