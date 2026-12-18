@extends('voyager::master')

@php  $queryaccount=new App\QueryAccount(); @endphp
@can('browse',$queryaccount)
    @section('page_title','Invoices')
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Invoice
                </p>
                <a href="{{url('admin/us-estimate-invoice/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create Manual Invoice</span>
                </a>
                @if(checkUserRoles('admin','sales'))

                    <a href="{{url('admin/merge_invoice/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>Create Merge Invoice</span>
                    </a>
                @endif
                <button type="button" class="btn btn-primary btn-add-new" data-toggle="modal" data-target="#exportInvoiceColumnsModal">
                    <i class="voyager-download"></i> <span>Export as Excel</span>
                </button>
{{--                @if(checkUserRoles('admin'))--}}
{{--                    <a href="{{url('admin/export_csv_report')}}" class="btn btn-success btn-add-new">--}}
{{--                        <i class="voyager-plus"></i> <span>Export Csv</span>--}}
{{--                    </a>--}}
{{--                @endif--}}

            </div>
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
    {{--@can('browse')--}}
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                        <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                            @include('vendor.voyager.filters')
                        </div>
                            <div class="panel-body">
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    @foreach($tabs as $key => $tab)
                                        <li style="margin-right: 10px;cursor: pointer;" class="browse-heading-tab" data-tabname="{{$tab}}">
                                            <a data-tab="{{$tab}}" 
                                               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{ucwords(str_replace("_"," ",$tab))}}
                                                <span class="counter" id="{{ $tab }}_count"
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="table-responsive">
                                    <table class="table table-hover" id="orderTable"
                                            style="width: 100% !important;">
                                        <thead>
                                        @include('vendor.voyager.query-account.tableheader')
                                        </thead>
                                        <tbody id="tableBody">
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>


                <div class="modal fade" id="exportInvoiceColumnsModal">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                <h4 class="modal-title">Export invoices</h4>
                            </div>
                            <div class="modal-body">
                                <p style="margin-bottom:10px;">Choose the columns to include.</p>
                                <label style="display:block;margin-bottom:8px;"><input type="checkbox" id="exportInvoiceCheckAll" checked> All columns</label>
                                <div id="exportInvoiceColumnList"></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-success" id="exportInvoiceExcelBtn">Export</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="approveMergeInvoiceModal">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-warning"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want to Approve this ?.

                                </h4>
                            </div>
                            <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                                <form id="approveMergeInvoiceForm" method="post">
                                    @csrf
                                    <input type="submit" value="Approve" class="btn btn-primary">
                                </form>
                                <form id="cancelMergeInvoiceForm" method="post">
                                    @csrf
                                    <input type="submit" value="Cancel" class="btn btn-danger">
                                </form>
                                <button type="button" class="btn btn-default pull-left"
                                        data-dismiss="modal">Close
                                </button>
                            </div>

                        </div>
                    </div>
                    <!-- /.modal-dialog -->
                </div>

                <div class="modal fade" id="del" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-danger"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form id="cancelInvoiceForm" action="{{url('admin/query-account/destroy')}}"
                                      method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('delete')}}
                                    <input type="hidden" id="order_id" name="invoice_id" value="">
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <button type="submit" id="cancelInvoiceSubmitBtn"
                                               class="btn btn-danger">
                                            yes Delete it.
                                        </button>
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>


                <div class="modal fade payment_status_modal" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title">View Payment</h4>
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true">&times;</span></button>
                            </div>

                            <div class="modal-body payment_status_modal_body">

                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>
            </div>
        </div>





<!-- Discount Factor Modal -->
<div class="modal fade" id="discountFactorModal" tabindex="-1" role="dialog" aria-labelledby="discountFactorModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="discountFactorModalLabel">Add Discount Factor</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="discountFactorForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="discount_amount">Discount Amount:</label>
                        <input type="number" 
                               class="form-control" 
                               id="discount_amount" 
                               name="discount_amount" 
                               step="0.01" 
                               min="0" 
                               required>
                        <small class="form-text text-muted">
                            <span id="invoice_total_text">Maximum allowed: $0.00</span>
                        </small>
                        <div class="invalid-feedback" style="color:red;" id="discount_amount_error"></div>
                    </div>
                    <div class="form-group">
                        <label for="comments">Reason for Discount:</label>
                        <textarea class="form-control" 
                                  id="comments" 
                                  name="comments" 
                                  rows="3" 
                                  placeholder="Enter reason for discount..." 
                                  required></textarea>
                    </div>
                    <div class="form-group fire" data-dir="invoice-discounts" data-options='{"isPaymentHead": true}'>
                        <label for="discount_attachment_file">Attachment (optional):</label>
                        <input type="file"
                               id="discount_attachment_file"
                               class="form-control firebase-upload-file"
                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.webp">
                        <input type="text"
                               class="form-control file-text-input"
                               placeholder="Or paste image here (Ctrl+V)"
                               style="margin-top: 5px;"
                               autocomplete="off">
                        <input type="hidden"
                               id="discount_attachment_url"
                               name="attachment"
                               class="image-url-input"
                               value="">
                        <progress id="progressBar" value="0" max="100" style="width: 100%; margin-top: 5px;"></progress>
                        <div id="attachment_preview" style="margin-top: 10px;"></div>
                        <small class="form-text text-muted">Upload proof / supporting document to Firebase.</small>
                    </div>
                    <input type="hidden" id="invoice_id" name="invoice_id" value="">
                    <input type="hidden" id="invoice_total" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submit_discount_btn">Submit Discount</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Invoice Adjustments Modal -->
<style>
    #invoiceAdjustmentsModal .adjustment-card {
        border: 1px solid #d7dee8;
        border-radius: 8px;
        padding: 14px;
        margin-bottom: 12px;
        background: #f8fafc;
        position: relative;
    }
    #invoiceAdjustmentsModal .adjustment-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        font-weight: 700;
        color: #184a6b;
    }
    #invoiceAdjustmentsModal .adjustment-remove {
        border: none;
        background: #dc3545;
        color: #fff;
        border-radius: 4px;
        padding: 3px 8px;
        font-size: 12px;
    }
    #invoiceAdjustmentsModal .adjustment-empty {
        text-align: center;
        color: #6c757d;
        padding: 18px 8px;
        border: 1px dashed #cfd8e3;
        border-radius: 8px;
        margin-bottom: 12px;
    }
</style>
<div class="modal fade" id="invoiceAdjustmentsModal" tabindex="-1" role="dialog" aria-labelledby="invoiceAdjustmentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceAdjustmentsModalLabel">Invoice Adjustments</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="invoiceAdjustmentsForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Invoice Reference</label>
                        <input type="text" class="form-control" id="adjustment_inv_ref_display" readonly style="background-color:#e9ecef;">
                    </div>
                    <div class="form-group">
                        <small class="form-text text-muted">
                            Add Discount and/or Expedite / Shipment in this form.
                            Both are saved as <strong>one request</strong> and go through a single approval chain.
                        </small>
                    </div>
                    <div id="adjustmentRows"></div>
                    <div id="adjustmentEmptyState" class="adjustment-empty">No adjustments added yet. Click “Add Adjustment”.</div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addAdjustmentRowBtn">
                        <i class="voyager-plus"></i> Add Adjustment
                    </button>
                    <input type="hidden" id="adjustment_invoice_id" name="invoice_id" value="">
                    <input type="hidden" id="adjustment_invoice_total" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submit_adjustments_btn">Submit Request for Approval</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="removeInvoiceAdjustmentsModal" tabindex="-1" role="dialog" aria-labelledby="removeInvoiceAdjustmentsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#dc3545;color:#fff;">
                <h5 class="modal-title" id="removeInvoiceAdjustmentsModalLabel">Remove Invoice Adjustment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;opacity:1;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="removeInvoiceAdjustmentsForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Invoice Reference</label>
                        <input type="text" class="form-control" id="remove_adjustment_inv_ref_display" readonly style="background-color:#e9ecef;">
                    </div>
                    <div class="alert alert-warning" style="font-size:12px;margin-bottom:12px;">
                        <b>Pending</b> adjustments are cancelled (invoice totals unchanged).<br>
                        <b>Approved</b> adjustments reverse their discount/shipping on the invoice.
                    </div>
                    <div id="removeAdjustmentList"></div>
                    <div id="removeAdjustmentEmpty" class="text-muted" style="display:none;">No removable adjustments found.</div>
                    <div class="form-group" style="margin-top:12px;margin-bottom:0;">
                        <label for="remove_adjustment_comments">Reason / Note</label>
                        <textarea class="form-control" id="remove_adjustment_comments" name="comments" rows="2" placeholder="Optional note for audit trail"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="submit_remove_adjustments_btn" disabled>Remove Selected</button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="invoiceAdjustmentRowTemplate">
    <div class="adjustment-card" data-adjustment-index="__INDEX__">
        <div class="adjustment-card-header">
            <span>Adjustment <span class="adjustment-number">__NUMBER__</span></span>
            <button type="button" class="adjustment-remove" title="Remove">&times; Remove</button>
        </div>
        <div class="form-group">
            <label>Adjustment Type <span style="color:red;">*</span></label>
            <select class="form-control adjustment-type" name="adjustments[__INDEX__][adjustment_type]" required>
                <option value="">Select type</option>
                <option value="1">Discount (− from invoice)</option>
                <option value="2">Expedite / Shipment Charges (+ to invoice)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Amount <span style="color:red;">*</span></label>
            <input type="number" class="form-control adjustment-amount" name="adjustments[__INDEX__][amount]" step="0.01" min="0.01" required>
            <div class="invalid-feedback adjustment-amount-error" style="color:red;"></div>
        </div>
        <div class="form-group fire" data-dir="invoice-adjustments" data-options='{"isPaymentHead": true}'>
            <label>Attachment <span style="color:red;">*</span></label>
            <input type="file" class="form-control firebase-upload-file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.webp">
            <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V)" style="margin-top:5px;" autocomplete="off">
            <input type="hidden" name="adjustments[__INDEX__][attachment]" class="image-url-input" value="" required>
            <progress id="progressBar" value="0" max="100" style="width:100%;margin-top:5px;"></progress>
            <div id="attachment_preview" class="attachment_preview" style="margin-top:10px;"></div>
            <div class="invalid-feedback adjustment-attachment-error" style="color:red;"></div>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Comments <span style="color:red;">*</span></label>
            <textarea class="form-control" name="adjustments[__INDEX__][comments]" rows="2" placeholder="Enter comments..." required></textarea>
        </div>
    </div>
</template>

<!-- Odoo Number Modal -->
<div class="modal fade" id="odooNumberModal" tabindex="-1" role="dialog" aria-labelledby="odooNumberModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="odooNumberModalLabel">Add Odoo Number</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="odooNumberForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="inv_ref_display">Invoice Reference:</label>
                        <input type="text" 
                               class="form-control" 
                               id="inv_ref_display" 
                               readonly
                               style="background-color: #e9ecef;">
                    </div>
                    <div class="form-group">
                        <label for="odoo_number">Odoo Number: <span style="color: red;">*</span></label>
                        <input type="number" 
                               class="form-control" 
                               id="odoo_number" 
                               name="odoo_id" 
                               min="1" 
                               step="1"
                               placeholder="Enter Odoo Number"
                               required>
                        <small class="form-text text-muted">Please enter a valid number.</small>
                        <div class="invalid-feedback" style="color:red; display: none;" id="odoo_number_error"></div>
                    </div>
                    <input type="hidden" id="odoo_invoice_id" name="invoice_id" value="">
                    <input type="hidden" id="odoo_inv_ref" name="inv_ref" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submit_odoo_btn">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Remove Order Modal -->
<div class="modal fade" id="removeOrderModal" tabindex="-1" role="dialog" aria-labelledby="removeOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="removeOrderModalLabel">
                    Remove order for <strong id="removeOrderInvoiceRef"></strong>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="removeOrderForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-bordered table-hover" id="removeOrderTable">
                            <thead style="background-color: #f5f5f5; position: sticky; top: 0; z-index: 10;">
                                <tr>
                                    <th>Order No</th>
                                    <th>Job Name</th>
                                    <th>Production Status</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Line Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="removeOrderTableBody">
                                <!-- Orders will be loaded here via AJAX -->
                            </tbody>
                            <tfoot style="background-color: #f9f9f9; position: sticky; bottom: 0;">
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Sub Total:</td>
                                    <td colspan="4" id="removeOrderSubTotal" style="text-align: right; font-weight: bold;">0.00</td>
                                </tr>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Shipping Charges:</td>
                                    <td colspan="4" id="removeOrderShipping" style="text-align: right; font-weight: bold;">0.00</td>
                                </tr>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Discount:</td>
                                    <td colspan="4" id="removeOrderDiscount" style="text-align: right; font-weight: bold;">0.00</td>
                                </tr>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Shipping:</td>
                                    <td colspan="4" id="removeOrderShippingAmount" style="text-align: right; font-weight: bold;">0.00</td>
                                </tr>
                                <tr style="background-color: #e9ecef;">
                                    <td colspan="3" style="text-align: right; font-weight: bold; font-size: 16px;">Total:</td>
                                    <td colspan="4" id="removeOrderTotal" style="text-align: right; font-weight: bold; font-size: 16px;">0.00</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <input type="hidden" id="removeOrderInvoiceId" name="invoice_id" value="">
                    <input type="hidden" id="removedOrderDetails" name="removed_order_details" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="submitRemoveOrderBtn">Remove Selected Orders</button>
                </div>
            </form>
        </div>
    </div>
</div>

    @endsection
    {{--@else--}}
    {{--    @include('vendor.voyager.errors.authenticate_error')--}}

    {{--@endcan--}}

@endcan
@section('javascript')

    <script>

const activeTabKey = getUrlPrefix() + '_tab';

let filters = {
    customer: localStorage.getItem('customer_filter') ?? 'all',
    saleRep: localStorage.getItem('representative_filter') ?? '',
    dateRange: localStorage.getItem('date_filter') ?? 'last_30_days'
};

        function handeRequestForCancelInvoice(element) {
            const id = element.getAttribute("data-id")
            const url = `/admin/query-account/${id}/request-for-cancel`
            const comments = prompt("Reason for Cancel")
            if (comments === null) {
                return;
            }
            const reason = String(comments).trim();
            if (!reason) {
                toastr.error("Reason for cancel is required.");
                return;
            }
            $.ajax({
                url: url,
                method: "POST",
                data: {
                    comments: reason
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        location.reload();
                    } else {
                        toastr.error(response.message)
                    }
                },
                error: function (xhr) {
                    const message = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && xhr.responseJSON.errors.comments && xhr.responseJSON.errors.comments[0])))
                        || ("Error: " + xhr.status + " " + xhr.statusText);
                    toastr.error(message);
                }
            });
        }

        function handleRequestCancelToAccounts(element) {
            const id = element.getAttribute("data-id");
            const url = `/admin/query-account/${id}/request-cancel-to-accounts`;
            const comments = prompt("Reason for Send Cancel to Accounts");
            if (comments === null) {
                return;
            }
            const reason = String(comments).trim();
            if (!reason) {
                toastr.error("Reason for cancel is required.");
                return;
            }
            $.ajax({
                url: url,
                method: "POST",
                data: { comments: reason },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.status === "success") {
                        toastr.success(response.message);
                        location.reload();
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function (xhr) {
                    const message = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && xhr.responseJSON.errors.comments && xhr.responseJSON.errors.comments[0])))
                        || ("Error: " + xhr.status + " " + xhr.statusText);
                    toastr.error(message);
                }
            });
        }

        $(document).on("click", ".collapse-inv", function (e) {
            const button = e.target.closest("button")
            const id = button.getAttribute("data-invoice")
            const children = document.querySelectorAll(`.inv_${id}`)
            if (e.target.classList.contains("open-c")) {
                children.forEach((child) => {
                    child.classList.remove("hide")
                })
                button.querySelector(".close-c").classList.remove("hide")
            } else {
                children.forEach((child) => {
                    child.classList.add("hide")
                })
                button.querySelector(".open-c").classList.remove("hide")

            }
            e.target.classList.add("hide")
        })
        var invoice_table;

        $(document).on('submit', '#post_payment_status', function (e) {
            e.preventDefault();
            const submitButton = e.target.querySelector("button[type='submit']")
            if (submitButton) {
                submitButton.type = "button";
                submitButton.disabled = true;
            }
            let invoice_id = $('#invoice_modal_id').val();
            console.log(invoice_id)
            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;

            var formData = $(this).serialize();
            $.ajax({
                url: url,
                method: "POST",
                data: formData,
                success: function (response) {
                    if (response.status === "success") {
                        toastr.success(response.message)
                        location.reload();
                    } else {
                        toastr.error(response.message)
                    }


                },
                error: function (xhr) {
                    toastr.error("Error: " + xhr.status + " " + xhr.statusText);
                }
            });
        });

$(document).ready(function() {
    // Handle modal show event
    $('#discountFactorModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var invoiceId = button.data('invoice-id');
        var invoiceTotal = button.data('invoice-total') || 0;
        
        // Set the invoice ID and total in the form
        $('#invoice_id').val(invoiceId);
        $('#invoice_total').val(invoiceTotal);
        
        // Set the form action URL
        $('#discountFactorForm').attr('action', '{{url("admin/query-account")}}/' + invoiceId + '/add-discount');
        
        // Update the maximum allowed text
        $('#invoice_total_text').text('Maximum allowed: $' + parseFloat(invoiceTotal).toFixed(2));
        
        // Clear form fields and validation
        $('#discount_amount').val('').removeClass('is-invalid');
        $('#comments').val('');
        $('#discount_amount_error').text('');
        $('#discount_attachment_file').val('');
        $('#discount_attachment_url').val('');
        $('#discountFactorModal .file-text-input').val('');
        $('#discountFactorModal #progressBar').val(0);
        $('#discountFactorModal #attachment_preview').empty();
        $('#submit_discount_btn').prop('disabled', false);
    });

    // Real-time validation for discount amount
    $('#discount_amount').on('input', function() {
        var discountAmount = parseFloat($(this).val()) || 0;
        var invoiceTotal = parseFloat($('#invoice_total').val()) || 0;
        
        if (discountAmount > invoiceTotal) {
            $(this).addClass('is-invalid');
            $('#discount_amount_error').text('Discount amount cannot exceed invoice total of $' + invoiceTotal.toFixed(2));
            $('#submit_discount_btn').prop('disabled', true);
        } else {
            $(this).removeClass('is-invalid');
            $('#discount_amount_error').text('');
            $('#submit_discount_btn').prop('disabled', false);
        }
    });

    // Form submission validation
    $('#discountFactorForm').on('submit', function(e) {
        var discountAmount = parseFloat($('#discount_amount').val()) || 0;
        var invoiceTotal = parseFloat($('#invoice_total').val()) || 0;
        
        if (discountAmount > invoiceTotal) {
            e.preventDefault();
            $('#discount_amount').addClass('is-invalid');
            $('#discount_amount_error').text('Discount amount cannot exceed invoice total of $' + invoiceTotal.toFixed(2));
            return false;
        }
    });

    $(document).on('click', '#discountFactorModal .view-current-attachment', function () {
        var url = $(this).data('url');
        if (url) {
            window.open(url, '_blank');
        }
    });

    // ---- Invoice Adjustments (one of each type per request; more requests allowed later) ----
    var adjustmentRowSeq = 0;
    var adjustmentMaxRows = 2;
    var adjustmentExistingTypes = [];

    function refreshAdjustmentUi() {
        var $rows = $('#adjustmentRows .adjustment-card');
        var count = $rows.length;
        $('#adjustmentEmptyState').toggle(count === 0);
        $('#addAdjustmentRowBtn').toggle(count < adjustmentMaxRows);
        $rows.each(function (i) {
            $(this).find('.adjustment-number').text(i + 1);
        });
        syncAdjustmentTypeOptions();
        validateAdjustmentAmounts();
    }

    function syncAdjustmentTypeOptions() {
        var selected = [];
        $('#adjustmentRows .adjustment-type').each(function () {
            var v = $(this).val();
            if (v) selected.push(String(v));
        });
        $('#adjustmentRows .adjustment-type').each(function () {
            var $select = $(this);
            var current = String($select.val() || '');
            $select.find('option').each(function () {
                var optVal = String($(this).attr('value') || '');
                if (!optVal) return;
                var takenByOther = selected.indexOf(optVal) !== -1 && optVal !== current;
                $(this).prop('disabled', takenByOther);
            });
        });
    }

    function validateAdjustmentAmounts() {
        var invoiceTotal = parseFloat($('#adjustment_invoice_total').val()) || 0;
        var ok = true;
        $('#adjustmentRows .adjustment-card').each(function () {
            var $card = $(this);
            var type = String($card.find('.adjustment-type').val() || '');
            var amount = parseFloat($card.find('.adjustment-amount').val()) || 0;
            var $amount = $card.find('.adjustment-amount');
            var $err = $card.find('.adjustment-amount-error');

            if (type === '1') {
                $amount.attr('max', invoiceTotal);
            } else {
                $amount.removeAttr('max');
            }

            if (type === '1' && amount > invoiceTotal) {
                $amount.addClass('is-invalid');
                $err.text('Discount amount cannot be greater than invoice total of $' + invoiceTotal.toFixed(2));
                ok = false;
            } else if (amount <= 0 && $amount.val() !== '') {
                $amount.addClass('is-invalid');
                $err.text('Amount must be greater than 0');
                ok = false;
            } else {
                $amount.removeClass('is-invalid');
                $err.text('');
            }
        });
        $('#submit_adjustments_btn').prop('disabled', !ok || $('#adjustmentRows .adjustment-card').length === 0);
        return ok;
    }

    function addAdjustmentRow() {
        if ($('#adjustmentRows .adjustment-card').length >= adjustmentMaxRows) return;
        var index = adjustmentRowSeq++;
        var html = $('#invoiceAdjustmentRowTemplate').html()
            .replace(/__INDEX__/g, index)
            .replace(/__NUMBER__/g, $('#adjustmentRows .adjustment-card').length + 1);
        $('#adjustmentRows').append(html);
        refreshAdjustmentUi();
    }

    $('#invoiceAdjustmentsModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var invoiceId = button.data('invoice-id');
        var invoiceTotal = button.data('invoice-total') || 0;
        var invRef = button.data('inv-ref') || '';
        var remaining = parseInt(button.data('remaining'), 10);
        if (isNaN(remaining) || remaining < 1) remaining = 2;
        adjustmentMaxRows = Math.min(2, remaining);
        var existing = String(button.data('existing-types') || '');
        adjustmentExistingTypes = existing
            ? existing.split(',').map(function (v) { return String(v).trim(); }).filter(Boolean)
            : [];

        $('#adjustment_invoice_id').val(invoiceId);
        $('#adjustment_invoice_total').val(invoiceTotal);
        $('#adjustment_inv_ref_display').val(invRef);
        var formAction = '{{ url("admin/query-account") }}'.replace(/\/$/, '')
            + '/' + String(invoiceId).replace(/^\//, '')
            + '/add-adjustments';
        $('#invoiceAdjustmentsForm').attr('action', formAction);
        $('#adjustmentRows').empty();
        adjustmentRowSeq = 0;
        addAdjustmentRow();
        $('#submit_adjustments_btn').prop('disabled', false);
    });

    $(document).on('click', '#addAdjustmentRowBtn', function () {
        addAdjustmentRow();
    });

    $(document).on('click', '#invoiceAdjustmentsModal .adjustment-remove', function () {
        $(this).closest('.adjustment-card').remove();
        refreshAdjustmentUi();
    });

    $(document).on('change', '#invoiceAdjustmentsModal .adjustment-type', function () {
        syncAdjustmentTypeOptions();
        validateAdjustmentAmounts();
    });

    $(document).on('input change', '#invoiceAdjustmentsModal .adjustment-amount', function () {
        validateAdjustmentAmounts();
    });

    $('#invoiceAdjustmentsForm').on('submit', function (e) {
        var count = $('#adjustmentRows .adjustment-card').length;
        if (count < 1 || count > 2) {
            e.preventDefault();
            toastr.error('Please add Discount and/or Expedite/Shipment (max one of each) in this request.');
            return false;
        }
        if (!validateAdjustmentAmounts()) {
            e.preventDefault();
            toastr.error('Discount amount cannot be greater than the invoice total.');
            return false;
        }
        var missingAttachment = false;
        $('#adjustmentRows .adjustment-card').each(function () {
            var $card = $(this);
            var attachment = String($card.find('.image-url-input').val() || '').trim();
            var $err = $card.find('.adjustment-attachment-error');
            if (!attachment) {
                missingAttachment = true;
                $err.text('Attachment is required.');
            } else {
                $err.text('');
            }
        });
        if (missingAttachment) {
            e.preventDefault();
            toastr.error('Please upload an attachment for each adjustment.');
            return false;
        }
        var types = [];
        var duplicate = false;
        $('#adjustmentRows .adjustment-type').each(function () {
            var v = String($(this).val() || '');
            if (!v) return;
            if (types.indexOf(v) !== -1) duplicate = true;
            types.push(v);
        });
        if (duplicate) {
            e.preventDefault();
            toastr.error('Each adjustment type can only be used once.');
            return false;
        }
    });

    function syncRemoveAdjustmentSubmitState() {
        var checked = $('#removeAdjustmentList input[name="adjustment_ids[]"]:checked').length;
        $('#submit_remove_adjustments_btn').prop('disabled', checked < 1);
    }

    function renderRemoveAdjustmentList(items) {
        var $list = $('#removeAdjustmentList').empty();
        var $empty = $('#removeAdjustmentEmpty');
        if (!items || !items.length) {
            $empty.show();
            syncRemoveAdjustmentSubmitState();
            return;
        }
        $empty.hide();
        items.forEach(function (item) {
            var status = parseInt(item.status, 10);
            var badgeColor = status === 0 ? '#f0ad4e' : '#28a745';
            var details = [];
            if (parseFloat(item.discount_amount || 0) > 0) {
                details.push('Discount: ' + Number(item.discount_amount).toFixed(2));
            }
            if (parseFloat(item.shipment_amount || 0) > 0) {
                details.push('Shipment: ' + Number(item.shipment_amount).toFixed(2));
            }
            if (!details.length) {
                details.push('Amount: ' + Number(item.amount || 0).toFixed(2));
            }
            var warn = status === 2
                ? '<div style="color:#a94442;font-size:11px;margin-top:4px;">Will reverse applied amounts on the invoice.</div>'
                : '<div style="color:#8a6d3b;font-size:11px;margin-top:4px;">Pending request will be cancelled only.</div>';

            $list.append(
                '<label style="display:block;border:1px solid #dee2e6;border-radius:6px;padding:10px 12px;margin-bottom:8px;cursor:pointer;">'
                + '<div style="display:flex;gap:8px;align-items:flex-start;">'
                + '<input type="checkbox" name="adjustment_ids[]" value="' + String(item.id) + '" style="margin-top:3px;">'
                + '<div style="flex:1;">'
                + '<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">'
                + '<strong>#' + String(item.id) + ' — ' + String(item.type_label || 'Adjustment') + '</strong>'
                + '<span class="badge" style="background:' + badgeColor + ';color:#fff;">' + String(item.status_label || '') + '</span>'
                + '</div>'
                + '<div style="font-size:12px;color:#555;margin-top:4px;">' + details.join(' · ') + (item.created_at ? ' · ' + item.created_at : '') + '</div>'
                + warn
                + '</div></div></label>'
            );
        });
        syncRemoveAdjustmentSubmitState();
    }

    $('#removeInvoiceAdjustmentsModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var invoiceId = button.data('invoice-id');
        var invRef = button.data('inv-ref') || '';
        var raw = button.attr('data-adjustments') || '[]';
        var items = [];
        try {
            items = JSON.parse(raw);
            if (!Array.isArray(items)) items = [];
        } catch (e) {
            items = [];
        }

        $('#remove_adjustment_inv_ref_display').val(invRef);
        $('#remove_adjustment_comments').val('');
        var formAction = '{{ url("admin/query-account") }}'.replace(/\/$/, '')
            + '/' + String(invoiceId).replace(/^\//, '')
            + '/remove-adjustments';
        $('#removeInvoiceAdjustmentsForm').attr('action', formAction);
        renderRemoveAdjustmentList(items);
    });

    $(document).on('change', '#removeAdjustmentList input[name="adjustment_ids[]"]', function () {
        syncRemoveAdjustmentSubmitState();
    });

    $('#removeInvoiceAdjustmentsForm').on('submit', function (e) {
        var checked = $('#removeAdjustmentList input[name="adjustment_ids[]"]:checked').length;
        if (checked < 1) {
            e.preventDefault();
            toastr.error('Select at least one adjustment to remove.');
            return false;
        }
        if (!confirm('Remove the selected adjustment(s)? Approved ones will reverse invoice totals.')) {
            e.preventDefault();
            return false;
        }
    });

    // Handle Odoo Number Modal show event
    $('#odooNumberModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var invoiceId = button.data('invoice-id');
        var invRef = button.data('inv-ref');
        
        // Set the invoice ID and inv_ref in the form
        $('#odoo_invoice_id').val(invoiceId);
        $('#odoo_inv_ref').val(invRef);
        $('#inv_ref_display').val(invRef);
        
        // Set the form action URL
        $('#odooNumberForm').attr('action', '{{url("admin/query-account")}}/' + invoiceId + '/save-odoo-number');
        
        // Clear form fields and validation
        $('#odoo_number').val('').removeClass('is-invalid');
        $('#odoo_number_error').text('').hide();
        $('#submit_odoo_btn').prop('disabled', false);
    });

    // Handle Odoo Number Form submission
    $('#odooNumberForm').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = $('#submit_odoo_btn');
        var originalText = submitBtn.html();
        
        // Disable submit button
        submitBtn.prop('disabled', true);
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Submitting...');
        
        // Clear previous errors
        $('#odoo_number').removeClass('is-invalid');
        $('#odoo_number_error').text('').hide();
        
        var formData = form.serialize();
        var actionUrl = form.attr('action');
        
        var csrfToken = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();
        var ajaxHeaders = {};
        if (csrfToken) {
            ajaxHeaders['X-CSRF-TOKEN'] = csrfToken;
        }
        
        $.ajax({
            url: actionUrl,
            type: 'POST',
            data: formData,
            headers: ajaxHeaders,
            success: function(response) {
                if(response.status === 'success') {
                    $('#odooNumberModal').modal('hide');
                    toastr.success(response.message || 'Odoo Number saved successfully');
                    refreshTable();
                } else {
                    $('#odoo_number').addClass('is-invalid');
                    $('#odoo_number_error').text(response.message || 'An error occurred').show();
                    submitBtn.prop('disabled', false);
                    submitBtn.html(originalText);
                }
            },
            error: function(xhr) {
                var errorMessage = 'An error occurred while saving Odoo Number';
                if(xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if(xhr.responseJSON && xhr.responseJSON.errors) {
                    var errors = xhr.responseJSON.errors;
                    if(errors.odoo_id) {
                        errorMessage = errors.odoo_id[0];
                    }
                }
                $('#odoo_number').addClass('is-invalid');
                $('#odoo_number_error').text(errorMessage).show();
                submitBtn.prop('disabled', false);
                submitBtn.html(originalText);
            }
        });
    });
});

        $(document).on('keyup', '.amount-number', function (e) {
                console.log('change')
                var inputValue = $(this).val();

                // Remove any non-numeric characters except decimal point
                var cleanedValue = inputValue.replace(/[^0-9.]/g, '');

                // Check if the cleaned value is a valid decimal number
                if (/^\d*\.?\d*$/.test(cleanedValue)) {
                    // Update the input field value with the cleaned value
                    $(this).val(cleanedValue);
                } else {
                    // If input is not a valid decimal number, reset the input field
                    $(this).val('');
                }

            }
        );

        $(document).on('click', '#check_payment_invoice_btn', function (e) {
            let invoice_id = $(this).attr('data-action');


            let url = '/admin/us_estimated_invoice/check/invoice/' + invoice_id;

            $.ajax({
                url: url,
                method: "GET",
                success: function (response) {
                    $(".payment_status_modal_body").html(response);
                    $(".payment_status_modal").modal('show');
                },
                error: function (xhr) {
                    alert("Error: " + xhr.status + " " + xhr.statusText);
                }
        });
    });

    // Handle Remove Order Modal show event
    $('#removeOrderModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var invoiceId = button.data('invoice-id');
        var invRef = button.data('inv-ref');
        
        // Set the invoice ID and ref in the form
        $('#removeOrderInvoiceId').val(invoiceId);
        $('#removeOrderInvoiceRef').text(invRef);
        $('#removedOrderDetails').val('');
        
        // Clear table body
        $('#removeOrderTableBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');
        
        // Reset submit button
        $('#submitRemoveOrderBtn').prop('disabled', false).html('Remove Selected Orders');
        
        // Load invoice details via AJAX
        var csrfToken = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();
        $.ajax({
            url: '{{url("admin/query-account")}}/' + invoiceId + '/get-orders-for-removal',
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            success: function(response) {
                if(response.status === 'success') {
                    // Store data for later use
                    window.removeOrderModalData = response.data;
                    renderOrdersTable(response.data);
                    updateTotals(response.data);
                } else {
                    $('#removeOrderTableBody').html('<tr><td colspan="7" class="text-center text-danger">' + (response.message || 'Error loading orders') + '</td></tr>');
                }
            },
            error: function(xhr) {
                $('#removeOrderTableBody').html('<tr><td colspan="7" class="text-center text-danger">Error loading orders</td></tr>');
            }
        });
    });

    // Handle Remove Order Modal hide event - reset state when modal is closed
    $('#removeOrderModal').on('hidden.bs.modal', function () {
        // Clear removed order details
        $('#removedOrderDetails').val('');
        
        // Clear stored modal data
        window.removeOrderModalData = null;
        
        // Reset all rows if any were disabled (remove disabled class and restore button states)
        $('#removeOrderTableBody tr').each(function() {
            var row = $(this);
            if(row.hasClass('disabled-row')) {
                row.removeClass('disabled-row');
                row.css('opacity', '1');
                row.css('text-decoration', 'none');
                var btn = row.find('.remove-order-row-btn');
                if(btn.length) {
                    btn.text('Remove').removeClass('btn-success').addClass('btn-danger');
                }
            }
        });
        
        // Reset submit button
        $('#submitRemoveOrderBtn').prop('disabled', false).html('Remove Selected Orders');
    });

    // Render orders table
    function renderOrdersTable(data) {
        var tbody = $('#removeOrderTableBody');
        tbody.empty();
        
        if(!data.orders || data.orders.length === 0) {
            tbody.html('<tr><td colspan="7" class="text-center">No orders found</td></tr>');
            return;
        }
        
        data.orders.forEach(function(order, index) {
            var statusDot = '';
            var isInProduction = false;
            if(order.order && order.order.new_status == 3) {
                statusDot = '<span class="dot green"></span>';
                isInProduction = true;
            } else if(order.pdf_main) {
                statusDot = '<span class="dot yellow"></span>';
            } else {
                statusDot = '<span class="dot red"></span>';
            }
            
            var orderNo = order.order ? order.order.order_ref : '-';
            var jobName = order.heading || '-';
            
            // Disable remove button and row if order is in production
            var removeButton = '';
            var rowClass = '';
            var rowStyle = '';
            if(isInProduction) {
                removeButton = '<button type="button" class="btn btn-sm btn-secondary" disabled title="Cannot remove orders in production">In Production</button>';
                rowClass = 'production-row';
                rowStyle = 'background-color: #f8f9fa;';
            } else {
                removeButton = '<button type="button" class="btn btn-sm btn-danger remove-order-row-btn">Remove</button>';
            }
            
            var row = '<tr data-detail-id="' + order.id + '" data-line-total="' + order.line_total + '" data-in-production="' + (isInProduction ? '1' : '0') + '" class="' + rowClass + '" style="' + rowStyle + '">' +
                '<td>' + orderNo + '</td>' +
                '<td>' + jobName + '</td>' +
                '<td>' + statusDot + '</td>' +
                '<td>' + order.unit_quantity + '</td>' +
                '<td>' + parseFloat(order.unit_price).toFixed(3) + '</td>' +
                '<td>' + data.currency_symbol + ' ' + parseFloat(order.line_total).toFixed(2) + '</td>' +
                '<td>' + removeButton + '</td>' +
                '</tr>';
            tbody.append(row);
        });
    }

    // Update totals
    function updateTotals(data) {
        // Exclude only disabled rows (selected for removal) from totals
        // Production rows should be included in totals since they remain in the invoice
        var activeRows = $('#removeOrderTableBody tr:not(.disabled-row)');
        var subTotal = 0;
        
        activeRows.each(function() {
            var lineTotal = parseFloat($(this).data('line-total') || 0);
            subTotal += lineTotal;
        });
        
        var shipping = parseFloat(data.invoice.shipping || 0);
        var discount = parseFloat(data.invoice.discount_amount || 0);
        var tax = parseFloat(data.invoice.tax || 0);
        var total = subTotal + tax + shipping - discount;
        
        var currencySymbol = data.currency_symbol || '$';
        
        $('#removeOrderSubTotal').text(currencySymbol + ' ' + subTotal.toFixed(2));
        $('#removeOrderShipping').text(currencySymbol + ' ' + tax.toFixed(2));
        $('#removeOrderDiscount').text(currencySymbol + ' ' + discount.toFixed(2));
        $('#removeOrderShippingAmount').text(currencySymbol + ' ' + shipping.toFixed(2));
        $('#removeOrderTotal').text(currencySymbol + ' ' + total.toFixed(2));
    }

    // Handle remove order row button click
    $(document).on('click', '.remove-order-row-btn', function() {
        var row = $(this).closest('tr');
        var detailId = row.data('detail-id');
        var isInProduction = row.data('in-production') == 1;
        
        // Prevent removing orders in production
        if(isInProduction) {
            toastr.warning('Cannot remove orders that are in production');
            return;
        }
        
        if(row.hasClass('disabled-row')) {
            // Re-enable row
            row.removeClass('disabled-row');
            row.css('opacity', '1');
            row.css('text-decoration', 'none');
            $(this).text('Remove').removeClass('btn-success').addClass('btn-danger');
        } else {
            // Disable row
            row.addClass('disabled-row');
            row.css('opacity', '0.5');
            row.css('text-decoration', 'line-through');
            $(this).text('Restore').removeClass('btn-danger').addClass('btn-success');
        }
        
        // Update totals - use stored modal data
        if(window.removeOrderModalData) {
            updateTotals(window.removeOrderModalData);
        }
        
        // Update removed order details (exclude production rows)
        var removedIds = [];
        $('#removeOrderTableBody tr.disabled-row').each(function() {
            var inProduction = $(this).data('in-production') == 1;
            if(!inProduction) {
                removedIds.push($(this).data('detail-id'));
            }
        });
        $('#removedOrderDetails').val(removedIds.join(','));
    });

    // Handle Remove Order Form submission
    $('#removeOrderForm').on('submit', function(e) {
        e.preventDefault();
        
        if(!confirm('Are you sure you want to remove the selected orders?')) {
            return;
        }
        
        var form = $(this);
        var submitBtn = $('#submitRemoveOrderBtn');
        var originalText = submitBtn.html();
        var invoiceId = $('#removeOrderInvoiceId').val();
        var removedDetails = $('#removedOrderDetails').val();
        
        if(!removedDetails) {
            toastr.warning('Please select at least one order to remove');
            return;
        }
        
        // Check if any selected orders are in production
        var hasProductionOrders = false;
        var removedIds = removedDetails.split(',');
        $('#removeOrderTableBody tr').each(function() {
            var detailId = $(this).data('detail-id');
            var inProduction = $(this).data('in-production') == 1;
            if(removedIds.indexOf(String(detailId)) !== -1 && inProduction) {
                hasProductionOrders = true;
                return false; // break loop
            }
        });
        
        if(hasProductionOrders) {
            toastr.error('Cannot remove orders that are in production. Please deselect them and try again.');
            return;
        }
        
        // Disable submit button
        submitBtn.prop('disabled', true);
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');
        
        var formData = form.serialize();
        var csrfToken = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();
        
        $.ajax({
            url: '{{url("admin/query-account")}}/' + invoiceId + '/remove-orders',
            type: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            success: function(response) {
                if(response.status === 'success') {
                    $('#removeOrderModal').modal('hide');
                    toastr.success(response.message || 'Orders removed successfully');
                    refreshTable();
                } else {
                    toastr.error(response.message || 'Failed to remove orders');
                    submitBtn.prop('disabled', false);
                    submitBtn.html(originalText);
                }
            },
            error: function(xhr) {
                var errorMessage = 'An error occurred while removing orders';
                if(xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                toastr.error(errorMessage);
                submitBtn.prop('disabled', false);
                submitBtn.html(originalText);
            }
        });
    });

    </script>


    <script>
        $(document).on('change', '.changestatus', function () {
            var selection = $(this).find('option:selected');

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
                        url: '/admin/us-estimate-invoice/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                        },
                        success: function (response) {
                            // Handle success response
                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
                        },
                        error: function (xhr, status, error) {
                            // Handle error response
                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
                        }
                    });
                } else {
                    $(this).val("");
                    // User clicked "Cancel"
                    // Perform any necessary cleanup or handle the cancellation
                    console.log("Cancel clicked");
                }
            }


        });
        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes
            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
            modal.find('.modal-body #bill_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#del').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Cancel This  Order ' + ref_no + '');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });

        $('#del').on('hidden.bs.modal', function () {
            var $form = $('#cancelInvoiceForm');
            if ($form.length && $form[0]) {
                $form[0].reset();
            }
            $('#order_id').val('');
            $('#cancelInvoiceSubmitBtn').prop('disabled', false).text('yes Delete it.');
        });

        $(document).on('submit', '#cancelInvoiceForm', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $submitBtn = $('#cancelInvoiceSubmitBtn');
            var invoiceId = $.trim($('#order_id').val() || '');
            var originalBtnText = $submitBtn.text();

            if (!invoiceId) {
                toastr.error('Invoice not found');
                return false;
            }

            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function (response) {
                    var status = (response && (response.status || response['alert-type'])) || '';
                    var message = (response && response.message) ? response.message : 'Request completed';

                    if (status === 'success') {
                        toastr.success(message);
                        $('#del').modal('hide');
                        if (typeof refreshTable === 'function') {
                            refreshTable();
                        } else {
                            location.reload();
                        }
                    } else {
                        if (response && response.key === 'new_layer' && response.new_message) {
                            toastr.warning(response.new_message);
                        } else {
                            toastr.error(message || 'Failed to cancel invoice');
                        }
                        $submitBtn.prop('disabled', false).text(originalBtnText);
                    }
                },
                error: function (xhr) {
                    var errorMessage = 'Request failed';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    toastr.error(errorMessage);
                    $submitBtn.prop('disabled', false).text(originalBtnText);
                }
            });

            return false;
        });

        $('#proforma_invoice').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes
            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
            modal.find('.modal-body #bill_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#approve_by_customer').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var invoice_id = button.data('invoice_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no + ' is approved by customer?');
            modal.find('.modal-body #invoice_id').val(invoice_id);
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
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
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });

    </script>

    <script>
       

        $(document).on('click', '.approve-merge-invoice', function () {
            const id = $(this).data("id")
            $("#approveMergeInvoiceForm").attr('action', `/admin/query-account/${id}/approve-merge-invoice`)
            $("#cancelMergeInvoiceForm").attr('action', `/admin/query-account/${id}/cancel-merge-invoice`)
            alert(id)
        });

        $(document).on('click', '.request-to-delete', function (e) {
            const element = e.currentTarget;
            if (confirm("Are you sure you want to proceed?")) {
                    const id = element.getAttribute("data-id")
                    const data = {
                        id: id,
                        _token: csrfToken
                    }
                    const xhr = new XMLHttpRequest();
                    xhr.open("POST", `${baseURL}/admin/invoices-to-delete`, true);
                    xhr.setRequestHeader("Content-Type", "application/json");
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4) {
                            if (xhr.status === 200) {
                                const response = JSON.parse(xhr.responseText);

                                if (response.status === true) {
                                    element.parentElement.remove()
                                    toastr.success(response.message);
                                } else {
                                    toastr.error(response.message);
                                }
                            } else {
                                console.error("Error:", xhr.status, xhr.statusText);
                            }
                        }
                    };
                    xhr.onerror = function (error) {
                        console.error("Network error:", error);
                    };
                    xhr.send(JSON.stringify(data));
                } else {
                    console.log("User canceled.");
                }
        });

        $(document).ready(function () {
            let activeTab = localStorage.getItem(activeTabKey) ?? 'pending_order_invoices';
            $('.browse-heading-tab').each(function(index,element) {
                const tabName = $(element).data('tabname');
                $(element).toggleClass('active', tabName === activeTab);
            });
            refreshTable()
        });

         function refreshTable(searchWithRefNo = null) {
            const tableBody = $('#tableBody');
            const activeTab = $('.browse-heading-tab.active')?.data('tabname')
            
            // Get previous search value from DataTable before destroying
            let previousSearch = '';
            if ($.fn.DataTable.isDataTable('#orderTable')) {
                previousSearch = $('#orderTable').DataTable().search();
            }
            
            tableBody.html(
                '<tr><td colspan="100%" class="text-center" style="padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Loading table data...</td></tr>'
                );

            var tableDataParams = {
                date_filter: localStorage.getItem(activeTabKey + 'date_filter'),
                customer: localStorage.getItem(activeTabKey + 'customer_filter'),
                sale_rep: localStorage.getItem(activeTabKey + 'representative_filter'),
                department_filter: localStorage.getItem(activeTabKey + 'department_filter') || 'all',
                payment_status: localStorage.getItem(activeTabKey + 'payment_status_filter') || 'all',
                product_filter: localStorage.getItem(activeTabKey + 'products_filter') || 'all',
                type_filter: localStorage.getItem(activeTabKey + 'type_filter') || 'all',
                tab: localStorage.getItem(activeTabKey),
                searchWithRefNo: searchWithRefNo,
                hide_testing: localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0',
            };
            if (tableDataParams.date_filter === 'custom') {
                tableDataParams.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                tableDataParams.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
            }
            $.ajax({
                url: '/admin/query-account/get/table-data',
                type: 'GET',
                data: tableDataParams,
                success: function(response) {
                    if(response.status !== 'success'){
                        tableBody.html(
                            '<tr><td colspan="100%" class="text-center alert alert-danger">Error loading table data. Please try again.</td></tr>'
                            );
                        return;
                    }
                    console.log("Table data loaded", response.html);
                    // Reinitialize DataTable after loading data
                    if ($.fn.DataTable.isDataTable('#orderTable')) {
                        $('#orderTable').DataTable().destroy();
                    }
                    
                    tableBody.html(response.html);
                    var table = $('#orderTable').DataTable({
                        order: false,
                        pageLength: 50
                    });
                    
                    // Restore previous search value
                    if(previousSearch) {
                        table.search(previousSearch).draw();
                    }

                    Object.entries(response.counts).forEach(([key, countData]) => {
                        console.log("key", key, "countData", countData);
                        console.log("countData", key, countData);
                        $(`#${key}_count`).text(`(${countData})`);
                    });

                },
                error: function(xhr, status, error) {
                    tableBody.html(
                        '<tr><td colspan="100%" class="text-center alert alert-danger">Error loading table data. Please try again.</td></tr>'
                        );
                    console.error('Error loading table:', error);
                },
                complete: function() {
                    // Re-enable all tabs
                    $('.browse-heading-tab').css('pointer-events', 'auto').removeClass('disabled');
                }
            });
        }


    $(document).on('click', '.browse-heading-tab', function() {
        const $tab = $(this);
        $tab.css('pointer-events', 'none').addClass('disabled');
        const activeTab = $tab?.data('tabname');
        console.log("activeTab", activeTab);
        localStorage.setItem(activeTabKey, activeTab);
        $('.browse-heading-tab').each(function(index,element) {
            const tabName = $(element).data('tabname');
            console.log("tabName", tabName, "activeTab", activeTab, tabName === activeTab);
            $(element).toggleClass('active', tabName === activeTab);
        });
        const searchWithRefNo = document.getElementById("ref_no_search");
        if(searchWithRefNo){
            searchWithRefNo.value = "";
        }
        refreshTable();
    });
    </script>

    <style>
        /* Dot styles for production status */
        .dot {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin: 0 2px;
        }
        .dot.green {
            background-color: #28a745;
        }
        .dot.yellow {
            background-color: #ffc107;
        }
        .dot.red {
            background-color: #dc3545;
        }
        
        /* Disabled row styles */
        .disabled-row {
            opacity: 0.5;
            text-decoration: line-through;
            background-color: #f8f9fa !important;
        }
        .disabled-row td {
            color: #6c757d;
        }
        /* Parent Invoice Row Styling - Beautiful Indigo/Purple Gradient */
        .parent-invoice-row {
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.12) 0%, rgba(139, 92, 246, 0.08) 100%) !important;
            border-left: 4px solid #6366f1 !important;
            font-weight: 500;
            position: relative;
        }
        
        .parent-invoice-row::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, #6366f1 0%, #8b5cf6 100%);
            box-shadow: 0 0 10px rgba(99, 102, 241, 0.4);
        }
        
        .parent-invoice-row:hover {
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.18) 0%, rgba(139, 92, 246, 0.12) 100%) !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            transform: translateX(2px);
        }
        
        .parent-invoice-row td {
            border-top: 2px solid rgba(99, 102, 241, 0.25) !important;
            background: transparent !important;
        }
        
        /* Child Invoice Row Styling - Beautiful Teal/Cyan Gradient */
        .child-invoice-row {
            background: linear-gradient(90deg, rgba(20, 184, 166, 0.1) 0%, rgba(6, 182, 212, 0.06) 100%) !important;
            border-left: 3px solid #14b8a6 !important;
            position: relative;
        }
        
        .child-invoice-row::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(180deg, #14b8a6 0%, #06b6d4 100%);
            opacity: 0.7;
        }
        
        .child-invoice-row:hover {
            background: linear-gradient(90deg, rgba(20, 184, 166, 0.15) 0%, rgba(6, 182, 212, 0.1) 100%) !important;
            box-shadow: 0 2px 8px rgba(20, 184, 166, 0.2);
            transform: translateX(1px);
        }
        
        .child-invoice-row td {
            border-top: 1px solid rgba(20, 184, 166, 0.2) !important;
            background: transparent !important;
        }
        
        /* Child connector line styling */
        .child-connector {
            pointer-events: none;
        }
        
        .child-connector i {
            border-radius: 50%;
            box-shadow: 0 2px 6px rgba(20, 184, 166, 0.4);
            background: white;
        }
        
        .child-connector div {
            background: linear-gradient(to bottom, #14b8a6, #06b6d4) !important;
            opacity: 0.6;
        }
        
        /* Badge styling improvements */
        .parent-invoice-row .badge {
            box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3);
            padding: 4px 8px;
            border-radius: 12px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
        }
        
        .child-invoice-row .badge {
            box-shadow: 0 2px 6px rgba(20, 184, 166, 0.3);
            padding: 4px 8px;
            border-radius: 12px;
            background: linear-gradient(135deg, #14b8a6 0%, #06b6d4 100%) !important;
        }
        
        /* Smooth transitions */
        .parent-invoice-row,
        .child-invoice-row {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Add subtle glow effect on parent rows */
        .parent-invoice-row::after {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(180deg, transparent, rgba(99, 102, 241, 0.3), transparent);
            pointer-events: none;
        }
        
        /* Add subtle glow effect on child rows */
        .child-invoice-row::after {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 1px;
            background: linear-gradient(180deg, transparent, rgba(20, 184, 166, 0.2), transparent);
            pointer-events: none;
        }
        
        /* Icon styling for parent */
        .parent-invoice-row .voyager-list {
            animation: pulse 2s infinite;
            color: #6366f1 !important;
        }
        
        .child-invoice-row .voyager-arrow-right {
            color: #14b8a6 !important;
        }
        
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.8;
                transform: scale(1.05);
            }
        }
        
        /* Ensure proper spacing for indented child rows */
        .child-invoice-row td:first-child {
            padding-left: 30px !important;
        }
        
        /* Table row grouping visual enhancement */
        .parent-invoice-row + .child-invoice-row {
            border-top: none !important;
        }
        
        .child-invoice-row + .child-invoice-row[data-parent-id] {
            border-top: 1px dashed rgba(20, 184, 166, 0.4) !important;
        }
        
        /* Ensure regular table rows don't conflict */
        #orderTable tbody tr:not(.parent-invoice-row):not(.child-invoice-row):hover {
            background-color: #f5f5f5 !important;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .child-invoice-row td:first-child {
                padding-left: 20px !important;
            }
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        $('#exportInvoiceColumnsModal').on('show.bs.modal', function () {
            var list = $('#exportInvoiceColumnList').empty();
            $('#orderTable thead th').each(function (index) {
                var name = $(this).text().trim();
                if (!name || name.toLowerCase() === 'actions') {
                    return;
                }
                list.append(
                    '<label style="display:block;margin:4px 0;">' +
                    '<input type="checkbox" class="export-invoice-column" data-index="' + index + '" checked> ' +
                    name + '</label>'
                );
            });
            $('#exportInvoiceCheckAll').prop('checked', true);
        });
        $(document).on('change', '#exportInvoiceCheckAll', function () {
            $('.export-invoice-column').prop('checked', this.checked);
        });
        $('#exportInvoiceExcelBtn').on('click', function () {
            if (typeof XLSX === 'undefined' || !XLSX.writeFile || !window.__invoiceExcelSupportsStyles) {
                var loader = document.createElement('script');
                loader.src = 'https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.min.js';
                loader.onload = function () {
                    window.__invoiceExcelSupportsStyles = true;
                    $('#exportInvoiceExcelBtn').trigger('click');
                };
                loader.onerror = function () { alert('Excel library could not be loaded.'); };
                document.head.appendChild(loader);
                return;
            }
            var indexes = $('.export-invoice-column:checked').map(function () {
                return parseInt($(this).data('index'), 10);
            }).get();
            if (!indexes.length) {
                alert('Select at least one column.');
                return;
            }
            var headers = indexes.map(function (index) {
                return $('#orderTable thead th').eq(index).text().trim();
            });
            var rows = [headers];
            var rowLineCounts = [1];
            var table = $.fn.DataTable.isDataTable('#orderTable') ? $('#orderTable').DataTable() : null;
            var bodyRows = table ? table.rows({search: 'applied'}).nodes() : $('#orderTable tbody tr');
            $(bodyRows).each(function () {
                if ($(this).hasClass('parent-invoice-row')) {
                    return;
                }
                var cells = $(this).find('td');
                var maxLines = 1;
                rows.push(indexes.map(function (index) {
                    var header = headers[indexes.indexOf(index)];
                    var value = cells.eq(index).text().replace(/\s+/g, ' ').trim();
                    if (header === 'Representative') {
                        var agent = cells.eq(index).find('.agent-name').first().text().replace(/\s+/g, ' ').trim();
                        if (agent) {
                            value = agent;
                        }
                    }
                    if (header === 'Query') {
                        var query = cells.eq(index).clone();
                        query.find('img').remove();
                        value = query.text().replace(/\s+/g, ' ').replace(/\bP\d+:\s*/g, '').trim();
                    }
                    if (header === 'Name') {
                        var nameHtml = cells.eq(index).find('p').html();
                        if (nameHtml == null || nameHtml === '') {
                            nameHtml = cells.eq(index).html() || '';
                        }
                        var names = String(nameHtml).split(/<br\s*\/?>/i).map(function (part) {
                            return $('<div>').html(part).text().replace(/\s+/g, ' ').trim();
                        }).filter(Boolean);
                        value = names.length ? names.join('\r\n') : value;
                        maxLines = Math.max(maxLines, names.length || 1);
                    }
                    if (header === 'Details') {
                        var details = cells.eq(index).clone();
                        details.find('[style*="display: none"], [style*="display:none"]').remove();
                        var refs = details.find('span').map(function () {
                            return $(this).text().replace(/\s+/g, ' ').trim();
                        }).get().filter(Boolean);
                        value = refs.length ? refs.join('\r\n') : details.text().replace(/\s+/g, ' ').trim();
                        maxLines = Math.max(maxLines, refs.length || 1);
                    }
                    if (header === 'Odoo ID') {
                        var odooCell = cells.eq(index).clone();
                        odooCell.find('span').remove();
                        var odooText = odooCell.html() || '';
                        value = $('<div>').html(String(odooText).split(/<br\s*\/?>/i)[0] || '').text().replace(/\s+/g, ' ').trim();
                        if (!value || /^not posted$/i.test(value)) {
                            value = '';
                        }
                    }
                    if (header === 'Payment Status') {
                        var statusSpan = cells.eq(index).find('span').first().text().replace(/\s+/g, ' ').trim();
                        value = statusSpan || value.replace(/Unverified/gi, '').replace(/\s+/g, ' ').trim();
                    }
                    if (header === 'Amount' || header === 'Paid') {
                        value = value.replace(/^[A-Za-z]{2,4}\s+/, '');
                    }
                    return value;
                }));
                rowLineCounts.push(maxLines);
            });
            var sheet = XLSX.utils.aoa_to_sheet(rows);
            var wrapHeaders = { Name: true, Details: true };
            var minWidths = {
                Representative: 16,
                Invoice: 14,
                Project: 12,
                Query: 16,
                Name: 28,
                Company: 22,
                State: 10,
                Amount: 12,
                Paid: 12,
                Date: 12,
                Details: 14,
                'Odoo ID': 14,
                'Payment Status': 14
            };
            sheet['!cols'] = headers.map(function (header, c) {
                var maxLen = String(header || '').length;
                for (var r = 1; r < rows.length; r++) {
                    var cellText = String(rows[r][c] == null ? '' : rows[r][c]);
                    cellText.split(/\r?\n/).forEach(function (line) {
                        maxLen = Math.max(maxLen, line.length);
                    });
                }
                var minW = minWidths[header] || 12;
                return { wch: Math.min(42, Math.max(minW, maxLen + 2)) };
            });
            for (var r = 0; r < rows.length; r++) {
                for (var c = 0; c < headers.length; c++) {
                    var addr = XLSX.utils.encode_cell({ r: r, c: c });
                    if (!sheet[addr]) {
                        continue;
                    }
                    var shouldWrap = !!wrapHeaders[headers[c]] && r > 0;
                    sheet[addr].s = {
                        alignment: {
                            vertical: 'center',
                            horizontal: 'center',
                            wrapText: shouldWrap
                        }
                    };
                }
            }
            sheet['!rows'] = rowLineCounts.map(function (lines) {
                return { hpt: Math.max(22, lines * 18) };
            });
            var book = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(book, sheet, 'Invoices');
            var now = new Date();
            var two = function (n) { return String(n).padStart(2, '0'); };
            var stamp = now.getFullYear() + '-' + two(now.getMonth() + 1) + '-' + two(now.getDate())
                + 'T' + two(now.getHours()) + '-' + two(now.getMinutes()) + '-' + two(now.getSeconds());
            XLSX.writeFile(book, 'Invoices-' + stamp + '.xlsx');
            $('#exportInvoiceColumnsModal').modal('hide');
        });
    </script>

@stop
