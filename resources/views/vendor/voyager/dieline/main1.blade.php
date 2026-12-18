<tr style="background-color: #f1f1f1" data-cad-no="{{ $dt->cad_no }}">
    <td class="serial">
        {{ $dt->serial }}
    </td>
    <td>
        {{ @$dt->p_id }}
    </td>
    <td>
        @foreach ($dt->queryDetails as $singledetail)
            {{ $singledetail->main->ref_order_id ?? '' }},
        @endforeach
    </td>

    @if (checkUserRoles('admin123'))
        <td style="display: flex; gap:5px;align-items: center">
            <input class="cad_no_input cad-no-things" type="text" value="{{ $dt->cad_no }}">
            <button type="button" class="btn btn-success btn-sm hide cad-no-things" onclick="updateCadNo(this)">Save
            </button>
        </td>
    @else
        <td>
            {{ @$dt->cad_no }}
        </td>
    @endif
    <td>
        {{ @$dt->customer->company_name }}
    </td>
    <td>
        {{ @$dt->sale->name }}
    </td>
    <td>
        {{ @$dt->name }}
    </td>
    <td>
        {{ @$dt->designer->name }}
    </td>

    <td>
        @if ($dt->file != null)
            @if ($dt->status == 0 && $dt->design_type == 'Design' && $dt->sale_rep_approvel != 1)
                <span style="color: red; font-weight: bold; font-style: italic;">Sale Rep Approval Req!</span>
                <br>
            @endif
            @if ($dt->status == 1 || $dt->sale_rep_approvel == 1 || ($user->hasRole('admin') || $dt->design_type == 'Dieline'))
                <a type="button" class="btn btn-primary pull-left"
                    style="font-size: 14px; padding: 6px 10px; border-radius: 8px; background-color: #007bff; color: #fff; border: none; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.2);text-decoration: none"
                    href="{{ url("admin/pdfs/{$dt->serial}/preview") }}" target="_blank">
                    <i class="voyager-eye"></i> Preview
                </a>
            @endif
        @endif
    </td>
    <td class="us_date">
        {{ date('Y-m-d H:i:s', strtotime($dt->created_at)) }}
    </td>

    <td>
        <span style="font-weight: bold">
            @if (@$dt->send_to_dieline == 1)
                Pending for Assign Designer
            @elseif(@$dt->send_to_dieline == 2)
                Pending for Dieline
            @elseif(@$dt->send_to_dieline == 3)
                Dieline Complete @if (@$dt->approve_duplicate == 1)
                    <span style="color: red"> / Under Review</span>
                @endif
            @elseif(@$dt->send_to_dieline == 4)
                Waiting for pdf
            @elseif(@$dt->send_to_dieline == 5)
                Approval Pending
            @elseif(@$dt->send_to_dieline == 6)
                Approved
            @elseif(@$dt->send_to_dieline == 7)
                Cancel
            @else
                Pending
            @endif

    </td>

    @if (checkUserRoles('admin', 'dieline_supervisor'))
        <td>
            @if ($dt->send_to_dieline == 1)
                <select id="designerDropdown" style=" border-radius: 10px;" class="dropdown" name="designer"
                    onchange="changeDesigner(this)">
                    <option>Change Designer</option>
                    @foreach ($designers as $id => $designer)
                        <option value="{{ $id }}" @if ($dt->designer_id == $id) selected @endif>
                            {{ $designer }}</option>
                    @endforeach
                </select>
            @endif
        </td>
    @endif
    @php
        $queryStatuses = $dt->queries->pluck('status_order')->unique()->all();
        $cadCanBeCancel = empty($queryStatuses) || $queryStatuses === [6];
        $cadCanBeCancel = empty($queryStatuses) || $queryStatuses === [6] || $queryStatuses === [0];
        $cadCanReverse = (checkUserRoles('admin') || $dt->send_to_dieline != 7) && $cadCanBeCancel;
    @endphp



    @if (checkUserRoles('admin', 'sales', 'dieline_supervisor'))
        <td>
            @if ($cadCanBeCancel || $cadCanReverse)
                <select id="changestatus" style=" border-radius: 10px;" class="dropdown changestatusdie">
                    <option value="">Change Status</option>
                    @if ($cadCanBeCancel)
                        @if (checkUserRoles('admin', 'sales'))

                            @if ($dt->send_to_dieline > 0)
                                <option value="0">Return to Pending</option>
                            @endif
                            @if ($dt->send_to_dieline > 2)
                                <option value="2">Return to Pending Dieline</option>
                            @endif

                            @if ($dt->send_to_dieline != 7)
                                <option value="7">Cancel</option>
                            @endif
                        @elseif (checkUserRoles('dieline_supervisor'))
                            @if ($dt->send_to_dieline > 0)
                                <option value="0">Return to Salerep</option>
                            @endif
                        @endif

                        @if ($dt->send_to_dieline > 2 && checkUserRoles('dieline_supervisor'))
                            <option value="2" data-check="comment">Reverse</option>
                        @endif
                    @endif
                </select>
            @endif
        </td>
    @endif

    <td class="no-sort no-click text-right" id="bread-actions">
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
                <span class="caret"></span></button>
            <ul class="dropdown-menu">
                @if ($dt->send_to_dieline != 7)
                    @if ($dt->send_to_dieline == 2 && checkUserRoles('admin', 'dieline'))
                        {!! buttonDynamic(url("admin/pending-dielines/{$dt->serial}/edit"), 'Add Die', '#0892bf', 'voyager-plus', '') !!}
                    @endif
                    @if (in_array($dt->send_to_dieline, [3, 4]) && $dt->approve_duplicate != 1 && checkUserRoles('admin', 'dieline'))
                        {!! buttonDynamic(url("admin/die_pdf/{$dt->serial}"), 'Add Die Pdf', 'blue', 'voyager-plus', '') !!}
                    @endif
                    @if (checkUserRoles('admin'))
                        {!! buttonDynamic(url("admin/pending-dielines/{$dt->serial}/edit"), 'Edit', '#0892bf', 'voyager-edit', '') !!}
                    @endif
                    {{--  @if ($dt->send_to_dieline < 3)
                        @if (checkUserRoles('admin', 'sales'))
                            {!! buttonDynamic(url("admin/create-manual-design/{$dt->serial}"), 'Create Manual Design', '#28a745', 'voyager-plus', '') !!}
                        @endif
                        @endif --}}
                    @if (@$dt->product != null)
                        {!! buttonDynamic(url("admin/pending-dielines/{$dt->serial}"), 'View Dieline', '#519d23', 'voyager-eye', '') !!}
                    @endif
                    @if ($dt->send_to_dieline == 5 && checkUserRoles('admin', 'sales'))
                        <li>
                            <button data-url='{{ url("admin/pdfs/{$dt->serial}/approve") }}'
                                class="btn btn-success approveArtwork"
                                style="text-decoration: none;font-size: 12px;padding: 3px 20px;margin-top: 1px;margin-bottom: -4px;background: #2ea58a;margin-left: -1px;"
                                data-toggle="modal" data-target="#approvePdfModal">
                                <i class="voyager-eye"></i><span> Approve</span>
                            </button>
                        </li>
                    @endif

                    @if (in_array($dt->send_to_dieline, [3, 4, 5]) && checkUserRoles('admin', 'dieline'))
                        @if ($dt->dxf_file1 != null)
                            {!! buttonDynamic(
                                url("admin/download-dxf/{$dt->serial}/1"),
                                'Download Die 1',
                                'red',
                                'voyager-download',
                                'target="_blank"',
                            ) !!}
                        @endif
                        @if ($dt->dxf_file2 != null)
                            {!! buttonDynamic(
                                url("admin/download-dxf/{$dt->serial}/2"),
                                'Download Die 2',
                                'red',
                                'voyager-download',
                                'target="_blank"',
                            ) !!}
                        @endif
                        @if ($dt->dxf_file3 != null)
                            {!! buttonDynamic(
                                url("admin/download-dxf/{$dt->serial}/3"),
                                'Download Die 3',
                                'red',
                                'voyager-download',
                                'target="_blank"',
                            ) !!}
                        @endif
                    @endif
                @endif
            </ul>
        </div>
    </td>

</tr>
