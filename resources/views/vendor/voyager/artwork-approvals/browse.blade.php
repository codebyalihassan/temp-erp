@extends('voyager::master')

@php  $queryaccount=new App\ArtworkApproval(); @endphp
@can('browse',$queryaccount)
    @section('page_header')
        <style>
            .buttonstatic {
                cursor: pointer !important;
                text-decoration: none !important;
                color: white !important;
                font-size: 12px !important;
                padding: 5px 7px !important;
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Artwork Approvals
                </p></div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-hover"
                                           style="width: 100% !important;">
                                        <thead>
                                        <tr style="background-color: #f2f2f2;">
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                ID
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Invoice ID
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Order No
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Customer Name
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Sale Representative
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Job Name
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Designer Name
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Design Type
                                            </th>
                                            <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
                                                Created At
                                            </th>
                                            <th class="actions text-right"
                                                style="border: 1px solid #ccc; padding: 12px; color: #fff; background-color: #333; font-weight: bold; ">{{ __('voyager::generic.actions') }} </th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($pdfs as $pdf)
                                            @if($pdf->design_type != "Design_Manual" || $pdf->design_status == 1)
                                            <tr>
                                                <td>
                                                    {{$pdf->serial}}
                                                </td>
                                                <td>
                                                    {{$pdf->invoice_id}}
                                                </td>
                                                <td>{{@$pdf->ref_order_id}}</td>
                                                <td>
                                                    {{@$pdf->company_name}}
                                                </td>
                                                <td>
                                                    {{@$pdf->sale_rep_name}}
                                                </td>
                                                <td>
                                                    {{@$pdf->job_name}}
                                                </td>
                                                <td>
                                                    {{@$pdf->designer_name}}
                                                </td>
                                                <td>
                                                    @if($pdf->design_type=="Design")
                                                        <span
                                                                style="color: green; font-weight: bold; font-style: italic;">   Artwork</span>
                                                    @else
                                                        <span
                                                                style="color: red; font-weight: bold; font-style: italic;">    {{@$pdf->design_type}}</span>
                                                    @endif
                                                </td>
                                                <td class="us_date">
                                                    {{@$pdf->created_at}}
                                                </td>

                                                <td class="no-sort no-click text-right" id="bread-actions">
                                                    <div class="btn-toolbar">
                                                        <button type="button" data-serial="{{$pdf->serial}}"
                                                                data-order-no="{{@$pdf->ref_order_id}}"
                                                                data-job-name="{{@$pdf->job_name}}"
                                                                data-designer="{{$pdf->designer_id}}"
                                                                data-order-type="{{@$pdf->order_type}}"
                                                                data-design-type="{{@$pdf->design_type}}"
                                                                data-toggle="modal" data-target="#approveArtworkModal"
                                                                class="btn btn-warning pull-right approve-artwork"
                                                                style="text-decoration: none; font-size: 12px; padding: 5px 12px; font-weight: 600;">
                                                            <i class="voyager-check"></i> <span>Approve</span>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            @endif
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="modal fade" id="approveArtworkModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document" style="max-width: 820px;">
                <div class="modal-content" style="border-radius: 10px; overflow: hidden; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                    <form id="approveArtworkForm" method="post" novalidate>
                        @csrf
                        @method("PUT")
                        <input type="hidden" name="action_type" id="modal_action_type" value="approve">

                        <div class="modal-header" style="background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 18px 22px;">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 22px;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <h4 class="modal-title" style="font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                <span>Artwork Approval</span>
                                <span style="background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; letter-spacing: 0.3px;">
                                    Order #: <span id="modal_order_no_span"></span>
                                </span>
                            </h4>
                            <div style="margin-top: 12px; font-size: 14px; color: #475569; background: #f8fafc; border-left: 4px solid #2563eb; padding: 8px 12px; border-radius: 0 6px 6px 0;">
                                <i class="voyager-bag" style="margin-right: 6px; color: #2563eb;"></i>
                                Job Name: <strong id="modal_job_name_span" style="color: #0f172a;"></strong>
                            </div>
                        </div>

                        <div class="modal-body" style="padding: 22px; background: #ffffff;">
                            <div class="form-group" style="margin-bottom: 20px;">
                                <label for="modal_designer_id" style="font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 13px; display: block;">
                                    <i class="voyager-person" style="margin-right: 5px; color: #2563eb;"></i> Designer Selection
                                    <span style="color: #dc2626;">*</span>
                                </label>
                                <select class="form-control" name="designer_id" id="modal_designer_id" required style="height: 40px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 14px;">
                                    <option value="">-- Select Designer --</option>
                                    @if(isset($designers))
                                        @foreach($designers as $designer)
                                            <option value="{{$designer->id}}">{{$designer->name}}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div id="designer_error" class="text-danger" style="display:none; margin-top:6px; font-size:12px; font-weight:600;">Designer is required.</div>
                            </div>

                            <div class="form-group" id="order_type_group" style="margin-bottom: 10px; display: none;">
                                <label style="font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 13px; display: block;">
                                    <i class="voyager-file-text" style="margin-right: 5px; color: #2563eb;"></i> Order Type
                                    <span style="color: #dc2626;">*</span>
                                </label>
                                <div class="order-type-options" style="display: grid; grid-template-columns: repeat({{ max(count(orderTypes()), 1) }}, 1fr); gap: 10px;">
                                    @foreach(orderTypes() as $orderTypeValue => $orderTypeMeta)
                                        <label class="order-type-card" style="border: 2px solid #e2e8f0; border-radius: 8px; padding: 12px 8px; text-align: center; cursor: pointer; transition: all 0.2s ease; background: #fff; margin: 0;">
                                            <input type="radio" name="order_type" value="{{ $orderTypeValue }}" class="order-type-radio" style="margin-right: 4px; vertical-align: middle;">
                                            <span style="font-weight: 600; font-size: 13px; color: #334155;">{{ $orderTypeMeta['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div id="order_type_error" class="text-danger" style="display:none; margin-top:6px; font-size:12px; font-weight:600;">Order type is required.</div>
                            </div>
                        </div>

                        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 14px 22px; display: flex; justify-content: flex-end; gap: 10px; border-radius: 0 0 10px 10px;">
                            <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight: 600; padding: 8px 16px; border-radius: 6px;">Close</button>
                            <button type="submit" id="btnSaveModal" class="btn btn-info" style="font-weight: 600; padding: 8px 18px; border-radius: 6px;">
                                <i class="voyager-disk" style="margin-right: 4px;"></i> Save
                            </button>
                            <button type="submit" id="btnApproveModal" class="btn btn-warning" style="font-weight: 600; padding: 8px 18px; border-radius: 6px;">
                                <i class="voyager-check" style="margin-right: 4px;"></i> Approve
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>
        $(".table").DataTable()
        $(document).on("click", ".approve-artwork", function (e) {
            const serial = $(this).attr("data-serial");
            const orderNo = $(this).attr("data-order-no") || "N/A";
            const jobName = $(this).attr("data-job-name") || "N/A";
            const designer = $(this).attr("data-designer") || "";
            const orderType = $(this).attr("data-order-type") || "";
            const designType = $(this).attr("data-design-type") || "";
            const requiresOrderType = designType === "Design" || designType === "Design_Manual";

            $("#approveArtworkForm").attr("action", `/admin/artwork-approvals/${serial}`);
            $("#approveArtworkForm").data("requires-order-type", requiresOrderType ? 1 : 0);
            $("#modal_order_no_span").text(orderNo);
            $("#modal_job_name_span").text(jobName);
            $("#modal_designer_id").val(designer);

            $(".order-type-radio").prop("checked", false);
            $(".order-type-card").css({"border-color": "#e2e8f0", "background-color": "#ffffff"});
            $("#order_type_error").hide();

            if (requiresOrderType) {
                $("#order_type_group").show();
                if (orderType) {
                    const matchingRadio = $(`input[name='order_type'][value='${orderType}']`);
                    if (matchingRadio.length) {
                        matchingRadio.prop("checked", true);
                        matchingRadio.closest(".order-type-card").css({"border-color": "#2563eb", "background-color": "#eff6ff"});
                    }
                }
            } else {
                $("#order_type_group").hide();
            }
        });

        $(document).on("change", ".order-type-radio", function() {
            $(".order-type-card").css({"border-color": "#e2e8f0", "background-color": "#ffffff"});
            if ($(this).is(":checked")) {
                $(this).closest(".order-type-card").css({"border-color": "#2563eb", "background-color": "#eff6ff"});
            }
        });

        $(document).on("click", "#btnSaveModal", function() {
            $("#modal_action_type").val("save");
        });

        $(document).on("click", "#btnApproveModal", function() {
            $("#modal_action_type").val("approve");
        });

        function validateArtworkApprovalForm() {
            var designerId = $.trim($("#modal_designer_id").val() || "");
            var requiresOrderType = parseInt($("#approveArtworkForm").data("requires-order-type") || 0, 10) === 1;
            var orderType = $("input[name='order_type']:checked").val();
            var isValid = true;

            $("#designer_error").hide();
            $("#order_type_error").hide();
            $("#modal_designer_id").css("border-color", "#cbd5e1");
            $(".order-type-card").css({"border-color": "#e2e8f0"});

            if (!designerId) {
                isValid = false;
                $("#designer_error").show();
                $("#modal_designer_id").css("border-color", "#dc2626");
            }

            if (requiresOrderType) {
                if (!orderType) {
                    isValid = false;
                    $("#order_type_error").show();
                    $(".order-type-card").css({"border-color": "#fca5a5"});
                } else {
                    $("input[name='order_type']:checked").closest(".order-type-card")
                        .css({"border-color": "#2563eb", "background-color": "#eff6ff"});
                }
            }

            if (!isValid) {
                var message = requiresOrderType
                    ? "Designer and Order Type are both required."
                    : "Designer is required.";
                if (typeof toastr !== "undefined") {
                    toastr.error(message);
                } else {
                    alert(message);
                }
            }

            return isValid;
        }

        $(document).on("submit", "#approveArtworkForm", function(e) {
            if (!validateArtworkApprovalForm()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }
            return true;
        });
    </script>
@stop
