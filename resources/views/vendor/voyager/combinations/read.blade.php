

@extends('voyager::master')
@php  $customerset=new App\Combination(); @endphp
@can('read',$customerset)
    @php
        $view=0;
        // Get country and facility information from related orders
        $orderCountry = null;
        $orderFacility = null;
        if ($combination->orders && $combination->orders->count() > 0) {
            $orderCountry = $combination->orders->first()->country ?? null;
            $orderFacility = $combination->orders->first()->facility_id ?? null;
        }
        $isUSA = ($orderCountry == 3);
        $isChina = ($orderCountry == 2);
        $isDieStockCountry = true;
        
        $dieBoardsPreviewData = ($dieBoards ?? collect())->map(function ($board) {
            return [
                'id' => (int) $board->id,
                'name' => $board->name,
                'sheet_length' => $board->sheet_length,
                'sheet_width' => $board->sheet_width,
                'image' => $board->image,
                'products' => ($board->dieProducts ?? collect())->groupBy(function($dp) {
                    $dims = is_array($dp->dimensions) ? $dp->dimensions : [];
                    return $dp->product_id . '|' . implode('|', array_values(array_map('strval', $dims)));
                })->map(function ($group) {
                    $first = $group->first();
                    $totalUps = $group->sum('ups');
                    return [
                        'name' => optional($first->orderSubCategory)->img_name ?? optional($first->orderSubCategory)->name ?? '-',
                        'sub_id' => $first->product_id,
                        'dimensions' => is_array($first->dimensions) ? $first->dimensions : [],
                        'ups' => (int) $totalUps,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
        $formSlotsData = collect($combination->combination_detail ?? [])->map(function ($detail, $index) {
            $items = collect($detail->combination_detail_item ?? [])->map(function ($item) {
                $orderForm = optional($item->sku_name)->order_form;
                
                $dimsRaw = json_decode((string) ($orderForm->dimension ?? '[]'), true);
                if (!is_array($dimsRaw)) $dimsRaw = [];
                $dimStr = implode('|', array_values(array_map('strval', $dimsRaw)));

                $productName = optional($orderForm->usOrderImg)->img_name ?? optional($orderForm->usOrderImg)->name ?? optional($item->sku_name)->name ?? '-';

                return [
                    'product' => $productName,
                    'sub_id' => $orderForm->image ?? 0,
                    'dimensions' => $orderForm->dimension_view ?? '-',
                    'ups' => (int) ($item->ups ?? 0),
                    'order_no' => $orderForm->order_no ?? '',
                    'dim_key' => $dimStr,
                ];
            })->values()->all();

            // Generate grouping key matching controller logic
            $sheet = (string)$detail->sheet_size_width . 'x' . (string)$detail->sheet_size_cutoff;
            $productsGrouped = [];
            foreach ($items as $it) {
                $pKey = $it['sub_id'] . '::' . $it['dim_key'];
                if (!isset($productsGrouped[$pKey])) {
                    $productsGrouped[$pKey] = [
                        'p' => (int) $it['sub_id'],
                        'd' => $it['dim_key'],
                        'u' => 0,
                    ];
                }
                $productsGrouped[$pKey]['u'] += (int) $it['ups'];
            }
            $products = array_values($productsGrouped);
            usort($products, static function ($a, $b) {
                return [$a['p'], $a['d'], $a['u']] <=> [$b['p'], $b['d'], $b['u']];
            });
            $prodStr = collect($products)->map(function ($p) {
                return "{$p['p']}:{$p['d']}:{$p['u']}";
            })->implode('||');
            $groupKey = $sheet . ':::' . $prodStr;

            return [
                'form_no' => $index + 1,
                'combination_detail_id' => (int) $detail->id,
                'sheet_size' => (string) ($detail->sheet_size_width ?? '-') . ' x ' . (string) ($detail->sheet_size_cutoff ?? '-'),
                'reference' => $detail->ups_file_link ?? '',
                'items' => $items,
                'group_key' => $groupKey,
            ];
        });

        // Group by group_key
        $formSlotsData = $formSlotsData->groupBy('group_key')->map(function($group) {
            $first = $group->first();
            $formNos = $group->pluck('form_no')->sort()->all();
            
            // Unique products for display (one row per product type/dimensions combo, summing ups)
            $uniqueProducts = [];
            foreach ($group as $form) {
                // Since all forms in group are identical, we only need to sum items from ONE form
                if (empty($uniqueProducts)) {
                    foreach ($form['items'] as $item) {
                        $pKey = $item['sub_id'] . '|' . $item['dimensions'];
                        if (!isset($uniqueProducts[$pKey])) {
                            $uniqueProducts[$pKey] = [
                                'product' => $item['product'],
                                'dimensions' => $item['dimensions'],
                                'ups' => 0,
                            ];
                        }
                        $uniqueProducts[$pKey]['ups'] += $item['ups'];
                    }
                }
            }

            return [
                'form_label' => count($formNos) > 1 ? 'Forms ' . implode(', ', $formNos) : 'Form ' . $formNos[0],
                'combination_detail_id' => $first['combination_detail_id'], // Representative ID for API
                'sheet_size' => $first['sheet_size'],
                'reference' => $first['reference'],
                'items' => array_values($uniqueProducts),
                'group_key' => $first['group_key'],
            ];
        })->values()->all();
    @endphp
    @section('content')
        <div class="page-content read container-fluid">
            <div class="row">
                <div class="col-md-10 col-md-offset-1" style="margin-top: 30px">
                    {{--                    @dd($query)--}}
                    <h3>Combination Form</h3>
                    <h5> Order # {{$combination->combination_ref}}</h5>
                    <hr>
                    <h3>Company details</h3>

                    <table style="width: 100%" class="table table-bordered">
                        <tr style="background: #ECECEC;height: 43px">
                            <td class="heading">Company Name</td>
                            <td class="heading">Job Date</td>
                        </tr>
                        <tr style="background: transparent;height: 43px">
                            <td class="body">{{@$combination->customer->company_name}}</td>
                            <td class="body">{{date('d-m-y',strtotime($combination->date))}}</td>
                        </tr>
                    </table>
{{--                    @dd($combination)--}}






                    @if(count(@$combination->combination_detail)>0)
                        <div style="height: 50px;background: transparent;display: flex;justify-content:center;margin-top: 80px;margin-bottom: 70px">
                            <p style="width: 330px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 74px;font-size: 23px;">Combination Detail</p>
                            {{--                        <p style="width: 68px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 7px;padding-left: 16px;font-size: 36px;" ><i class="voyager-double-down"></i></p>--}}

                        </div>
                        @foreach($combination->combination_detail as $comkey=>$single_combination)

                            <div class="main" style="margin-top: 10px">


                                <div style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;">
                                    <p style="width: 230px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">Combination no.{{$comkey+1}}</p>
                                    {{--                        <p style="width: 68px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 7px;padding-left: 16px;font-size: 36px;" ><i class="voyager-double-down"></i></p>--}}

                                </div>


                                <h3>Project Details</h3>


                                <table style="width: 100%" class="table table-bordered">
                                    <tr style="background: #ECECEC;height: 43px">
                                        <td class="heading">Project Name</td>
                                        <td class="heading">Dimension</td>
                                        <td class="heading">No of Ups</td>
                                        <td class="heading">Qty</td>
                                    </tr>
                                    @foreach($single_combination->combination_detail_item as $single_detail)
                                        @php
                                            $detailid=$single_detail->id;
                                        @endphp
                                        <tr style="background: transparent;height: 43px">
                                            <td class="body">{{$single_detail->sku_name->name}}</td>
                                            <td class="body">{{@$single_detail->sku_name->order_form->dimension_view}}</td>
                                            <td class="body">{{$single_detail->ups}}</td>
                                            <td class="body">{{$single_detail->qty}}</td>
                                        </tr>
                                    @endforeach

                                </table>
                                <h3>Sheet Detail</h3>

                                <table style="width: 100%" class="table table-bordered">
                                    <tr style="background: #ECECEC;height: 43px">
                                        <td class="heading">Sheet Width</td>
                                        <td class="heading">Sheet Cut_off</td>
                                        <td class="heading">Sheet Used</td>
                                        <td class="heading">Sheet Waste</td>
                                        <td class="heading">Total Sheet</td>
                                        <td class="heading">Machine</td>
                                        <td class="heading">UPS File</td>
                                    </tr>
                                    <tr style="background: transparent;height: 43px">
                                        @php
                                            $sheet_used=$single_combination->combination_detail_item[0]->qty/$single_combination->combination_detail_item[0]->ups;
                                        @endphp

                                        <td class="body">{{@$single_combination->sheet_size_width}}</td>
                                        <td class="body">{{@$single_combination->sheet_size_cutoff}}</td>
                                        <td class="body">{{$sheet_used}}</td>
                                        <td class="body">{{@$single_combination->wastage}}</td>
                                        <td class="body">{{$single_combination->wastage+$sheet_used}}</td>
                                        <td class="body">{{@$single_combination->machine->name}} {{@$single_combination->machine->model}}</td>
                                        <td class="body">
                                            @if(!empty($single_combination->ups_file_link))
                                                <div style="display:flex;flex-direction:column;gap:6px;">
                                                    <a href="{{ $single_combination->ups_file_link }}" target="_blank" rel="noopener">
                                                        Open
                                                    </a>
                                                    <img
                                                        src="{{ $single_combination->ups_file_link }}"
                                                        alt="UPS file"
                                                        style="max-width:260px;max-height:180px;border:1px solid #ddd;padding:3px;border-radius:4px;"
                                                        onerror="this.style.display='none';"
                                                    >
                                                </div>
                                            @else
                                                -
                                            @endif
                                        </td>

                                    </tr>
                                </table>


                                @if($view==1)
                                    <center><h5 style="font-weight: bolder">Forgetting Something?</h5></center>
                                    <center><button class="btn btn-info" style=" width: 150px; border-radius: 14px; font-size: 17px; background: #000000; ">Edit</button> </center>
                                @endif


                            </div>

                        @endforeach

                    @endif






                    @if($view==1)
                        <center> <h5 style="font: normal normal medium 15px/19px IBM Plex Sans; letter-spacing: 0px; color: #040404; opacity: 1;margin-top: 30px">Everything seems in order lets create projects combination!</h5></center>
                        <center><button class="btn btn-info" style=" width: 200px; border-radius: 14px; font-size: 14px; background: #000000; ">Add New Project</button> </center>
                    @endif

                    @if($isUSA )
                        <hr>
                        <div class="row" style="margin-top: 15px;">
                            <div class="col-md-12">
                                <div class="die-select-wrap">
                                    <div class="die-select-title">Jobcard Approve Comment (Die Recommendation)</div>
                                    <div class="body" style="padding: 10px; background: #fff; border-radius: 4px; border: 1px solid #ddd; min-height: 40px;">
                                        {{ $combination->jobcard_approve_comment ?: 'No comment' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif



                    @if(($combination->status ?? 0) == 0 && checkUserRoles("admin","create_combination") )
                        <hr>
                        <div class="container" style="display:flex;justify-content:center;gap:12px; margin: 20px 0;">
                            <form action="{{ url('/admin/jobcard_approve/'.$combination->id) }}" method="post" id="approvalForm" style="display:flex;gap:12px;">
                                {{ csrf_field() }}
                                <button type="button" class="btn btn-danger" onclick="openRejectModal()">Reject</button>
                                <button type="button" class="btn btn-success" onclick="openApproveModal()">Approve</button>
                            </form>
                        </div>

                        <div id="approveModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Approve Combination</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <form action="{{ url('/admin/jobcard_approve/'.$combination->id) }}" method="post" id="approveForm">
                                        {{ csrf_field() }}
                                        <div class="modal-body">
                                            <label for="jobcard_approve_comment">Comment (Die Recommendation)</label>
                                            <textarea id="jobcard_approve_comment" name="jobcard_approve_comment" class="form-control" rows="3">Die Recommended</textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success" name="action" value="Approve">Approve</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div id="reasonModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reason for Rejection</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <form action="{{ url('/admin/jobcard_approve/'.$combination->id) }}" method="post" id="reasonForm">
                                        {{ csrf_field() }}
                                        <div class="modal-body">
                                            <label for="reason">Reason (Required for Rejection):</label>
                                            <input type="text" id="reason" name="reason" class="form-control" required>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger" name="action" value="Reject">Reject</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if((int) ($combination->status ?? 0) === 1)
                        <hr>
                        <div class="container" style="display:flex;justify-content:center;gap:12px; margin: 20px 0; align-items: center;">
                            @if(!empty($combination->colorwing_id) || !empty($combination->production_flow_system_id))
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                                <button type="button" class="btn btn-primary" disabled title="Combination has already been sent to China or Color Wing. Die board assignment is locked.">
                                    <i class="voyager-border-all"></i> Assign Die Boards
                                </button>
                                <span class="text-danger small" style="font-weight: 600;">
                                    <i class="voyager-warning"></i> Already sent to production. Die board assignment locked.
                                </span>
                            </div>
                            @else
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#assignDieBoardsModal">
                                <i class="voyager-border-all"></i> Assign Die Boards
                            </button>
                            @endif
                            @if($isUSA)
                                @if(empty($combination->colorwing_id))
                                    @if($orderFacility !== null)
                                <button type="button" class="btn btn-success send-colorwing-btn-read" data-url="{{ url('admin/combinations/'.$combination->id.'/send-combination-to-colorwing') }}">
                                    <i class="voyager-upload"></i> Send to Color Wing
                                </button>
                                    @else
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                                    <button type="button" class="btn btn-success" disabled title="Assign facility on the order before sending to production">
                                        <i class="voyager-upload"></i> Send to Color Wing
                                    </button>
                                    <span class="text-danger small" style="font-weight: 600;">
                                        <i class="voyager-warning"></i> Facility required before sending to Color Wing
                                    </span>
                                </div>
                                    @endif
                                @else
                                <div class="alert alert-success">
                                    <strong>Sent to Color Wing!</strong> ID: {{ $combination->colorwing_id }}
                                </div>
                                @endif
                            @endif

                            @if($isChina)
                                @if(empty($combination->production_flow_system_id))
                                    @if($orderFacility !== null)
                                <button type="button" class="btn btn-info send-colorwing-btn-read" data-url="{{ url('admin/combinations/'.$combination->id.'/send-combination-to-china') }}" data-target-name="China">
                                    <i class="voyager-upload"></i> Send to China
                                </button>
                                    @else
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                                    <button type="button" class="btn btn-info" disabled title="Assign facility on the order before sending to production">
                                        <i class="voyager-upload"></i> Send to China
                                    </button>
                                    <span class="text-danger small" style="font-weight: 600;">
                                        <i class="voyager-warning"></i> Facility required before sending to China production
                                    </span>
                                </div>
                                    @endif
                                @else
                                <div class="alert alert-info">
                                    <strong>Sent to China!</strong> ID: {{ $combination->production_flow_system_id }}
                                </div>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Die Board Modal --}}
        <div class="modal fade" id="assignDieBoardsModal" tabindex="-1" role="dialog" aria-labelledby="assignDieBoardsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="assignDieBoardsModalLabel">Assign Die Boards</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        <div id="dieSlotsContainer">
                            <!-- JS will render slots here -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>


                </div>
            </div>
        </div>


    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

    <script>
        function openRejectModal() {
            if (window.jQuery && $('#reasonModal').length) {
                $('#reasonModal').modal('show');
            }
        }

        function openApproveModal() {
            if (window.jQuery && $('#approveModal').length) {
                $('#approveModal').modal('show');
            }
        }

        (function () {
            var reasonForm = document.getElementById('reasonForm');
            if (!reasonForm) return;

            reasonForm.addEventListener('submit', function(event) {
                var reasonInput = document.getElementById('reason');
                if (!reasonInput || reasonInput.value.trim() === '') {
                    alert('Please provide a reason for rejection.');
                    event.preventDefault();
                }
            });
        })();

        (function () {
            var updateFormDieUrl = "{{ url('admin/combinations/'.$combination->id.'/update-die-form') }}";
            var dieBoardsRaw = @json($dieBoardsPreviewData);
            var dieBoardsByFormRaw = @json($dieBoardsForSelectByForm ?? []);
            var formSlotsRaw = @json($formSlotsData);
            var formStateRaw = @json($formDieStates ?? []);
            var dieBoardsMap = {};
            if (Array.isArray(dieBoardsRaw)) {
                dieBoardsRaw.forEach(function (row) {
                    dieBoardsMap[String(row.id)] = row;
                });
            }
            var formStateMap = {};
            if (Array.isArray(formStateRaw)) {
                formStateRaw.forEach(function (r) {
                    formStateMap[String(r.group_key)] = r;
                });
            }

            function normalizeRows(rows) {
                if (!Array.isArray(rows)) return '';
                // Standardize and sort to ensure consistent comparison
                var normalized = rows.map(function(r) {
                    return {
                        sub_id: String(r.sub_id || '0'),
                        dims: (Array.isArray(r.dimensions) ? r.dimensions.join('x') : String(r.dims || r.dimensions || '')).toLowerCase().replace(/\s/g, '').replace(/×/g, 'x'),
                        ups: parseInt(r.ups || 0)
                    };
                }).sort(function(a, b) {
                    if (a.sub_id !== b.sub_id) return a.sub_id.localeCompare(b.sub_id);
                    if (a.dims !== b.dims) return a.dims.localeCompare(b.dims);
                    return a.ups - b.ups;
                });
                return JSON.stringify(normalized);
            }

            function dieOptionsHtml(selectedId, slotData) {
                var html = '<option value="">Select die board</option>';
                
                var groupKey = slotData ? slotData.group_key : '';
                var compatibleList = (groupKey && dieBoardsByFormRaw[groupKey]) ? dieBoardsByFormRaw[groupKey] : [];

                // Even if not in compatible list, we must show the selected one if it exists
                var shownIds = new Set();

                compatibleList.forEach(function (d) {
                    var isSelected = String(selectedId || '') === String(d.id);
                    var sheet = (d.sheet_length || d.sheet_width) ? ' (' + (d.sheet_length || '') + ' × ' + (d.sheet_width || '') + ')' : '';
                    html += '<option value="' + d.id + '"' + (isSelected ? ' selected' : '') + '>' + d.name + sheet + '</option>';
                    shownIds.add(String(d.id));
                });

                if (selectedId && !shownIds.has(String(selectedId))) {
                    // Fallback for currently selected die that might not match current specs (e.g. legacy data)
                    var d = dieBoardsMap[String(selectedId)];
                    if (d) {
                        var sheet = (d.sheet_length || d.sheet_width) ? ' (' + (d.sheet_length || '') + ' × ' + (d.sheet_width || '') + ')' : '';
                        html += '<option value="' + d.id + '" selected>' + d.name + sheet + ' (Current)</option>';
                    }
                }

                return html;
            }

            function renderSlotPreview($slot, choice, dieBoardId) {
                var slotData = $slot.data('slotData') || {};
                var html = '';
                if (choice === 'old' && dieBoardId && dieBoardsMap[String(dieBoardId)]) {
                    var b = dieBoardsMap[String(dieBoardId)];
                    var productsHtml = '<table class="table table-bordered table-condensed" style="margin-bottom:8px;"><thead><tr><th>Product</th><th>Dimensions</th><th>UPS</th></tr></thead><tbody>';
                    (b.products || []).forEach(function (p) {
                        var dims = Array.isArray(p.dimensions) ? p.dimensions.join(' × ') : '-';
                        productsHtml += '<tr><td>' + p.name + '</td><td>' + dims + '</td><td>' + (p.ups || 0) + '</td></tr>';
                    });
                    productsHtml += '</tbody></table>';
                    html = '<div class="die-slot-preview"><strong>Die ' + b.name + '</strong><div class="small text-muted" style="margin:4px 0;">Sheet: ' + ((b.sheet_length || '-') + ' x ' + (b.sheet_width || '-')) + '</div>' + productsHtml + (b.image ? '<img src="' + b.image + '" class="die-preview-image" onerror="this.style.display=\'none\'">' : '') + '</div>';
                } else if (choice === 'new') {
                    var phtml = '<table class="table table-bordered table-condensed" style="margin-bottom:8px;"><thead><tr><th>Product</th><th>Dimensions</th><th>UPS</th></tr></thead><tbody>';
                    (slotData.items || []).forEach(function (it) {
                        phtml += '<tr><td>' + (it.product || '-') + '</td><td>' + (it.dimensions || '-') + '</td><td>' + (it.ups || 0) + '</td></tr>';
                    });
                    phtml += '</tbody></table>';
                    html = '<div class="die-slot-preview"><strong>New die - ' + (slotData.form_label || '') + '</strong><div class="small text-muted" style="margin:4px 0;">Sheet: ' + (slotData.sheet_size || '-') + '</div>' + phtml + (slotData.reference ? '<img src="' + slotData.reference + '" class="die-preview-image" onerror="this.style.display=\'none\'">' : '') + '</div>';
                }
                $slot.find('.die-slot-preview-wrap').html(html);
            }
            function populateDieSelect($slot, choiceType, selectedDieId) {
                var slotData = $slot.data('slotData') || {};
                var groupKey = slotData.group_key || '';
                var compatibleList = (groupKey && dieBoardsByFormRaw[groupKey]) ? dieBoardsByFormRaw[groupKey] : [];
                
                var filtered = compatibleList.filter(function (d) {
                    var dc = d.die_choice || 'old';
                    return dc === choiceType;
                });

                var html = '<option value="">Select die board</option>';
                var shownIds = new Set();

                filtered.forEach(function (d) {
                    var isSelected = String(selectedDieId || '') === String(d.id);
                    var sheet = (d.sheet_length || d.sheet_width) ? ' (' + (d.sheet_length || '') + ' × ' + (d.sheet_width || '') + ')' : '';
                    html += '<option value="' + d.id + '"' + (isSelected ? ' selected' : '') + '>' + d.name + sheet + '</option>';
                    shownIds.add(String(d.id));
                });

                if (selectedDieId && !shownIds.has(String(selectedDieId))) {
                    var d = dieBoardsMap[String(selectedDieId)];
                    if (d && (d.die_choice || 'old') === choiceType) {
                        var sheet = (d.sheet_length || d.sheet_width) ? ' (' + (d.sheet_length || '') + ' × ' + (d.sheet_width || '') + ')' : '';
                        html += '<option value="' + d.id + '" selected>' + d.name + sheet + ' (Current)</option>';
                    }
                }

                $slot.find('.slot-die-select').html(html);

                var $newBtn = $slot.find('.action-new-die-btn');
                if (choiceType === 'new') {
                    var hasNewCompatible = compatibleList.some(function (d) {
                        return d.die_choice === 'new';
                    });
                    if (hasNewCompatible) {
                        $newBtn.prop('disabled', false).html('<i class="voyager-check"></i> Use Existing New Die');
                    } else {
                        $newBtn.prop('disabled', false).html('<i class="voyager-plus"></i> Use/Create New Die');
                    }
                    $slot.find('.old-die-action-group').hide();
                    $newBtn.show();
                } else {
                    $newBtn.hide();
                    $slot.find('.old-die-action-group').show();
                }
            }

            function renderDieSlotsModal() {
                var $container = $('#dieSlotsContainer');
                if (!$container.length) return;
                $container.empty();
                if (!Array.isArray(formSlotsRaw) || !formSlotsRaw.length) {
                    $container.html('<div class="text-muted small">No forms found.</div>');
                    return;
                }
                formSlotsRaw.forEach(function (slot) {
                    var state = formStateMap[String(slot.group_key)] || {};
                    var choice = state.die_choice || 'old';
                    var selectedDie = state.die_board_id || '';

                    var html = '' +
                        '<div class="die-slot" data-detail-id="' + slot.combination_detail_id + '">' +
                            '<div style="font-weight:700; margin-bottom:12px; font-size:15px; color:#263247;">' + slot.form_label + ' die (' + slot.sheet_size + ')</div>' +
                            
                            '<div style="margin-bottom: 12px;">' +
                                '<label style="margin-right: 20px; cursor: pointer; font-weight: 600;">' +
                                    '<input type="radio" class="die-choice-type-radio" name="die_choice_type_' + slot.combination_detail_id + '" value="old" ' + (choice === 'old' ? 'checked' : '') + '> Old Die' +
                                '</label>' +
                                '<label style="cursor: pointer; font-weight: 600;">' +
                                    '<input type="radio" class="die-choice-type-radio" name="die_choice_type_' + slot.combination_detail_id + '" value="new" ' + (choice === 'new' ? 'checked' : '') + '> New Die' +
                                '</label>' +
                            '</div>' +

                            '<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:12px;">' +
                                '<select class="form-control slot-die-select" style="width:260px; display:inline-block; height:32px; padding:4px 8px; font-size:12px; margin:0;"></select>' +
                                
                                '<button type="button" class="btn btn-success btn-sm action-new-die-btn" style="margin:0; display:none;">' +
                                    '<i class="voyager-plus"></i> Use/Create New Die' +
                                '</button>' +
                                '<div class="old-die-action-group" style="display:inline-block; margin:0;">' +
                                    '<button type="button" class="btn btn-primary btn-sm action-old-die-btn" style="margin:0;">' +
                                        '<i class="voyager-check"></i> Use Old Die' +
                                    '</button>' +
                                '</div>' +
                            '</div>' +
                            
                            '<div class="die-slot-preview-wrap"></div>' +
                            '<div class="slot-status-wrap" style="margin-top:4px;">' +
                                '<span class="slot-status small" style="font-weight:600;"></span>' +
                            '</div>' +
                        '</div>';
                    var $slot = $(html);
                    $slot.data('slotData', slot);
                    populateDieSelect($slot, choice, selectedDie);
                    renderSlotPreview($slot, choice, selectedDie);
                    $container.append($slot);
                });
            }

            $('#assignDieBoardsModal').on('shown.bs.modal', function () {
                renderDieSlotsModal();
            });

            $(document).on('change', '#dieSlotsContainer .die-choice-type-radio', function () {
                var $radio = $(this);
                var $slot = $radio.closest('.die-slot');
                var choiceType = $radio.val();
                
                var slotData = $slot.data('slotData') || {};
                var state = formStateMap[String(slotData.group_key)] || {};
                var originalChoice = state.die_choice || 'old';
                var originalDieId = state.die_board_id || '';
                
                var selectedDieId = (choiceType === originalChoice) ? originalDieId : '';
                populateDieSelect($slot, choiceType, selectedDieId);
                renderSlotPreview($slot, choiceType, selectedDieId);
            });

            $(document).on('change', '#dieSlotsContainer .slot-die-select', function () {
                var $slot = $(this).closest('.die-slot');
                var choiceType = $slot.find('.die-choice-type-radio:checked').val() || 'old';
                renderSlotPreview($slot, choiceType, $(this).val() || '');
            });

            function submitDieChoice($slot, choice, dieBoardId, $btn) {
                var $status = $slot.find('.slot-status');
                var detailId = $slot.data('detail-id');

                $btn.prop('disabled', true);
                $status.css('color', '#333').text('Saving...');
                $.ajax({
                    url: updateFormDieUrl,
                    method: 'POST',
                    data: { combination_detail_id: detailId, die_choice: choice, die_board_id: dieBoardId },
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    success: function (response) {
                        $status.css('color', 'green').text((response && response.message) ? response.message : 'Saved');
                        if (response && response.data) {
                            var groupKey = $slot.data('slotData').group_key;
                            if (!formStateMap[groupKey]) formStateMap[groupKey] = {};
                            formStateMap[groupKey].die_choice = response.data.die_choice;
                            formStateMap[groupKey].die_board_id = response.data.die_board_id;
                            populateDieSelect($slot, response.data.die_choice, response.data.die_board_id);
                            renderSlotPreview($slot, response.data.die_choice, response.data.die_board_id);
                        }
                    },
                    error: function (xhr) {
                        var message = (xhr && xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not save.';
                        $status.css('color', 'red').text(message);
                    },
                    complete: function () { $btn.prop('disabled', false); }
                });
            }

            $(document).on('click', '#dieSlotsContainer .action-new-die-btn', function () {
                var $btn = $(this);
                var $slot = $btn.closest('.die-slot');
                var selectedDieId = $slot.find('.slot-die-select').val() || null;
                
                var slotData = $slot.data('slotData') || {};
                var groupKey = slotData.group_key || '';
                var compatibleList = (groupKey && dieBoardsByFormRaw[groupKey]) ? dieBoardsByFormRaw[groupKey] : [];
                var hasNewCompatible = compatibleList.some(function (d) {
                    return d.die_choice === 'new';
                });

                if (hasNewCompatible && !selectedDieId) {
                    var $status = $slot.find('.slot-status');
                    $status.css('color', 'red').text('Please select the existing new die board.');
                    return;
                }

                submitDieChoice($slot, 'new', selectedDieId, $btn);
            });

            $(document).on('click', '#dieSlotsContainer .action-old-die-btn', function () {
                var $btn = $(this);
                var $slot = $btn.closest('.die-slot');
                var dieBoardId = $slot.find('.slot-die-select').val() || null;
                var $status = $slot.find('.slot-status');
                if (!dieBoardId) {
                    $status.css('color', 'red').text('Please select old die board.');
                    return;
                }
                submitDieChoice($slot, 'old', dieBoardId, $btn);
            });

            $(document).on('click', '.send-colorwing-btn-read', function (e) {
                e.preventDefault();
                var url = $(this).data('url');
                var $btn = $(this);
                var targetName = $(this).data('target-name') || 'Color Wing';
                var orderFacility = @json($orderFacility);

                if (orderFacility === null) {
                    alert('Facility is required on the order before sending to production.');
                    return;
                }

                if (!confirm('Are you sure you want to send this combination to ' + targetName + '?')) {
                    return;
                }

                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending...');
                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    success: function (response) {
                        if (response && response.status === 'success') {
                            alert(response.message || 'Sent to ' + targetName + ' successfully');
                            window.location.reload();
                        } else {
                            alert((response && response.message) ? response.message : 'Could not send to ' + targetName);
                            $btn.prop('disabled', false).html('<i class="voyager-upload"></i> Send to ' + targetName);
                        }
                    },
                    error: function (xhr) {
                        var msg = 'An error occurred while sending to ' + targetName;
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        alert(msg);
                        $btn.prop('disabled', false).html('<i class="voyager-upload"></i> Send to ' + targetName);
                    }
                });
            });

        })();
    </script>
    <script>
        var deleteFormAction;
        $('.delete').on('click', function (e) {
            var form = $('#delete_form')[0];

            if (!deleteFormAction) {
                // Save form action initial value
                deleteFormAction = form.action;
            }

            form.action = deleteFormAction.match(/\/[0-9]+$/)
                ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
                : deleteFormAction + '/' + $(this).data('id');

            $('#delete_modal').modal('show');
        });

    </script>
@stop

@section('css')
    <style>
        .die-select-wrap {
            border: 1px solid #e3e8f2;
            border-radius: 10px;
            padding: 14px;
            background: #f9fbff;
        }
        .die-select-wrap .die-select-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #263247;
        }
        .die-select-wrap .die-actions {
            margin-top: 12px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .die-select-wrap .status-text {
            font-weight: 600;
            font-size: 13px;
        }
        .die-preview-card {
            border: 1px solid #e5eaf3;
            border-radius: 10px;
            background: #fff;
            padding: 12px;
        }
        .die-preview-title {
            font-size: 13px;
            font-weight: 700;
            color: #27344e;
            margin-bottom: 8px;
        }
        .die-preview-list {
            margin: 0;
            padding-left: 18px;
        }
        .die-preview-list li {
            font-size: 12px;
            color: #3b4965;
            margin-bottom: 4px;
        }
        .die-preview-meta {
            font-size: 12px;
            color: #5d6a83;
            margin-bottom: 8px;
        }
        .die-preview-image {
            max-width: 280px;
            max-height: 180px;
            border: 1px solid #dfe6f3;
            border-radius: 6px;
            padding: 2px;
            background: #fff;
        }
        .die-slot {
            border: 1px solid #e0e6f0;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            background: #fdfefe;
        }
        .die-choice-box {
            border: 1px solid #d9e1ee;
            border-radius: 8px;
            text-align: center;
            padding: 10px;
            font-weight: 600;
            cursor: pointer;
        }
        .die-choice-box.active {
            border-color: #c95d49;
            color: #c95d49;
            background: #fff7f4;
        }
        .die-slot-preview {
            border: 1px solid #e3e9f3;
            border-radius: 8px;
            background: #fff;
            padding: 10px;
            margin-top: 10px;
        }
    </style>
@stop


