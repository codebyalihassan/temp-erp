@extends('voyager::master')

@php  $expensehead=new App\Pdf(); @endphp
@can('browse', $expensehead)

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
                color: #ffffff;
                font-weight: bold;
            }

            .tooltips {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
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

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
                top: 100%;
                right: 50%;
                margin-left: -60px;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
            }


            /* Larger and more attractive loader styles */
            .custom-loader {
                position: relative;
            }

            .loader {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                border: 6px solid #22a7f0;
                /* Green border color */
                border-top: 6px solid #262d33;
                /* Yellow border color for variety */
                border-radius: 50%;
                width: 60px;
                /* Larger size */
                height: 60px;
                /* Larger size */
                animation: spin 1s linear infinite;
            }

            .loader:after {
                background-color: transparent !important;
            }

            /* Improved keyframes for smoother rotation */
            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-upload"></i>
                        Query Wise Dieline {{ $query->order_ref }}
                    </p>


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
                        {{--                        <div class="field" style="display: flex"> --}}
                        {{--                            <label class="bold">Month</label> --}}
                        {{--                            <input name="startDate" id="startDate" value="{{@$datefilter}}" class="date-picker"/> --}}
                        {{--                        </div> --}}
                        <div class="panel-body">

                            <div id="loader-container" class="custom-loader">
                            </div>
                            <div class="tab-content" style="margin-top: 10px;border-radius: 5px">
                                @include('vendor.voyager.dieline.tab-content-data')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="approvePdfModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-success">
                            Approve Dieline
                        </h4>
                    </div>
                    <form id="approvePdfModalForm" method="post">
                        @csrf
                        <input type="hidden" name="is_dieline" value="yes">
                        <div class="modal-body" style="display:flex;gap:10px;margin-top: -24px">
                            <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire" data-dir="dieline">
                                <div class="col-md-12 ">

                                    <label class="font-weight-bold" for="name">Approve Image:<span
                                            class="color">*</span></label>
                                </div>

                                <div class="col-sm-12" style="    display: flex;position: relative;">
                                    <div>
                                        <input type='file' accept=".image/*" class='imageInput firebase-upload-file' >
                                        <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                        <progress style="width: 100%; margin-top: 5px;" value='0' max='100' id='progressBar'></progress>
                                    </div>
                                    <input type='hidden' class='image-url-input' name="proof">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                            <button type="submit" class="btn btn-success">Approve
                            </button>
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                            </button>

                        </div>
                    </form>
                </div>
            </div>
            <!-- /.modal-dialog -->
        </div>
        <div class="modal fade" id="uploadDieline">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning">
                            Add Dieline Pdf
                        </h4>
                    </div>
                    <form id="uploadDielineModalForm" method="post" action="{{ url('admin/add_diepdf') }}">
                        @csrf
                        <div class="modal-body" style="display:flex;gap:10px">
                            <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire" data-dir="dieline">
                                <div class="col-md-12 ">

                                    <label class="font-weight-bold" for="name">Pdf File:<span
                                            class="color">*</span></label>
                                </div>

                                <div class="col-sm-12" style="    display: flex;position: relative;">
                                    <div>
                                        <input type='file' class='imageInput firebase-upload-file' >
                                        <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                        <progress style="width: 100%; margin-top: 5px;" value='0' max='100' id='progressBar'></progress>
                                    </div>
                                    <input type='hidden' class='image-url-input' name="file">
                                    <input type='hidden' id='uploadDielineId' name="id">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                            <button type="submit" class="btn btn-warning">Submit
                            </button>
                            <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                            </button>

                        </div>
                    </form>
                </div>
            </div>
            <!-- /.modal-dialog -->
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        const allTabs = document.querySelectorAll(".data-tab-heading")
        $(function() {

            var d = new Date();
            var year = d.getFullYear();
            var month = d.getMonth();


            var range = "2019:" + year;

            $('.date-picker').datepicker({
                changeMonth: true,
                changeYear: true,
                showButtonPanel: true,
                yearRange: range,
                dateFormat: 'yy-m',
                onClose: function(dateText, inst) {
                    $(this).datepicker('setDate', new Date(inst.selectedYear, inst.selectedMonth, 1));
                }
            });
        });

        function updateDielineId(id) {
            $("#uploadDielineId").val(id)
        }

        $(document).on('change', '.changestatusdie', function(e) {
            var selection = $(this).find('option:selected');

            const td = e.target.closest("tr").querySelector("td.serial")
            const serial = td.textContent.trim()

            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();
            if (newStatus === "") {
                alert("Please Select Status");
                return;
            }

            var optionCheck = selection.data('check');
            var requireComments = false;
            if (optionCheck && optionCheck === 'comment') {
                requireComments = true;
            }
            if (typeof currentUserRoles !== 'undefined' && currentUserRoles.includes('dieline_supervisor') && (
                    newStatus == '0' || newStatus == '2')) {
                requireComments = true;
            }
            let data = {};
            let goOn = false;

            if (requireComments) {
                var comments = prompt('Please enter comments (required):');
                if (!comments || comments.trim() === '') {
                    alert('Comments are required to proceed.');
                    $(this).val("");
                    return;
                } else {
                    data = {
                        status: newStatus,
                        comments: comments
                    }
                    goOn = true;
                }
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    data = {
                        status: newStatus
                    }
                    goOn = true;
                } else {
                    $(this).val("");
                    console.log("Cancel clicked");
                }
            }

            if (goOn) {
                $.ajax({
                    url: `${baseURL}/admin/pending-dielines/${serial}/change-status`,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.status === "success") {
                            toastr.success(response.message)
                            location.reload()
                        } else {
                            toastr.error(response.message)
                        }
                        console.log("response", response)
                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                    }
                });
            }


        });


        $(document).ready(function() {
            $('.all').click(function() {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.designermain').prop('checked', true)

                } else {
                    $('.designermain').prop('checked', false)
                }
                show1();

            });
            $('.all2').click(function() {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.salesmain').prop('checked', true)
                } else {
                    $('.salesmain').prop('checked', false)
                }
                show2();


            })
            $('.check_status').click(function() {
                $('.all').prop('checked', false)
                show1();

                console.log('ok check');
            });
            $('.check_status2').click(function() {
                $('.all').prop('checked', false)
                show2();


            })
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })

        function show1() {
            $('.check_status2').prop('checked', false);
            $('.check_status').each(function(index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }

        function show2() {
            $('.check_status').prop('checked', false);
            $('.check_status2').each(function(index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }
    </script>

    <script>
        function myFunction(copyText) {
            console.log(copyText)
            var $temp = $("<input>");
            $("body").append($temp);
            $temp.val(copyText).select();
            document.execCommand("copy");
            $temp.remove();
            toastr.success('Copied to clip board')

            // Get the text field
            // var copyText = $(this).find;


            // Select the text field
            // copyText.select();
            // copyText.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            // navigator.clipboard.writeText(copyText);

            // Alert the copied text
            //  alert("Copied the text: " + copyText.value);
            // toastr.success('Copied to clip board')
        }
    </script>





    <script>
        var current_tab;

        $(document).ready(function() {
            getTabData('0', false);
            current_tab = '0';


        });

        function getTabData(tab_data, from_pusher) {
            showLoader();

            allTabs.forEach((tab) => {
                if (tab.getAttribute('data-browse') === tab_data) {
                    tab.classList.add('active')
                } else {
                    tab.classList.remove('active')
                }
            })

            var url = "{{ url('/admin/pdfs/get/tab-data3') }}"
            var data = {
                tab_data: tab_data,
            };
            $.ajax({
                type: 'POST',
                url: url,
                data: data,
                success: function(response) {
                    const counts = response.counts

                    allTabs.forEach((tab) => {
                        const dataBrowse = tab.getAttribute('data-browse')
                        const span = tab.querySelector("span")
                        span.textContent = counts[dataBrowse]
                    })

                    console.log(counts);
                    let content_tab = $('.tab-content');

                    content_tab.html(response.html)
                    content_tab.find('div.tab-pane').addClass('active');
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

        $(document).on('click', '.data-tab-heading', function() {
            if ($(this).hasClass('die-line')) {
                //do nothing when user has die-line role
            } else {
                let tab_data = $(this).attr('data-browse');

                if (tab_data != current_tab) {

                    getTabData(tab_data, false)
                    $('.data-tab-heading').css('pointer-events', 'none');
                    $('.tab-content').html('')
                    current_tab = tab_data;

                }
            }

        })

        $(document).on('click', '.approveArtwork', function(e) {
            const url = $(this).data("url")
            $("#approvePdfModalForm").attr('action', url)
        })

        function showLoader() {
            $("#loader-container").css('height', '60px');
            var loaderHtml = '<div class="loader"></div>';
            $("#loader-container").append(loaderHtml);
        }


        function hideLoader() {
            $("#loader-container").css('height', '0px');
            $("#loader-container").empty();
        }
    </script>

@stop
