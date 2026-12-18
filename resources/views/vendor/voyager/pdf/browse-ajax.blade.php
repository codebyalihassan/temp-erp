@extends('voyager::master')

@php  $expensehead=new App\Pdf(); @endphp
@can('browse', $expensehead)
    @section('page_title', 'Share & Approve')
@section('page_header')
    <style>
        .table {
            min-height: 10vh;
        }

        .progress-bar {
            position: relative;
            width: 150px;
            height: 18px;
            background-color: #5c5f60;
            border-radius: 5px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            width: 0%;
            transition: width 0.5s ease-in-out;
        }

        .progress-bar-text {
            position: absolute;
            width: 100%;
            top: 0;
            text-align: center;
            line-height: 18px;
            color: #fff;
            font-weight: bold;
        }

        .tooltips {
            position: relative;
            color: red;
            font-weight: bold;
            font-style: italic;
        }

        .tooltips .tooltiptext {
            visibility: hidden;
            width: 400px;
            background-color: #555;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px 0;
            position: absolute;
            z-index: 1;
            top: 100%;
            right: 50%;
            margin-left: -60px;
        }

        .tooltips:hover .tooltiptext {
            visibility: visible;
        }

        .custom-loader {
            position: relative;
        }

        .loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 6px solid #22a7f0;
            border-top: 6px solid #262d33;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .fileVersionBtn {
            background-color: #f44336;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .tab-link {
            color: #333;
            font-weight: bold;
            text-decoration: none;
            padding: 10px;
            border-radius: 5px;
        }

        .tab-link .badge {
            background-color: #ccc;
            color: #fff;
            padding: 2px 5px;
            margin-left: 5px;
        }

        .filter-select {
            color: #38b0f1;
            font-weight: bold;
            width: 154px;
            height: 36px;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
        }

        .modal-footer {
            justify-content: flex-end;
        }

        .start-button {
            background: linear-gradient(45deg, #4CAF50, #66BB6A);
        }

        .start-button:hover {
            background: linear-gradient(45deg, #66BB6A, #81C784);
        }

        .hold-button {
            background: linear-gradient(45deg, #FF9800, #FFB74D);
        }

        .hold-button:hover {
            background: linear-gradient(45deg, #FFB74D, #FFCC02);
        }

        .resume-button {
            background: linear-gradient(45deg, #2196F3, #64B5F6);
        }

        .resume-button:hover {
            background: linear-gradient(45deg, #64B5F6, #90CAF9);
        }

        .complete-button {
            background: linear-gradient(45deg, #9C27B0, #BA68C8);
        }

        .complete-button:hover {
            background: linear-gradient(45deg, #BA68C8, #CE93D8);
        }

        /* Compact Button Row */
        .compact-buttons {
            display: flex;
            justify-content: center;
            gap: 5px;
            /*flex-wrap: wrap;*/
        }

        .compact-button {
            padding: 8px 12px;
            border: none;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
        }

        .compact-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        #customersTable th{
            border: 1px solid #ccc;
            padding: 12px;
            font-weight: bold;
            text-align: left;
            background-color: #333;
            color: #fff;
            font-family: Arial, sans-serif;
        }
    </style>

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-upload"></i>
                    Share & Approve
                </p>
                @if (checkUserRoles('admin', 'sales'))
                    <a href="{{ url('admin/pdfs/create') }}" class="btn btn-success btn-add-new"
                        style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                        <i class="voyager-plus"></i> <span>Request Dieline</span>
                    </a>
                    <a href="{{ url('admin/pending-designs/create') }}" class="btn btn-success btn-add-new"
                        style="box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25);">
                        <i class="voyager-plus"></i> <span>Request Design Manual</span>
                    </a>
                @endif

            </div>
            <div class="col-md-6" style="margin-bottom: 0px">

                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif

                @if ($message = Session::get('danger'))
                    <div class="alert alert-danger alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    </div>
@stop
@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered" style="border-radius: 10px">
                    <input type="hidden" name="startDate" id="startDate" value="{{ @$datefilter }}" class="date-picker" />
                    <div class="panel-body">
                        <ul class="nav nav-tabs" id="myTab"
                            style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px; border-radius: 25px; box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                            @foreach ($tabData as $key => $singletab)
                                <li class="data-tab-heading" data-browse="{{ $key }}" data-tab="{{ $key }}" style="margin-right: 10px;">
                                    <a data-toggle="tab" href="#{{ $key }}"
                                        style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                        {{ $singletab }}
                                        <span class="counter"
                                            style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                    </a>
                                </li>
                            @endforeach
                            <li>
                                <select id="date_filter" class="filter-select" onchange="getTabData()">
                                    @foreach (array_keys(dateFilters()) as $filter)
                                        <option value="{{ $filter }}"
                                            {{ request('date_filter') === $filter ? 'selected' : '' }}>
                                            {{ ucwords(str_replace('_', ' ', $filter)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </li>
                        </ul>

                        <div id="loader-container" class="custom-loader"></div>
                        {{-- <div class="tab-content" style="margin-top: 10px; border-radius: 5px"></div> --}}
                        <div class="table-responsive" style="margin-top: 10px; border-radius: 5px">
                            <table id="customersTable" class="table table-hover shareapprovetable" style="width:100%">
<thead>
                                <tr style="background-color: #f2f2f2;">
                                    <th data-key="rep">
                                        Representative
                                    </th>
                                    <th data-key="id">
                                        ID
                                    </th>
                                    <th data-key="invoice">
                                        Invoice
                                    </th>
                                    <th data-key="order_no">
                                        Order No
                                    </th>
                                    <th data-key="customer">
                                        Customer
                                    </th>
                                    <th data-key="job">
                                        Job
                                    </th>
                                    <th data-key="designer">
                                        Designer
                                    </th>
                                    <th data-key="design">
                                        Design
                                    </th>
                                    <th data-key="preview">
                                        Preview
                                    </th>
                                    <th data-key="country">
                                        Country
                                    </th>
                                    <th data-key="created_at">
                                        Created At
                                    </th>

                                        <th data-key="approved_at">
                                            Approved At
                                        </th>
                                    <th data-key="status">
                                        Status
                                    </th>
                                        <th data-key="progress">
                                            Progress
                                        </th>
                                    <th data-key="actions" class="actions text-right"
                                        style="border: 1px solid #ccc; padding: 12px; color: #fff; background-color: #333; font-weight: bold; ">
                                        {{ __('voyager::generic.actions') }} </th>
                                </tr>
</thead>
<tbody>
    
</tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Artwork Modal -->
    <div class="modal fade" id="approvePdfModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title alert alert-success">Approve Artwork</h4>
                </div>
                <form id="approvePdfModalForm" method="post">
                    @csrf
                    <div class="modal-body d-flex justify-content-end gap-10">
                        <div id="fire" class="fire">
                            <div class="col-md-6">
                                <label for="name" class="font-weight-bold">Proof: <span class="color">*</span></label>
                            </div>
                            <div class="col-sm-12 d-flex position-relative">
                                <input type="file" accept="image/*" class="imageInput" />
                                <progress value="0" max="100" id="progressBar"></progress>
                                <input type="hidden" name="proof" class="image-url-input" />
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-10">
                        <button type="submit" class="btn btn-success">Approve</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Download File Modal -->
    <div class="modal fade" id="downloadFileModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true"></span>
                    </button>
                    <h4 class="modal-title alert alert-danger">Download File Version</h4>
                </div>
                <div class="modal-body">
                    <div id="downloadButtonsV"></div>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-10">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Revision Modal -->
    <div class="modal fade" id="revisionModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true"></span>
                    </button>
                    <h4 class="modal-title alert alert-warning">Revision</h4>
                </div>
                <form method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Comment</label>
                            <textarea class="form-control" name="revision"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-10">
                        <button type="submit" class="btn btn-warning">Revision</button>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('vendor.voyager.models.change-designer')

@endsection
@else
@include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
<script>
    $(document).on('change', '.changestatus', handleChangeStatus);
    $(document).ready(setupCheckboxes);
    $(document).ready(setupDeleteCustom);
    $(document).on('click', '.compact-button', function(e) {
        const button = e.currentTarget
        const icon = button.querySelector('i');
        const originalClass = icon.className;
        icon.className = 'fas fa-spinner fa-spin';
        const serial = button.closest("tr").getAttribute("data-serial")
        console.log("serial", serial)
        const status = button.title.toLowerCase()
        console.log("status", status)
        $.ajax({
            url: `/admin/pdfs/${serial}/change-job-status/${status}`,
            type: 'post',
            success: function(response) {
                console.log("response", response)
                if (response.status === "success") {
                    toastr.success(response.message)
                } else {
                    toastr.error(response.message)
                }
                getTabData()
            },
            error: function() {}
        })
        setTimeout(() => {
            icon.className = originalClass;
        }, 1000);
    });

    function handleChangeStatus() {
        const selection = $(this).find('option:selected');


        const request = $(selection).attr("data-request")
        const isRequestFor = request === "1" ? 1 : 0
        var resourceId = selection.data('id');
        var newStatus = $(this).val();

        if (newStatus === "") {
            alert("Please Select Status");
        } else {
            let goOn
            let comments = ""
            const askReason = this.classList.contains("ask-reason")
            if (askReason) {
                comments = prompt("Enter Reason")
                goOn = comments !== null
            } else {
                goOn = confirm("Are you sure you want to proceed?")
            }
            let data = {
                status: newStatus,
                isRequestFor: isRequestFor,
                comments: comments
            }
            const design_status = selection.data('design_status');
            if (design_status) {
                data = {
                    ...data,
                    design_status: design_status
                }
            }
            if (goOn) {
                $.ajax({
                    url: `/admin/pdfs/${resourceId}/change-status`,
                    type: 'post',
                    data: data,
                    success: function(response) {
                        console.log("response", response)
                        if (response.status === "success") {
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                        }
                        getTabData()
                    },
                    error: function() {}
                });
            }
        }

    }

    function setupCheckboxes() {
        $('.all').click(toggleCheckboxes('.designermain', show1));
        $('.all2').click(toggleCheckboxes('.salesmain', show2));
        $('.check_status').click(function() {
            $('.all').prop('checked', false);
            show1();
        });
        $('.check_status2').click(function() {
            $('.all').prop('checked', false);
            show2();
        });
    }

    function toggleCheckboxes(targetClass, callback) {
        return function() {
            var thischeck = $(this).prop('checked');
            $(targetClass).prop('checked', thischeck);
            callback();
        };
    }

    function setupDeleteCustom() {
        $('.deleteCustom').click(function() {
            var id = $(this).attr('dataid');
            $('#deleteid').val(id);
            $('#myModal').modal('show');
        });
    }

    function show1() {
        $('.check_status2').prop('checked', false);
        toggleVisibility('.check_status', '.tab-pane', 'show');
    }

    function show2() {
        $('.check_status').prop('checked', false);
        toggleVisibility('.check_status2', '.tab-pane', 'show');
    }

    function toggleVisibility(checkboxClass, targetClass, action) {
        $(checkboxClass).each(function() {
            var thischeck = $(this).prop('checked');
            var name = $(this).attr('name').replace(' ', '');
            $(this).closest(targetClass).find('.' + name).toggle(thischeck);
            console.log(action + " " + name);
        });
    }

    function myFunction(copyText) {
        console.log(copyText);
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val(copyText).select();
        document.execCommand("copy");
        $temp.remove();
        toastr.success('Copied to clip board');
    }

    var current_tab;

    $(document).ready(function() {
        // getTabData('progress');
        current_tab = 'progress';
    });

    function getTabData(tab_data = null) {
        showLoader();
        const dataTabHeadings = document.querySelectorAll(".data-tab-heading");
        if (tab_data) {
            // setActiveTab(tab_data, dataTabHeadings);
        } else {
            tab_data = getActiveTab(dataTabHeadings)
        }
        console.log("tab_data", tab_data)

        const urlParams = new URLSearchParams(window.location.search);
        let paramsArray = [];
        urlParams.forEach((value, key) => {
            paramsArray.push(`${key}=${encodeURIComponent(value)}`);
        });
        let url = `${baseURL}/admin/pdfs/get/tab-data`;
        if (paramsArray.length > 0) {
            url += '?' + paramsArray.join('&');
        }

        const dateFilter = document.getElementById("date_filter").value;

        $.ajax({
            type: 'POST',
            url: url,
            data: {
                tab_data: tab_data,
                date_filter: dateFilter
            },
            success: function(response) {
                updateTabCounts(response?.counts);
                updateTabContent(response.html);
            },
            error: function(error) {
                console.error('Error:', error);
            },
            complete: function() {
                hideLoader();
                $('.data-tab-heading').css('pointer-events', 'auto');
            }
        });
    }

    function setActiveTab(tab_data) {
        const dataTabHeadings = document.querySelectorAll(".data-tab-heading");
        dataTabHeadings.forEach((dataTabHeading) => {
            const browse = dataTabHeading.getAttribute("data-browse");
            if (browse === tab_data) {
                dataTabHeading.classList.add("active");
            } else {
                dataTabHeading.classList.remove("active");
            }
        });
    }

    function getActiveTab(dataTabHeadings) {
        let tab_data;
        dataTabHeadings.forEach((dataTabHeading) => {
            if (dataTabHeading.classList.contains("active")) {
                tab_data = dataTabHeading.getAttribute("data-browse")
                return true
            }
        });
        return tab_data
    }

    function updateTabCounts(counts) {
        for (let key in counts) {
            if (counts.hasOwnProperty(key)) {
                const element = document.querySelector(`[data-browse="${key}"]`);
                const span = element.querySelector("span");
                span.textContent = counts[key];
            }
        }
    }

    function updateTabContent(html) {
        let content_tab = $('.tab-content');
        content_tab.html(html);
        content_tab.find('div.tab-pane').addClass('active');
    }

    $(document).on('click', '.data-tab-heading', function() {
        if (!$(this).hasClass('die-line')) {
            let tab_data = $(this).attr('data-browse');
            if (tab_data != current_tab) {
                getTabData(tab_data);
                $('.data-tab-heading').css('pointer-events', 'none');
                $('.tab-content').html('');
                current_tab = tab_data;
            }
        }
    });

    $(document).on('click', '.approveArtwork', function() {
        const url = $(this).data("url");
        $("#approvePdfModalForm").attr('action', url);
    });

    function showLoader() {
        $("#loader-container").css('height', '60px');
        var loaderHtml = '<div class="loader"></div>';
        $("#loader-container").append(loaderHtml);
    }

    function hideLoader() {
        $("#loader-container").css('height', '0px');
        $("#loader-container").empty();
    }


    $(document).ready(function() {
        console.log('Document ready, starting initialization...');
        // try {
        // Initialize everything
        initializeDataTable();
        // } catch (error) {
        //     console.error('Error during initialization:', error);
        //     console.error('Error stack:', error.stack);
        // }
    });
    let dataTable;
    // Initialize DataTable
    function initializeDataTable() {
        console.log('Starting DataTable initialization...');
        // try {
        let tab = $(".data-tab-heading.active").data("tab");
        if (!tab) {
            tab = "progress";
            setActiveTab(tab);
        }
        const urlParams = new URLSearchParams(window.location.search);
        const urlParamsArray = [];
        urlParams.forEach((value, key) => {
            urlParamsArray.push(`${key}=${value}`);
        });
        const url = `/admin/pdfs/get/tab-data?${urlParams.toString()}`;
        console.log("url", url);

        console.log('Getting columns...');
        const columns = getDataTableColumns();
        console.log('Columns:', columns);

        console.log('About to create DataTable...');
        try {
            dataTable = $('#customersTable').DataTable({
                processing: true,
                serverSide: true, // Enable server-side processing for pagination
                ajax: {
                    url: url,
                    type: 'GET',
                    data: function(d) {
                        // Get the current active tab dynamically each time
                        const currentTab = $(".data-tab-heading.active").data("tab");
                        d.tab = currentTab;
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX Error:', error, thrown);
                        console.error('Response:', xhr.responseText);
                    }
                },

                columns: columns, // Use the stored columns variable
                order: [
                    [0, 'desc']
                ],
                pageLength: 25,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ],
                language: {
                    processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                    emptyTable: "No customer found",
                    info: "Showing _START_ to _END_ of _TOTAL_ customers",
                    infoEmpty: "Showing 0 to 0 of 0 customers",
                    infoFiltered: "(filtered from _MAX_ total customers)",
                    lengthMenu: "Show _MENU_ customers per page",
                    search: "Search:",
                    zeroRecords: "No matching customers found"
                },
                // Clear table when processing starts
                preDrawCallback: function(settings) {
                    // Clear table when processing starts
                    if (settings.bProcessing || settings.ajax) {
                        $('#customersTable tbody').empty();
                    }
                },
                drawCallback: function(settings) {
                    // Reinitialize tooltips and other Bootstrap components
                    $('[data-bs-toggle="tooltip"]').tooltip();

                    // Debug: Log the data structure
                    console.log('DataTable settings:', settings);
                    if (settings.json && settings.json.data) {
                        const overAllCounts = settings.json.overAllCounts;
                        $(".data-tab-heading").each(function(index, tab) {
                            const tabData = $(tab).data("tab");
                            const count = overAllCounts[tabData];
                            $(tab).find("span.counter").text(count);
                        });
                    }
                }
            });
            console.log('DataTable created successfully');
        } catch (error) {
            console.error('Error creating DataTable:', error);
            console.error('Error stack:', error.stack);
        }
    }
    // Refresh DataTable
    function refreshTable() {
        if (dataTable) {
            dataTable.ajax.reload();
        }
    }
</script>
@stop
