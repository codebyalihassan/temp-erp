@extends('voyager::master')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest(); @endphp
{{--@dd($jobcardss)--}}
@can('browse',$jobcardss)

    <style>
        body{
            overflow-x: hidden;
        }
        .shipment-icon {
            color: white;
            padding: 6px;
            padding-top: 2px;
            padding-bottom: 2px;
            border: 1px solid #32327f;
            background: #32327f;
            font-style: italic;
            margin-right: 7px;
            border-radius: 20px;
            margin-left: -16px;
            font-size: 15px;
        }
        .active {
            cursor: pointer !important;
        }
        .loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 6px solid #22a7f0; /* Green border color */
            border-top: 6px solid transparent; /* Yellow border color for variety */
            border-radius: 50%;
            width: 60px; /* Larger size */
            height: 60px; /* Larger size */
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
        .voyager .nav-tabs > li.active > a:hover {
            background-color: #62a8ea !important;
            border-radius: 5px;
        }
        table.dataTable thead th, table.dataTable tfoot th{
            font-size:10px;
            padding-left:2px !important;
            padding-right: 2px !important;
        }
        p{
            width: 70px !important;
        }
    </style>
    @section('page_header')
        <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
        <style>

        </style>
        @php
            $isMob = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "mobile"));
    //        $isMob = Auth::user()->hasRole('admin');
        @endphp
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12 c" style="margin-bottom: 0px;margin-top: -25px;margin-left: -42px;">
                    <p class="page-title" @if($isMob) style="font-size: 17px" @endif>
                        <i class="voyager-news"></i>
                        RFQ
                    </p>
                    @if($isMob)

                    @else
                        @if(@$user->hasRole("admin"))
                            <a href="{{url('admin/us-customer-order-latests/create')}}" class="btn btn-success"
                               style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;"
                            >
                                <i class="voyager"></i> <span>RFQ Packaging</span>
                            </a>
                            <a href="{{url('admin/us-customer-order-latests/create?id=banner')}}"
                               class="btn btn-success" style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                                <i class="voyager"></i> <span>RFQ Banner and Other</span>
                            </a>
                            <a href="{{url('admin/commercial-orders/create')}}" class="btn btn-success"
                               id="create-commercial-order"
                               style="background: #c5e2ff;color: black;font-weight: bold;font-size: 14px;">
                                <i class="voyager"></i> <span>RFQ Commercial</span>
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')

        <div id="viewQueryImagesModal" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Query Plan Images</h4>
                    </div>
                    <div class="modal-body">
                        <div id="viewQueryImages"></div>
                    </div>
                    <div class="modal-footer">
                        <form method="post">
                            @csrf
                            <button id="approveButton_A" type="button" class="btn btn-success">Approve</button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-content browse container-fluid">

            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">
                    @if($isMob)
                    @else
                        <p>
                            <emp style="font-weight: bold ;font-family:Montserrat">Average Time/query <span
                                    style="color: #000000">{{$avg}}</span></emp>
                        </p>
                    @endif



                </div>
            </div>
        </div>
            <div class="row">
                <div class="col-12 container-100vh container-main" style="margin-top: -48px">
                    <div class="listing-container p-3">


                        <div class="panel panel-bordered">

                            <div class="panel-body" style=" margin: -18px; ">
                                <ul class="nav nav-tabs" id="myTab" style="margin-top: 0px;width: 100%;/* overflow-x: auto; */display: flex;flex-wrap: wrap;border-radius: 12px;">
                                    @foreach($tabData as $tabkey=>$singletab)
                                        <li class="data-tab-heading" data-browse="{{$tabkey}}" style="pointer-events: auto; flex: 0 0 auto;">
                                            <a style="padding-left:7px;padding-right: 7px" data-toggle="tab" href="#{{$tabkey}}">{{$singletab}}<span class="span-count">(0)</span></a>
                                        </li>
                                    @endforeach
                                </ul>

                                <select id="date_filter" style="color: #38b0f1; font-weight: bold; width: 100%; min-height: 50px; margin-top: 10px;height:30px;border: 1px solid black">
                                    @foreach(array_keys(dateFilters()) as $filter)
                                        <option value="{{$filter}}">{{ucwords(str_replace("_"," ",$filter))}}</option>
                                    @endforeach
                                </select>
                                <p class="statuschecked" style=" margin-top: 10px; font-weight: 700; width: 100% !important;text-align: center;font-size:20px "></p>
                                <div id="loader-container" class="custom-loader" style="margin-top: 30px">
                                    <!-- Loader will be appended here dynamically -->
                                </div>
                                <div class="tab-content" style="min-height: 100px">

                                </div>

                                <div class="modal fade" id="dieline" style="display: none;">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-body">
                                                <form action="{{url('admin/us-customer-order-latests/create_order')}}"
                                                      method="post"
                                                      enctype="multipart/form-data">
                                                    {{ csrf_field() }}
                                                    <div class="modal-header">
                                                        <button type="button" class="close" data-dismiss="modal"
                                                                aria-label="Close">
                                                            <span aria-hidden="true"></span></button>
                                                        <h4 class="modal-title alert alert-danger"
                                                            style="text-align: center;margin-bottom: 0px">

                                                            <strong style="font-weight: bold">Note!</strong> Check
                                                            Dieline
                                                        </h4>

                                                    </div>

                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-default pull-left"
                                                                data-dismiss="modal">Close
                                                        </button>

                                                    </div>
                                                </form>
                                            </div>

                                        </div>
                                        <!-- /.modal-content -->
                                    </div>
                                    <!-- /.modal-dialog -->
                                </div>


                            </div>
                        </div>
                    </div>

                </div>
            </div>


    <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <form action="{{ url('/admin/query_tag') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="myModalLabel">Add Tag</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" value="" name="query_id" id="modal-id">

                            <!-- Tag Selection -->
                            <div class="col-md-12">
                                <label>Select Tag</label>
                                <select name="tag" class="form-control" id="tag-select" required>
                                    <option value="">Please Select</option>
                                    @foreach($querytag as $singletag)
                                        <option value="{{ $singletag->id }}" data-req="{{ $singletag->attachment_req }}">{{ $singletag->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Comment Section -->
                            <div class="col-md-12 mt-3">
                                <label>Comment</label>
                                <textarea name="comment" id="comment" class="form-control" rows="3" placeholder="Add your comment here..." required></textarea>
                            </div>

                            <!-- File Upload -->
                            <div class="col-md-12 mt-3" style="margin-bottom:40px">
                                <div style="padding: 0px ;margin-bottom: 0px;" class="fire" id="fire" data-dir="us-customer-order-latests">
                                    <div class="col-md-6">
                                        <label class="font-weight-bold" for="name">File:<span class="color">*</span></label>
                                    </div>

                                    <div class="col-sm-12" style="display: flex; position: relative;">
                                        <div>
                                            <input type="file" accept="image/jpeg,image/jpg" class="imageInput firebase-upload-file" id="file-input" name="">
                                            <!-- Paste input field (like WhatsApp) -->
                                            <input type="text" class="form-control file-text-input"
                                                placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                                autocomplete="off">
                                            <progress value="0" max="100" id="progressBar"></progress>
                                        </div>
                                        <input type="hidden" class="image-url-input verifyimages" value="" name="img">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <input type="hidden" id="usernamelogin" value="{{Auth::user()->name}}">
        <input type="hidden" id="hasWeightCalculateRole" value="{{checkUserRoles("weight_calculate")}}">
    @stop


@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script>
        const hasWeightCalculateRole = document.getElementById("hasWeightCalculateRole").value === "1"
        console.log("hasWeightCalculateRole",hasWeightCalculateRole)
        $(document).on('click', '.open-modal', function() {
            // Get the ID from the button's data-id attribute
            var id = $(this).data('id');
            var comment = $(this).data('comment');
            var tag = $(this).data('tag');
            console.log(comment,tag);
            $("#tag-select").val(tag);
            $("#comment").val(comment);


            // Set the ID in the modal's content
            $('#modal-id').val(id);

            // Optionally, do something with the ID (e.g., make an AJAX call)
            console.log('ID passed to modal:', id);
        });

    </script>
    <script>
        $(document).on('change', '.changestatus', function () {
            let commercial_order = false;
            if ($(this).hasClass('commercial-order')) {
                commercial_order = true;
            }
            const request = $(this).find("option:selected").attr("data-request")
            const isRequestFor = request === "1" ? 1 : 0

            console.log("isRequestFor", isRequestFor)

            let current_tab = $(this).closest('div.panel-body').find('li.data-tab-heading.active').attr('data-browse')
            var csrftoken = $('meta[name=csrf-token]').attr('content');
            var selection = $(this).find('option:selected');
            var name = $('#usernamelogin').val();
            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();

            if (newStatus == "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    // User clicked "OK"
                    // Perform the desired action

                    $.ajax({
                        url: '/admin/resource/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                            commercial_order: commercial_order,
                            isRequestFor: isRequestFor
                        },
                        headers: {
                            'X-CSRF-TOKEN': csrftoken
                        },
                        success: function (response) {
                            if (response.status === "success") {
                                toastr.success(response.message)
                                refreshTab()
                            } else {
                                toastr.error(response.message)
                            }
                        },
                        error: function (xhr, status, error) {

                        }
                    });
                } else {
                    $(this).val("");
                    console.log("Cancel clicked");
                }
            }


        });

        $('#dieline').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget);// Button that triggered the modal
            var imageLinks = button.data('img').split('|');
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('img'); // Extract info from data-* attributes
            let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';

            jQuery.each(imageLinks, function (i, val) {
                console.log(i);
                if (i == 0) {
                    img = img + '<a  href="' + val + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val + '" ><div class="carousel-caption" >  </a></div> </div>';
                } else {
                    img = img + '<a  href="' + val + '" target="_blank"><div class="item"> <img style="width: 100%;height: 100%;" src="' + val + '" alt="..."><div class="carousel-caption">  </a></div> </div>';
                }
            });
            img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
        $(document).ready(function () {
            $('#create_us_customer').click(function () {
                $('#myModal').modal('show');
            });
        })

    </script>
    <script type="text/javascript"
            href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('.example-table').DataTable({

            });
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });


    </script>
    <script>
        var slideIndex = 1;
        showDivs(slideIndex);

        function plusDivs(n) {

            showDivs(slideIndex += n);
        }

        function showDivs(n) {
            var i;
            var x = document.getElementsByClassName("mySlides");
            if (n > x.length) {
                slideIndex = 1
            }
            if (n < 1) {
                slideIndex = x.length
            }
            for (i = 0; i < x.length; i++) {
                x[i].style.display = "none";
            }
            let a = x[slideIndex - 1]
            a ? a.style.display = "block" : "";
            return false
        }
    </script>



    <script>
        $(document).on("click","#approveButton_A",function(){
            this.closest("form").submit();
            // alert("ok")
        })
        var current_tab;
        $(document).ready(function () {
            @if(auth()->user()->id==17)
            getTabData('pendingManager', false);
            current_tab = 'pendingManager';
            @else
            if ($('li.data-tab-heading[data-action="dieline-browse"]').length > 0 || hasWeightCalculateRole) {
                getTabData('pendingDie', false);
                current_tab = 'pendingDie'
            } else {
                getTabData('pendingSup', false);
                current_tab = 'pendingSup';
            }
            @endif

        });
        $(document).on('change', '#date_filter', function () {
            let current_tab = $(this).closest('div.panel-body').find('li.data-tab-heading.active').attr('data-browse')
            getTabData(current_tab, false);
        })

        function updateProjectId(button) {
            const tr = button.closest("tr");
            const td = button.closest("td");
            const input = td.querySelector("select");
            const actualVal = td.getAttribute("data-project_id");
            const query_id = td.getAttribute("data-id");
            if (input.value === actualVal) {
                toastr.error("Project Id is Same as Previous Project Id")
            } else {
                const newValue = input.value
                const queryType = tr.getAttribute("data-type")
                $.ajax({
                    url: `${baseURL}/admin/us-customer-order-latests/${query_id}/update-project-id/${newValue}${queryType}`,
                    type: 'POST',
                    success: function (response) {
                        if (response.status) {
                            td.setAttribute("data-project_id", newValue)
                            button.classList.add("hide")
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                        }
                        console.log('Success:', response);
                    },
                    error: function (xhr, status, error) {
                        console.error('Error:', error);
                    }
                });

            }
        }

        function showHideProjectSaveBtn(select) {
            const project_id = select.value
            const td = select.closest("td")
            const actualProject_id = td.getAttribute("data-project_id")
            const button = td.querySelector("button")
            if(project_id === actualProject_id){
                button.classList.add("hide")
            }else {
                button.classList.remove("hide")
            }
        }



        function getTabData(tab_data, from_pusher) {
            $('.statuschecked').text("..");

            showLoader();
            $('.data-tab-heading').each(function (index, element) {
                if ($(this).attr('data-browse') == tab_data) {
                    $(this).addClass('active')
                } else {
                    $(this).removeClass('active')
                }
            });
            let date_filter = $('#date_filter').val();
            const urlParams = new URLSearchParams(window.location.search);
            let paramsArray = [];
            urlParams.forEach((value, key) => {
                paramsArray.push(`${key}=${encodeURIComponent(value)}`);
            });
            let url = `${baseURL}/admin/us-customer-order-latest/tab-data`;
            if (paramsArray.length > 0) {
                url += '?' + paramsArray.join('&');
            }
            var data = {
                tab_data: tab_data,
                date_filter: date_filter
            };
            $.ajax({
                type: 'POST',
                url: url,
                data: data,
                success: function (response) {
                    let content_tab = $('.tab-content');
                    $('.statuschecked').text(response.status);
                    content_tab.html(response.html)
                    updateQueryDataTable()
                    content_tab.find('div.tab-pane').addClass('active').css({'margin': '-18px', 'margin-top': '-35px'});
                    let count = response.count;
                    let tabs = $('ul.nav-tabs').find('li.data-tab-heading')
                    tabs.each(function (index, value) {
                        let tab_type = $(this).attr('data-browse');
                        $(this).find('span.span-count').text(`(${count[tab_type]})`)
                    })
                },
                error: function (error) {
                    console.error('Error:', error);
                },
                complete: function () {
                    hideLoader();
                    $('.data-tab-heading').css('pointer-events', 'auto');
                }
            });
        }

        $(document).on('click', '.data-tab-heading', function () {
            if ($(this).hasClass('die-line')) {
                //do nothing when user has die-line role
            } else {
                let tab_data = $(this).attr('data-browse');
                if (tab_data !== current_tab) {
                    getTabData(tab_data, false)
                    $('.data-tab-heading').css('pointer-events', 'none');
                    $('.tab-content').html('')
                    current_tab = tab_data;
                }
            }
        })

        function showLoader() {
            var loaderHtml = '<div class="loader"></div>';
            $("#loader-container").append(loaderHtml);
        }

        function hideLoader() {
            $("#loader-container").empty();
        }

        function updateQueryDataTable() {
            $('.querytable').DataTable({
                 order: false,
                pageLength: 10
            });
        }

        async function viewQueryImages(button) {
            const viewQueryImages = document.getElementById("viewQueryImages")
            const form = document.getElementById("viewQueryImagesModal").querySelector("form")
            const approveButton = form.querySelector("#approveButton_A")
            const images = await $.get(button.getAttribute("data-url"))
            let imagesHTML = "<div class='no-image'>No Images in this Query</div>";
            if (images.length) {
                imagesHTML = "";
                images.forEach((image) => {
                    imagesHTML += `<div class="single-image"><img src="${image}" alt=""></div>`;
                })
                form.action = button.getAttribute("data-approve-url")
                approveButton.style.display = "block"
            } else {
                form.action = ""
                approveButton.style.display = "none"
            }
            viewQueryImages.innerHTML = imagesHTML


        }
    </script>
    <script>
        function showDetails(button, details) {
            const container = button.closest(".container-fluid");
            const detailContent = container.querySelector('.detail-content');
            var customerOrderId = $(button).attr('data-id');  // Changed to .attr('data-id')
            $('#query_number').val(customerOrderId);
            hitthis();
            // alert(customerOrderId);
            // detailContent.textContent = details;
            // detailContent.style.display = 'block'; // Show the details
            container.classList.add('container-expanded');
        }

        function hideDetails(button) {
            const container = button.closest(".container-fluid");
            const detailContent = container.querySelector('.detail-content');
            // detailContent.style.display = 'none'; // Hide the details
            container.classList.remove('container-expanded');
        }
        function refreshTab() {
            getTabData($('div.panel-body').find('li.data-tab-heading.active').attr('data-browse'), false);
        }

        document.getElementById('tag-select').addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const fileInput = document.getElementById('file-input');

            // Check the data-req attribute of the selected option
            if (selectedOption.getAttribute('data-req') === 'yes') {
                fileInput.setAttribute('required', 'required');
            } else {
                fileInput.removeAttribute('required');
            }
        });
    </script>c
@stop
