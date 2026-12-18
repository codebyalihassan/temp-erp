@extends('voyager::master')

@php  $queryaccount=new App\Project(); @endphp
@can('browse',$queryaccount)
    @section('page_header')
        @if(@$_REQUEST['iframe']==1)
            <style>
                .side-menu{
                    display: none !important;
                }
                .navbar{
                    display: none !important;
                }
            </style>

        @endif
        <style>

            body {
                overflow-x: hidden;
            }

            .container-100vh {
                /*min-height: 50vh;*/
                max-height: 100vh;
                /*height: 100vh;*/
                display: flex;
                overflow: hidden;
            }

            .listing-container, .detail-container {
                transition: width 0.5s ease;
            }

            .listing-container {
                height: auto;
                width: 100%;
                overflow-y: auto;
            }

            .detail-container {
                width: 0;
                overflow-y: auto;
                background-color: white;
                padding: 10px 20px;
                margin: 5px 10px;
                display: none;
                position: relative;
            }

            .container-expanded .listing-container {
                width: 50%;
            }

            .container-expanded .detail-container {
                width: 50%;
                display: block;
            }

            .close-icon {
                position: absolute;
                top: 3px;
                width: 30px;
                height: 30px;
                right: 19px;
                font-size: 30px;
                font-weight: 400;
                border: 1px solid red;
                border-radius: 5px;
                cursor: pointer;
                color: red;
                z-index: 2;
                text-align: center;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            object {
                width: 100%;
                height: 100vh
            }

            .dataTables_scrollBody {
                /*min-height: 30vh;*/
                max-height: 60vh;
            }

            span.status {
                font-weight: bold;
            }

            .modal .modal-dialog .modal-content .modal-body .dataTables_length{
                display: none;
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-12" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    {{$project->project_name}}
                </p>

                @if(is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "mobile")))
                @else
                    <a class="btn btn-success"
                           data-toggle="modal"
                       data-target="#createRFQForm"
                       style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                        <i class="voyager"></i> <span>RFQ Packaging</span>
                    </a>
                    <a class="btn btn-success"
                           data-toggle="modal"
                       data-target="#createRFQBannerAndOtherForm"
                       style="background: #b7b7b7;color: black;font-weight: bold;font-size: 14px;">
                        <i class="voyager"></i> <span>RFQ Banner and Other</span>
                    </a>
                    <a class="btn btn-success"
                           data-toggle="modal"
                       data-target="#createRFQCommercial"
                       id="create-commercial-order"
                       style="background: #c5e2ff;color: black;font-weight: bold;font-size: 14px;">
                        <i class="voyager"></i> <span>RFQ Commercial</span>
                    </a>
                @endif
            </div>
        </div>
        {!! showColorWingTag(@$project->customer->company_id) !!}
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="panel panel-bordered">
                    <div class="panel-body" style="padding: 0">
                        <div class="row">
                            <div class="col-md-12 mt-5" style="margin: 0; padding: 20px">
                                <h3>{{@$project->customer->company_name." - ".$project->customer->name}}</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @foreach($statuses_All as $type => $statuses)
                        <h4 style="padding-left: 10px;font-weight: bold">{{ucfirst(pluralize($type))}}</h4>
                        <div class="col-12 container-100vh container-main">
                            <div class="listing-container p-3">
                                <div class="panel panel-bordered">
                                    <div class="panel-body">
                                        @include('vendor.voyager.projects.filter')
                                        <div class="tab-content">
                                            @foreach($statuses as $statusKey => $records)
                                                <div id="{{$type}}_{{$statusKey}}"
                                                     class="tab-pane fade in @if($statusKey == "all") active @endif">
                                                    <div class="table-responsive">
                                                        <table class="table table-hover data-table"
                                                               style="width: 100% !important;">
                                                            <thead>
                                                            @include("vendor.voyager.projects.$type.th")
                                                            </thead>
                                                            <tbody>
                                                            @foreach($records as $row)
                                                                @include("vendor.voyager.projects.$type.tr")
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="detail-container p-3">
                                <span class="close-icon" onclick="hideDetails(this)">&times;</span>
                                <div class="detail-content">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>



            @foreach($duplicateQueriesData as $duplicateData)
{{--                @php ddWithUserId(99,$duplicateQueriesData); @endphp--}}
                <div id="{{$duplicateData["id"]}}" class="modal fade" role="dialog">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">{{$duplicateData["title"]}}</h4>
                            </div>
                            <div class="modal-body">
                                <div class="table-responsive">
                                    <table class="table table-hover data-table" style="width: 100% !important;">
                                        <thead>
                                        <tr>
                                            <td>
                                                <a style="text-decoration: none; font-weight: bold;font-style: italic;font-size: 20px;"
                                                   href="{{$duplicateData["new_url"]}}">New...</a>
                                            </td>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($duplicateData["queries"] as $id => $jobName)
                                                <tr>
                                                    <td><a onclick="duplicateQuery('{{url("admin/".$duplicateData["duplicateUrlPrefix"]."/{$id}/duplicate-query/{$project->serial}")}}')"
                                                           style="text-decoration: none; font-weight: bold;font-style: italic;font-size: 20px; cursor: pointer">{{$jobName}}</a>
                                                    </td>
                                                </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach

            @endsection
            @else
                @include('vendor.voyager.errors.authenticate_error')

            @endcan

            {{--@endcan--}}
            @section('javascript')
                <script>

                    function handelTabs(selectElement) {
                        const selectedOption = selectElement.options[selectElement.selectedIndex]
                        const tab_id = selectedOption.getAttribute("data-id")
                        const container = selectElement.closest(".container-main")
                        const tabContent = container.querySelector(".tab-content")
                        const tabs = tabContent.querySelectorAll(".tab-pane")
                        tabs.forEach((tab) => {
                            if (tab.id === tab_id) {
                                if (!tab.classList.contains("active")) {
                                    tab.classList.add("active")
                                }
                            } else {
                                if (tab.classList.contains("active")) {
                                    tab.classList.remove("active")
                                }
                            }
                        })
                    }

                    $(document).ready(function () {
                        $('.data-table').DataTable({
                            "order": false,
                            "pageLength": 10
                        })
                    });

                    async function showDetails(button, linkType = null) {
                        const url = button.getAttribute("data-action")
                        if (url) {
                            let html;
                            if (linkType === "pdf") {
                                html = makePdfViewHTML(url)
                            } else {
                                html = await getHTMLOfDetail(url)
                            }
                            const container = button.closest(".container-main")
                            const detailContent = container.querySelector('.detail-content');
                            container.classList.add('container-expanded');
                            detailContent.innerHTML = html;
                            updateSelectBoxes(detailContent)
                        }

                    }

                    function hideDetails(button) {
                        const container = button.closest(".container-main")
                        container.classList.remove('container-expanded');
                    }

                    async function getHTMLOfDetail(url) {
                        try {
                            return await $.get(url);
                        } catch (error) {
                            console.error("Error fetching data:", error);
                            return null;
                        }
                    }

                    function updateSelectBoxes(container) {
                        const selectBoxes = container.querySelectorAll("select")
                        selectBoxes.forEach((select) => {
                            $(select).select2()
                        })
                    }

                    function makePdfViewHTML(url) {
                        return `<div style="width: 100%"><object data="${url}" type="application/pdf"><p>Unable to display PDF file. <a href="${url}">Download</a> instead.</p></object></div>`

                    }

                    function duplicateQuery(url) {
                        const isConfirm = confirm("Are you sure to want to duplicate this query?")
                        if (isConfirm) {
                            const form = document.createElement("form")
                            form.action = url
                            form.method = "POST"
                            const input = document.createElement("input")
                            input.name = "_token"
                            input.value = csrfToken
                            form.appendChild(input)
                            const body = document.querySelector("body")
                            body.appendChild(form)
                            console.log(form)
                            form.submit()
                        }
                    }


                </script>

    @stop
