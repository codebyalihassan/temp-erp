@php
    $deptMeta = [
        'ceo' => ['label' => 'CEO', 'tone' => '#0f172a'],
        'sales' => ['label' => 'Sales', 'tone' => '#0f766e'],
        'ecommerce' => ['label' => 'Ecommerce', 'tone' => '#1d4ed8'],
        'design' => ['label' => 'Design', 'tone' => '#7c3aed'],
        'accounts' => ['label' => 'Accounts', 'tone' => '#b45309'],
        'it' => ['label' => 'IT', 'tone' => '#0369a1'],
        'logistics' => ['label' => 'Logistics', 'tone' => '#be123c'],
        'other' => ['label' => 'Other', 'tone' => '#475569'],
    ];
    $firstDept = isset($allDepartments['sales']) ? 'sales' : (array_key_first($allDepartments) ?: 'ceo');
    $grandTotal = collect($allDepartments)->sum(fn ($users) => $users->count());
    $linkedTotal = collect($allDepartments)->sum(fn ($users) => $users->whereNotNull('biotech_employee_id')->count());
@endphp

<div class="bse-summary">
    <div class="bse-stat">
        <span class="bse-stat-label">Departments</span>
        <span class="bse-stat-value">{{ count($allDepartments) }}</span>
    </div>
    <div class="bse-stat">
        <span class="bse-stat-label">Active Users</span>
        <span class="bse-stat-value">{{ $grandTotal }}</span>
    </div>
    <div class="bse-stat">
        <span class="bse-stat-label">Synced</span>
        <span class="bse-stat-value bse-stat-ok">{{ $linkedTotal }}</span>
    </div>
    <div class="bse-stat">
        <span class="bse-stat-label">Unlinked</span>
        <span class="bse-stat-value bse-stat-warn">{{ max(0, $grandTotal - $linkedTotal) }}</span>
    </div>
</div>

<ul class="nav nav-tabs bse-tabs" role="tablist">
    @foreach($allDepartments as $department => $users)
        @php
            $meta = $deptMeta[$department] ?? ['label' => ucfirst($department), 'tone' => '#334155'];
            $synced = $users->whereNotNull('biotech_employee_id')->count();
        @endphp
        <li role="presentation" class="{{ $department === $firstDept ? 'active' : '' }}">
            <a href="#bse-tab-{{ $department }}"
               data-toggle="tab"
               role="tab"
               style="--bse-tone: {{ $meta['tone'] }}">
                <span class="bse-tab-label">{{ $meta['label'] }}</span>
                <span class="bse-tab-count">{{ $users->count() }}</span>
                <span class="bse-tab-synced" title="Synced">{{ $synced }}</span>
            </a>
        </li>
    @endforeach
</ul>

<div class="tab-content bse-tab-content">
    @foreach($allDepartments as $department => $users)
        @php
            $meta = $deptMeta[$department] ?? ['label' => ucfirst($department), 'tone' => '#334155'];
        @endphp
        <div role="tabpanel"
             class="tab-pane fade {{ $department === $firstDept ? 'in active' : '' }}"
             id="bse-tab-{{ $department }}">
            <div class="bse-pane-head" style="--bse-tone: {{ $meta['tone'] }}">
                <div>
                    <h3>{{ $meta['label'] }}</h3>
                    <p>{{ $users->count() }} users · {{ $users->whereNotNull('biotech_employee_id')->count() }} linked to Biotech</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover bse-table" data-department="{{ $department }}">
                    <thead>
                    <tr>
                        <th style="width: 56px;">#</th>
                        <th>ERP User</th>
                        <th style="width: 120px;">Emp Code</th>
                        <th>Biotech Employee</th>
                        <th style="width: 280px;" class="text-right">Link Employee</th>
                    </tr>
                    </thead>
                    <tbody>
                    @include('vendor.voyager.biotech_sync_employee.body', [
                        'user' => $users,
                        'employee' => $employee,
                        'department' => $department,
                    ])
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>
