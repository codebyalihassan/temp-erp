@php
use Carbon\Carbon;
$userIsAdmin = checkUserRoles('admin');
$userCanShowImp = checkUserRoles('admin', 'show-imp-planning');

// Machine 29: group every ColorWing plan of the same tier/method under one combined row.
// processing_type 290 = parent, 291 = per-project child; older type 1 rows are also nested
// so all three project names stay together.
$planGroups = [];
$ungrouped = [];
foreach ($plans as $plan) {
    $ptype = (int) ($plan->processing_type ?? 0);
    $isMachine29 = (int) ($plan->machine_id ?? 0) === 29;
    if ($isMachine29) {
        $groupKey = $plan->query_id . '|T' . $plan->tier . '|' . $plan->plan_method;
        if (!isset($planGroups[$groupKey])) {
            $planGroups[$groupKey] = ['parent' => null, 'children' => []];
        }
        if ($ptype === 290) {
            $planGroups[$groupKey]['parent'] = $plan;
        } else {
            $planGroups[$groupKey]['children'][] = $plan;
        }
    } else {
        $ungrouped[] = $plan;
    }
}
@endphp
<div class="table-responsive">
    <table class="table table-hover"
           style="width: 100% !important;">
        <thead>
        <tr>
            <th>
                Name
            </th>
            <th>
                Processing Time
            </th>
            <th>
                Status
            </th>
            <th>
                 API Status
            </th>
            <th>
                Created Time
            </th>
            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($ungrouped as $plan)
            @include('vendor.voyager.query-plans.plan-row', [
                'plan' => $plan,
                'label' => $plan->query_id . '_T' . $plan->tier . '_' . $plan->plan_method,
                'sortKey' => $plan->query_id . '_T' . $plan->tier . '_' . $plan->plan_method,
                'isChild' => false,
                'groupId' => null,
                'userIsAdmin' => $userIsAdmin,
                'userCanShowImp' => $userCanShowImp,
            ])
        @endforeach

        @foreach($planGroups as $groupKey => $group)
            @php
                $groupId = md5($groupKey);
                $parent = $group['parent'];
                $children = collect($group['children'])->sortBy('xml_name')->values();
                // Pull every project order_no for this query so all 3 names show on the parent row
                // even before every child has finished.
                $orderNos = [];
                try {
                    $quote = \App\Models\UsCustomerOrderLastest::with('order_Detail')->find(
                        $parent->query_id ?? ($children->first()->query_id ?? null)
                    );
                    if ($quote) {
                        foreach ($quote->order_Detail as $od) {
                            if ($od->order_no !== null && $od->order_no !== '') {
                                $orderNos[] = (string) $od->order_no;
                            }
                        }
                    }
                } catch (\Throwable $e) {
                }
                foreach ($children as $childPlan) {
                    if (preg_match('/_T\d+_(\d+)(?:_D\d+)?_/', (string) $childPlan->xml_name, $m)) {
                        $orderNos[] = $m[1];
                    }
                }
                $orderNos = array_values(array_unique($orderNos));
                $namesSuffix = $orderNos !== [] ? (' — ' . implode(', ', $orderNos)) : '';
                if ($parent) {
                    $baseName = $parent->xml_name ?: ($parent->query_id . '_T' . $parent->tier . '_' . $parent->plan_method);
                    $parentLabel = $baseName . $namesSuffix . ' (combined, ' . max(count($orderNos), $children->count()) . ' projects)';
                    $parentPlan = $parent;
                } elseif ($children->isNotEmpty()) {
                    $baseName = $children->first()->query_id . '_T' . $children->first()->tier . '_' . $children->first()->plan_method;
                    $parentLabel = $baseName . $namesSuffix . ' (' . max(count($orderNos), $children->count()) . ' projects)';
                    $parentPlan = $children->first();
                } else {
                    continue;
                }
            @endphp
            @include('vendor.voyager.query-plans.plan-row', [
                'plan' => $parentPlan,
                'label' => $parentLabel,
                'sortKey' => $parentLabel . ' 000',
                'isChild' => false,
                'groupId' => $groupId,
                'userIsAdmin' => $userIsAdmin,
                'userCanShowImp' => $userCanShowImp,
            ])
            @foreach($children as $childIndex => $child)
                @php
                    $childOrder = null;
                    if (preg_match('/_T\d+_(\d+)(?:_D\d+)?_/', (string) $child->xml_name, $cm)) {
                        $childOrder = $cm[1];
                    }
                    $childLabel = $childOrder
                        ? ('Project ' . $childOrder . ': ' . $child->xml_name)
                        : ($child->xml_name ?: ($child->query_id . '_T' . $child->tier . '_' . $child->plan_method));
                @endphp
                @include('vendor.voyager.query-plans.plan-row', [
                    'plan' => $child,
                    'label' => $childLabel,
                    'sortKey' => $parentLabel . ' ' . str_pad((string) ($childIndex + 1), 3, '0', STR_PAD_LEFT),
                    'isChild' => true,
                    'groupId' => $groupId,
                    'userIsAdmin' => $userIsAdmin,
                    'userCanShowImp' => $userCanShowImp,
                ])
            @endforeach
            @if($children->isEmpty() && $orderNos !== [])
                {{-- Parent exists but Imp children are missing: still list the 3 project names under +. --}}
                @foreach($orderNos as $orderNo)
                    <tr class="m29-child-row m29-collapsed" data-m29-group="{{ $groupId }}">
                        <td data-order="{{ $parentLabel }} {{ str_pad((string) $loop->iteration, 3, '0', STR_PAD_LEFT) }}">
                            <div class="m29-child-label">Project {{ $orderNo }}</div>
                        </td>
                        <td>...</td>
                        <td style="font-weight: bold"><span style="color: blue;">Waiting / no child plan</span></td>
                        <td><span style="color: #f39c12;font-weight: bold">Imp Processing Pending</span></td>
                        <td>{{ date("m-d-Y") }}</td>
                        <td></td>
                    </tr>
                @endforeach
            @endif
        @endforeach
        </tbody>
    </table>
</div>
