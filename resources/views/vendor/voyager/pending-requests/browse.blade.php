@extends('voyager::master')
@php  $pendingRequests = new App\PendingRequest(); @endphp
@can('browse', $pendingRequests)
    @section('page_header')
        <h1 class="page-title">
            <i class="voyager-people"></i> Requests
        </h1>
        @if (checkUserRoles('sales', 'admin'))
            <button class="btn btn-warning " data-toggle="modal" data-target="#productRequestModel">Request For Product</button>
            <button class="btn btn-success " data-toggle="modal" data-target="#finishRequestModel">Request For Finish</button>
            <button class="btn btn-danger " data-toggle="modal" data-target="#materialRequestModel">Request For Material</button>
        @endif
        <style>
            .addRequestModal .mb-3{
                margin-bottom: 5px !important;
            }
            .module-name {
                font-size: 16px;
                padding: 8px 12px;
                border-radius: 12px;
                font-style: italic;
            }

            .module-finish {
                background-color: #2ecc71 !important;
            }

            .module-product {
                background-color: #f39c12 !important;
            }

            .module-material {
                background-color: #fa2a00 !important;
            }

            .image-preview-container {
                text-align: center;
                margin: 10px 0;
            }

            .image-preview-container img {
                max-width: 300px;
                max-height: 300px;
                border: 1px solid #ddd;
                border-radius: 5px;
                padding: 5px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                transition: transform 0.2s ease;
            }

            .image-preview-container img:hover {
                transform: scale(1.02);
                cursor: pointer;
            }

            .image-info {
                margin-top: 5px;
                font-size: 12px;
                color: #666;
                background: #f8f9fa;
                padding: 5px 10px;
                border-radius: 3px;
                display: inline-block;
            }
        </style>

    @stop

    @section('content')

        <div class="page-content browse container-fluid">
            @include('voyager::alerts')
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    @foreach(["pending","approved","rejected"] as $key => $status)
                                        <li class="{{$status == "pending" ? "active" : ""}} data-tab-heading" data-tab="{{$key}}"
                                            style="margin-right: 10px; cursor: pointer;" onclick="handleTabs(this)">
                                            <a style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{ucfirst($status)}}
                                                <span class="counter"
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">(0)</span>
                                            </a>
                                        </li>
                                    @endforeach
                            </ul>
                            @if (session('success'))
                                <div class="text-success">{{ session('success') }}</div>
                            @endif
                            @if (session('error'))
                                <div class="text-danger">{{ session('error') }}</div>
                            @endif
                            <div class="table-responsive">
                                <div id="delete-emp" class="text-danger"></div>
                                <table id="pendingRequestDataTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $column)
                                                @php $key = $column;  @endphp
                                                @if ($column == 'id')
                                                    @php $column = "#";@endphp
                                                @endif

                                                <th data-key="{{ $key }}">{{ ucwords(str_replace('_', ' ', $column)) }}
                                                </th>
                                            @endforeach
                                            <th class="actions text-right dt-not-orderable">Actions</th>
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
        <div id="pendingRequestsView"></div>
        @include('vendor.voyager.pending-requests.finish-request-modal')
        @include('vendor.voyager.pending-requests.product-request-modal')
        @include('vendor.voyager.pending-requests.material-request-modal')
    @stop


    @section('javascript')


        <script>
            $(document).ready(function() {
                const newRowForDimension = document.getElementById('newRowForDimension');
                const file = document.getElementById("file");
            });


            function addDimension(element) {
                const number = parseInt(element.value);
                let x = 1;
                let html = '';
                const dimensions = dimensionNames();
                while (x <= number) {
                    html +=
                        `<div class="col-md-3"><label>Dimension ${x}</label><input type="text" name="dimension_name[]" class="form-control" value="${dimensions[x]}"></div>`;
                    x++;
                }
                document.getElementById('newRowForDimension').innerHTML = html;
            }

            function handleTabs(tab) {
                $(tab).addClass('active');
                $("li.data-tab-heading").not(tab).removeClass('active');
                loadTable();
            }

            function dimensionNames() {
                return {
                    1: "L",
                    2: "W",
                    3: "H",
                    4: "G",
                    5: "TD",
                    6: "BD",
                    7: "",
                    8: "",
                    9: "",
                    10: ""
                };
            }
            let dataTable;
            initializeDataTable();

            function initializeDataTable() {
                const url = '/admin/pending-requests/get/data-tables?tz={{ auth()->user()->displayTimezone() }}';
                const columns = getDataTableColumns();
                try {
                    dataTable = $('#pendingRequestDataTable').DataTable({
                        processing: true,
                        serverSide: true,
                        paging: true,
                        ajax: {
                            url: url,
                            type: 'GET',
                            cache: false,
                            data: function(d) {
                                const tab = $("li.data-tab-heading.active").data('tab');
                                d.tab = tab;
                            },
                            error: function(xhr, error, thrown) {
                                console.error('DataTable AJAX Error:', error, thrown);
                                console.error('Response:', xhr.responseText);
                            }
                        },
                        columns: columns,
                        order: [
                            [0, 'desc']
                        ],
                        pageLength: 10,
                        lengthMenu: [
                            [10, 25, 50, 100],
                            [10, 25, 50, 100]
                        ],
                        language: {
                            processing: '<div class="spinner-border spinner-border-sm" role="status"></div> Processing...',
                            emptyTable: "No request found",
                            info: "Showing _START_ to _END_ of _TOTAL_ requests",
                            infoEmpty: "Showing 0 to 0 of 0 requests",
                            infoFiltered: "(filtered from _MAX_ total requests)",
                            lengthMenu: "Show _MENU_ requests per page",
                            search: "Search:",
                            zeroRecords: "No matching requests found"
                        },
                        drawCallback: function(settings) {
                            $('.toggleswitch').bootstrapToggle();
                            const overAllCounts = settings.json.overAllCounts;
                            $("li.data-tab-heading").each(function(index, tab) {
                                const tabData = $(tab).data('tab');
                                const count = overAllCounts[tabData];
                                $(tab).find("span.counter").text(`(${count})`);
                            });
                        }
                    });
                } catch (error) {
                    console.error('Error creating DataTable:', error);
                    console.error('Error stack:', error.stack);
                }
            }

            function getDataTableColumns() {

                let columns = []
                $("#pendingRequestDataTable").find("thead").find("tr th").each(function(index, element) {
                    const key = element.getAttribute("data-key")

                    if (key !== undefined && key !== null) {
                        columns.push({
                            data: key
                        });
                    }
                })
                columns.push({
                    data: 'actions',
                    orderable: false,
                    searchable: false
                });
                return columns;
            }

            $(document).on('click', '.change-status-request', function(e) {
                e.preventDefault();
                const status = $(this).data('status');
                const id = $(this).data('id');
                const url = '/admin/pending-requests/status-update/' + id;
                
                const selectedProducts = [];
                $('.product-checkbox:checked').each(function() {
                    var prodId = $(this).val();
                    var selectType = $(this).closest('.checkbox-row').find('.product-select-type').val() || '';
                    selectedProducts.push({
                        'id': prodId,
                        'select_type': selectType
                    });
                });

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        'status': status,
                        'selected_products': selectedProducts,
                    },
                    success: function(response) {
                        if (response.status === "success") {
                            toastr.success(response.message)
                            $(".modal").modal("hide")
                            loadTable()
                        } else {
                            toastr.error(response.message)
                        }
                    },
                    error: function(xhr, status, error) {

                    },
                })
            });
            $(document).on("submit", '.addRequestForm', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const formData = new FormData(this);
                $.ajax({
                    url: '/admin/pending-requests' + (id ? `/${id}` : ''),
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        console.log("response", response)
                        if (response.status === "success") {
                            toastr.success(response.message)
                            $(".modal").modal("hide")
                            loadTable()
                        } else {
                            toastr.error(response.message)
                        }
                    },
                    error: function(xhr, status, error) {

                        taostr.error(xhr.responseText)
                    },
                })
            });

            function loadTable() {
                dataTable.ajax.reload();
                resetForms()
            }

            $(document).on('click', '.view-request-btn', function(e) {
                showCustomLoaderMaster();
                e.preventDefault();
                const id = $(this).data('id');
                const url = `/admin/pending-requests/${id}`;
                loadModal(url)
            });

            $(document).on('click', '.edit-request-btn', function(e) {
                showCustomLoaderMaster();
                e.preventDefault();
                const id = $(this).data('id');
                const url = `/admin/pending-requests/${id}/edit`;
                loadModal(url)
            });

            $(document).on('click', '.upload-image-btn', function(e) {
                showCustomLoaderMaster();
                e.preventDefault();
                const id = $(this).data('id');
                const url = `/admin/pending-requests/${id}/upload-image`;
                loadModal(url)
            });

            $(document).on('change', 'input[type="file"]', function(e) {
                const file = e.target.files[0];
                console.log("file", file)
                const base64Input = e.target.closest("form").querySelector('input[name="image_base64"]');
                if (file) {
                    const imagePreview = e.target.closest("form").querySelector('.image-preview');
                    imagePreview.style.display = 'block';
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const base64Image = e.target.result;
                        imagePreview.querySelector('img').src = base64Image;
                        base64Input.value = base64Image;
                    };
                    reader.readAsDataURL(file);
                }
            })

            function loadModal(url) {
                $.ajax({
                    url: url,
                    type: 'GET',
                    success: function(response) {
                        if (response.status === "success") {
                            $('#pendingRequestsView').html(response.view);
                            const modal = $(document).find(".viewRequestModal")
                            modal.find(".select2").select2()
                            modal.modal("show");
                        } else {
                            toastr.error(response.message)
                        }
                    },
                    error: function(xhr, status, error) {
                        toastr.error(xhr.responseText)
                    },
                    complete: function() {
                        hideCustomLoaderMaster();
                    }
                });
            }

            function resetForms() {
                $(".modal").modal("hide")

                // Reset all forms
                $(".addRequestForm").each(function(index, form) {
                    form.reset();

                    // Clear image base64 input
                    const imageBase64Input = form.querySelector('input[name="image_base64"]');
                    if (imageBase64Input) {
                        imageBase64Input.value = "";
                    }

                    // Hide image preview
                    const imagePreview = form.querySelector('.image-preview');
                    if (imagePreview) {
                        imagePreview.style.display = "none";
                    }

                    // Clear dimension name inputs
                    const dimensionNameInputs = form.querySelectorAll('input[name="dimension_name"]');
                    dimensionNameInputs.forEach(input => {
                        input.value = "";
                    });

                    // Clear dimension fields container
                    const newRowForDimension = form.querySelector('#newRowForDimension');
                    if (newRowForDimension) {
                        newRowForDimension.innerHTML = '';
                    }


                    // Clear file input
                    const fileInput = form.querySelector('input[type="file"]');
                    if (fileInput) {
                        fileInput.value = '';
                    }
                });
            }

            $(document).on('show.bs.modal', '.addRequestForm', function(e) {
                const id = e.target.id
                if (id) {
                    resetForms()
                }
            })
            
            // Handle finish checkbox change - show/hide select_type dropdown
            $(document).on('change', '.finish-checkbox', function() {
                const selectTypeDropdown = $(this).closest('.finish-option-item').find('.finish-select-type');
                
                if ($(this).is(':checked')) {
                    selectTypeDropdown.show();
                } else {
                    selectTypeDropdown.hide();
                    selectTypeDropdown.val('selected'); // Reset to default
                }
            });
            
            // Initialize checkbox states on modal show
            $(document).on('shown.bs.modal', '.viewRequestModal', function() {
                $('.finish-checkbox').each(function() {
                    const selectTypeDropdown = $(this).closest('.finish-option-item').find('.finish-select-type');
                    if ($(this).is(':checked')) {
                        selectTypeDropdown.show();
                    } else {
                        selectTypeDropdown.hide();
                    }
                });
            });
            
            // Save selected finishes
            $(document).on('click', '#saveFinishesBtn', function(e) {
                e.preventDefault();
                
                const requestId = $(this).data('request-id');                                                           
                const selectedFinishes = {};
                
                // Collect all checked finishes with their select types
                $('.finish-checkbox:checked').each(function() {
                    const finishId = parseInt($(this).data('finish-id'));
                    const selectType = $(this).closest('.finish-option-item').find('.finish-select-type').val();
                    console.log("finishId", finishId, selectType);
                    selectedFinishes[finishId] = {
                        enabled: true,
                        select_type: selectType ?? ""
                    };
                });
                
                const submitBtn = $(this);
                const originalText = submitBtn.html();
                submitBtn.prop('disabled', true).html('<i class="voyager-refresh voyager-animate-spin"></i> Saving...');
                
                $.ajax({
                    url: `/admin/pending-requests/${requestId}/save-selected-finishes`,
                    type: 'POST',
                    data: {
                        selected_finishes: selectedFinishes,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            toastr.success(response.message || 'Finishes saved successfully');
                            // Reload table after saving finishes
                            setTimeout(function() {
                                loadTable();
                                $('.viewRequestModal').modal('hide');
                            }, 1000);
                        } else {
                            toastr.error(response.message || 'Error saving finishes');
                        }
                    },
                    error: function(xhr) {
                        var errorMessage = 'An error occurred while saving finishes';
                        if(xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        toastr.error(errorMessage);
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html(originalText);
                    }
                });
            });
        </script>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
