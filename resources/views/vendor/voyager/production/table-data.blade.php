<table id="example" class="table table-responsive table-hover" style="width: 100%">
    <thead class="table-head">
        <tr>
            <th>Representative</th>
            <th>
                ID
            </th>
            <th>
                Invoice ID
            </th>
            <th>
                Order No
            </th>
            <th>
                Customer Name
            </th>
            <th>
                Job Name
            </th>
            <th>
                Designer
            </th>
            <th>
                URL
            </th>
            <th>
                Created_at
            </th>
            <th>
                Approved_at
            </th>
            <th>
                Status
            </th>
            <th>
                Country
            </th>
            <th>
                Comments
            </th>
            <th>
                Revisions
            </th>
            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($artworks as $artwork)

            <tr id="myTable"
                class="{{ str_replace(' ', '', @$artwork->designer->name) }} {{ str_replace(' ', '', @$artwork->sale->name) }}">
                <td>{!! getUserProfileIcon($artwork->sale) !!}</td>
                <td class="serial" style="text-align: center;">
                    <button type="button" class="btn btn-sm copy-serial-btn"
                        data-serial="{{ $artwork->serial }}" title="Click to copy serial">
                        Copy
                    </button>
                    <span style="display:none;">{{ $artwork->serial }}</span>
                </td>
                <td>
                    {{ @$artwork->invoice_detail->invoice_main->inv_ref  ?? @$artwork->invoice_id }}
                </td>
                <td>
                    {{ @$artwork->usCustomerOrder->order_ref }}
                    @if (checkUserRoles('admin', 'developer') && !empty(@$artwork->usCustomerOrder->queryDetail->main->p_id))
                        <br>
                        <span style="background-color: orangered;padding: 3px 8px;font-weight: 600;color: white;border-radius: 16px;font-size:11px;">Duplicate</span>
                    @endif
                </td>
                <td>
                    {{ @$artwork->customer->company_name }}
                </td>
                <td>
                    <a target="_blank" style="text-decoration: none; color: #000;" href="{{ url("admin/pdfs/{$artwork->serial}/view_order") }}">{{ $artwork->name }}</a>
                </td>
                <td>
                    {{ @$artwork->designer->name }}
                </td>
                <td>
                    <a target="_blank" style="text-decoration: none; color: #000;" href="https://approve.print247.us/pdf/approve/{{ @$artwork->serial }}"><i
                            class="fa-solid fa-external-link"></i></a> &nbsp;
                    <a class="copyLink" style="cursor: pointer !important;"
                        data-action="https://approve.print247.us/pdf/approve/{{ @$artwork->serial }}"><i
                            class="fas fa-clipboard"></i>Copy Link</a>
                </td>
                <td>
                    {{ @$artwork->created_at }}
                </td>
                <td>
                    @if ($artwork->status == 1 && @$artwork->approve)
                        {{ date('m-d-Y H:i:s', strtotime($artwork->approve->created_at)) }}
                    @endif
                </td>
                <td>
                    @if ($artwork->ap_status == 1)
                        @if ($artwork->cloud_source_file != null)
                            <select class="form-control changestatus" name="changestatus"
                                style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                                <option value="">Please Select</option>
                                <option data-id="{{ $artwork->id }}" value="2">Complete Task</option>
                            </select>
                        @endif
                    @elseif($artwork->ap_status == 2)
                        Task Completed
                    @else
                        <span class="text-danger" style="font-weight: bold;">Pending</span>
                    @endif
                </td>
                <td style="font-weight: bold;">
                    @if (@$artwork->invoice_detail->expected_country)
                        {{ strtoupper($artwork->invoice_detail->expected_country) }}
                    @endif
                </td>
                <td>
                    @php
                        $revisions = $artwork->revision
                            ->pluck('description', 'created_at')
                            ->toArray();
                    @endphp
                    @if ($revisions)
                        @php
                            $revArr = [];
                            foreach ($revisions as $created_at => $des) {
                                $revArr[] =
                                    '<span style="color: #38b0f1;">' .
                                    $created_at .
                                    '</span>: ' .
                                    $des;
                            }
                            $revisionText = implode(',<br>', $revArr);
                        @endphp
                        <span class="tooltips">Comments
                            <span class="tooltiptext">
                                {!! $revisionText !!}
                            </span>
                    @else
                        <span class="tooltips-no ">No Comments</span>
                    @endif
                </td>
                <td>
                    @php
                        $qcReverseLogs = $artwork->qcReverseLogs ?? collect();
                    @endphp
                    @if ($qcReverseLogs->count() > 0)
                        <button class="btn btn-sm btn-warning view-qc-logs-btn" 
                                data-id="{{ $artwork->id }}"
                                data-order="{{ @$artwork->usCustomerOrder->order_ref }}"
                                data-serial="{{ $artwork->serial }}">
                            Revisions ({{ $qcReverseLogs->count() }})
                        </button>
                    @else
                        <span style="color: #999;">No Logs</span>
                    @endif
                </td>
                <td class="no-sort no-click text-right" id="bread-actions">
                    <div class="dropdown">
                        <button class="btn dropdown-toggle" type="button" data-toggle="dropdown">Actions
                            <span class="caret"></span></button>
                        <ul class="dropdown-menu">
                            <li>
                                <a href='{{ url("admin/pdfs/{$artwork->serial}/view_order") }}'
                                    class="btn btn-success">View Order</a>
                            </li>
                            <li>
                                <button data-serial='{{ $artwork->serial }}'
                                    class="btn btn-danger pdfFileVersionBtn">Download Design File</button>
                            </li>
                            @if (!checkUserRoles('manager'))
                                @if ($artwork->ap_status < 2 || checkUserRoles('admin'))
                                    @if (!$artwork->cloud_source_file)
                                        <li>
                                            <button data-id="{{ $artwork->id }}"
                                                data-action="{{ @$artwork->ap_status }}" style="background-color: #17a2b8;"
                                                class="btn btn-success upload-server-cloud">
                                                Upload Artwork Cloud
                                            </button>
                                        </li>
                                    @endif
                                    @if (!$artwork->server_source_file)
                                        <li>
                                            <button data-id="{{ $artwork->id }}"
                                                data-action="{{ @$artwork->ap_status }}" style="background-color: #17b8ab;"
                                                class="btn btn-success upload-server">
                                                Upload Artwork Server
                                            </button>
                                        </li>
                                    @endif
                                    @if (checkUserRoles('admin') && $artwork->change_artwork_status == 0 && $artwork->ap_status != 2)
                                        {{-- <li>
                                            <a href='{{ url("admin/productions/{$artwork->serial}/edit") }}'
                                                class="btn btn-success" style="background-color: #144981;">
                                                Artwork Change Request
                                            </a>
                                        </li> --}}
                                    @endif
                                    @if ($artwork->server_source_file || $artwork->cloud_source_file)
                                        <li>
                                            <button data-id="{{ $artwork->id }}"
                                                data-action="{{ @$artwork->ap_status }}" style="background-color: #601481;"
                                                class="btn btn-success remove-production-files">
                                                Remove Production File
                                            </button>
                                        </li>
                                    @endif
                                @endif
                                @if (checkUserRoles('design-manager','admin') && $artwork->ap_status == 2 && @$artwork->usCustomerOrder->new_status == 0)
                                    <li>
                                        <button data-id="{{ $artwork->serial }}"
                                            data-order="{{ @$artwork->usCustomerOrder->order_ref }}"
                                            data-action="{{ @$artwork->ap_status }}" style="background-color: #148169;"
                                            class="btn btn-success reverse-qc-btn">
                                            Reverse QC
                                        </button>
                                    </li>
                                @endif
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
