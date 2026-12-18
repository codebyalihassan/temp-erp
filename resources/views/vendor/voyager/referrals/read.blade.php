@extends('voyager::master')

@php  $access = new App\Referral(); $view = true;@endphp
@can('read',$access)

@section('css')
<style>
    .date-range-filter {
        display: flex;
        align-items: center;
        gap: 10px;
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        padding: 10px 15px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border: 1px solid #e0e0e0;
    }
    
    .date-range-filter label {
        margin: 0;
        font-weight: 600;
        color: #495057;
        font-size: 13px;
        white-space: nowrap;
    }
    
    .date-range-input {
        position: relative;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .date-range-input input[type="date"] {
        padding: 8px 12px;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        font-size: 13px;
        color: #495057;
        background-color: #fff;
        transition: all 0.3s ease;
        min-width: 150px;
    }
    
    .date-range-input input[type="date"]:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .date-range-input .date-separator {
        color: #6c757d;
        font-weight: 600;
        font-size: 14px;
    }
    
    .date-range-filter .btn-apply {
        padding: 8px 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        white-space: nowrap;
    }
    
    .date-range-filter .btn-apply:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    
    .date-range-filter .btn-apply:active {
        transform: translateY(0);
    }
    
    .date-range-filter .btn-reset {
        padding: 8px 15px;
        background: #6c757d;
        color: white;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        white-space: nowrap;
    }
    
    .date-range-filter .btn-reset:hover {
        background: #5a6268;
        transform: translateY(-1px);
    }
    
    .commission-calculation {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-wrap: wrap;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        padding: 10px 15px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .commission-calculation span[id] {
        font-weight: 700;
        transition: all 0.3s ease;
    }
    
    .commission-calculation .calc-label {
        font-size: 12px;
        font-weight: 500;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    #totalCommission, #totalPayout, #remainingAmount {
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0.5; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    
    .commission-log-row {
        transition: opacity 0.2s ease;
    }
    
    #saveTransactionBtn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .table-updating {
        opacity: 0.5;
        pointer-events: none;
        position: relative;
    }
    
    .table-updating::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 30px;
        height: 30px;
        margin: -15px 0 0 -15px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    .amount-clickable{
        cursor: pointer;
        color: #007bff !important;
    }

    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    @media (max-width: 768px) {
        .panel-header {
            flex-direction: column !important;
            align-items: flex-start !important;
        }
        
        .date-range-filter {
            flex-direction: column;
            align-items: stretch;
        }
        
        .date-range-input {
            flex-direction: column;
            width: 100%;
        }
        
        .date-range-input input[type="date"] {
            width: 100%;
            min-width: auto;
        }
        
        .date-range-filter .btn-apply,
        .date-range-filter .btn-reset {
            width: 100%;
            margin-top: 5px;
        }
        
        .commission-calculation {
            width: 100%;
            margin-top: 10px;
            justify-content: center;
            font-size: 14px;
        }
        
        .commission-calculation span {
            font-size: 14px !important;
        }
        
        .commission-calculation span[id="remainingAmount"] {
            font-size: 16px !important;
        }
    }
    .print-show{
        display: none;
    }
    @media print {
        .print-show{
            display: block;
        }
        .print-hide-link{
            display: none;
        }
    }
</style>
@endsection

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Referral
                </p>
                {{--                @can('payout',$access)--}}
                <button data-toggle="modal" data-target="#ledgerAdjustment" class="btn btn-warning">
                    <span>+ Payout</span>
                </button>
                {{--                @endcan--}}
                @can('edit',$access)
                    <a class="btn btn-primary" href="{{url("admin/referrals/$referral->id/edit")}}"> <i
                            class="voyager-edit"></i><span>Edit</span></a>
                @endcan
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
    @section('content')

        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-header">
                                <h3 style="padding-left: 10px">Personal Information</h3>
                            </div>
                            <div class="panel-body">
                                @include("vendor.voyager.referrals.fields")
                            </div>
                        </div>
                        <div class="panel panel-bordered">
                            <div class="panel-header">
                                <h3 style="padding-left: 10px">Customers</h3>
                            </div>
                            <div class="panel-body">
                                @include("vendor.voyager.referrals.customers")
                            </div>
                        </div>
                        <div class="panel panel-bordered">
                            <div class="panel-header" style="display: flex;justify-content: space-between;align-items: center;flex-wrap: wrap;padding: 15px 10px;" >
                                <h3 style="margin: 5px 0;">Commission Logs <span style="font-weight: bold;">({{@$referral->name}})</span></h3>
                                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                    <div class="date-range-filter">
                                        <label for="startDate">
                                            <i class="voyager-calendar"></i> Date Range:
                                        </label>
                                        <div class="date-range-input">
                                            <input type="date" id="startDate" name="start_date" min="2025-08-24" value="">
                                            <span class="date-separator">to</span>
                                            <input type="date" id="endDate" name="end_date" min="2025-08-24" value="">
                                        </div>
                                        <div style="display: flex; gap: 5px; margin-top: 5px; flex-wrap: wrap;">
                                            <button type="button" class="btn-apply" id="applyDateFilter">
                                                <i class="voyager-check"></i> Apply
                                            </button>
                                            <button type="button" class="btn-reset" id="resetDateFilter">
                                                <i class="voyager-x"></i> Reset
                                            </button>
                                            <button type="button" class="btn-apply" id="exportReferralCommissionCsv" title="Export logs for the current date range as Excel"
                                                    style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">
                                                <i class="voyager-download"></i> Export Excel
                                            </button>
                                        </div>
                                    </div>
                                    <div class="commission-calculation" title="Commission Calculation">
                                        <span style="color: #0ea5e9;" title="Brought Forward">Brought: $<span id="broughtForward">0</span></span>
                                        <span style="color: #666; margin: 0 6px;">|</span>
                                        <span style="color: #007bff;" title="Commission (period)">+$<span id="totalCommission">0</span></span>
                                        <span style="color: #dc3545; font-weight: 600;">−</span>
                                        <span style="color: #dc3545;" title="Payout (period)">$<span id="totalPayout">0</span></span>
                                        <span style="color: #666; margin: 0 6px;">=</span>
                                        <span class="calc-label" style="color: #28a745;">Balance:</span>
                                        <span style="color: #28a745; font-size: 18px; font-weight: 800;" title="Remaining (period)">$<span id="remainingAmount">0</span></span>
                                        <span style="color: #666; margin: 0 6px;">|</span>
                                        <span style="color: #8b5cf6;" title="Carried Forward">Carried: $<span id="carriedForward">0</span></span>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-body">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" id="remaining" value="{{$remaining}}">
        <div class="modal fade" id="ledgerAdjustment">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Add Referral Payout</h4>
                    </div>
                    <form id="transactionForm" data-referral-id="{{$referral->id}}">
                        @csrf
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="transaction-date">Payout Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="transaction-date"
                                               name="transaction_date" value="{{ date('Y-m-d') }}" 
                                               min="2025-08-24" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Amount <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="transaction-amount" min="1"
                                               max="{{$remaining}}" name="amount"
                                               placeholder="Max: {{$remaining}}" required>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div style="padding: 0px ;margin-bottom: 0px;display: flex;flex-direction: column"
                                         class="fire form-group" data-dir="referral-transactions">
                                        <label class="font-weight-bold" for="name">Proof:<span
                                                class="color">*</span></label>
                                        <div>
                                            <input type='file' accept="image/*,application/pdf" required multiple
                                                   class='referralAdjustmentProof form-control firebase-upload-file'>
                                            <!-- Paste input field (like WhatsApp) -->
                                            <input type="text" class="form-control file-text-input"
                                                placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                                autocomplete="off">
                                            <input type='hidden'
                                                   class='image-url-input' name="proof">
                                            <progress value='0' max='100' style="width: 100%;"
                                                      id='progressBar'></progress>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="name">Description</label>
                                        <textarea type="number" class="form-control" name="description" rows="5"
                                                  placeholder="Describe Here"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                            <button type="submit" id="saveTransactionBtn" class="btn btn-warning">
                                <i class="voyager-check"></i> Save
                            </button>
                            <button type="button" class="btn btn-default" data-dismiss="modal">
                                <i class="voyager-x"></i> Close
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Image Preview Modal -->
        <div class="modal fade" id="proofImageModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">Proof Image</h4>
                    </div>
                    <div class="modal-body" style="text-align: center; padding: 20px;">
                        <img id="proofImagePreview" src="" alt="Proof Image" style="max-width: 100%; height: auto; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @section('javascript')

        <script>
            const transactionAmount = document.getElementById("transaction-amount")
            const remaining = document.getElementById("remaining").value
            
            let commissionTable;
            let isFileUploading = false; // Track file upload state
            let fileUploadRequired = false; // Track if file upload is required
            
            
            
            $(document).ready(function () {
                // Set minimum date (August 24, 2025)
                const minDate = '2025-08-24';
                $('#startDate').attr('min', minDate);
                $('#endDate').attr('min', minDate);

                filterCommissionLogsByDate('', '');
                
                // Initialize DataTable
                // commissionTable = $(".tablemain").DataTable({
                //     "order": [[0, 'desc']],
                //     "pageLength": 100,
                //     "dom": 'frtip'
                // });
                
                // Date range filter validation and change handlers
                $('#startDate, #endDate').on('change', function() {
                    const startDate = $('#startDate').val();
                    const endDate = $('#endDate').val();
                    
                    // Validate minimum date
                    if (startDate && new Date(startDate) < new Date(minDate)) {
                        toastr.error(`Start date cannot be earlier than ${minDate}`);
                        $('#startDate').val('');
                        return;
                    }
                    
                    if (endDate && new Date(endDate) < new Date(minDate)) {
                        toastr.error(`End date cannot be earlier than ${minDate}`);
                        $('#endDate').val('');
                        return;
                    }
                    
                    // Auto-update end date minimum if start date is set
                    if (startDate) {
                        $('#endDate').attr('min', startDate);
                    } else {
                        $('#endDate').attr('min', minDate);
                    }
                    
                    // Auto-update start date maximum if end date is set
                    if (endDate) {
                        $('#startDate').attr('max', endDate);
                    } else {
                        $('#startDate').removeAttr('max');
                    }
                });
                
                // Date range filter
                $('#applyDateFilter').on('click', function() {
                    const startDate = $('#startDate').val();
                    const endDate = $('#endDate').val();
                    
                    // Validation
                    if (startDate && endDate) {
                        if (new Date(startDate) > new Date(endDate)) {
                            toastr.error('Start date cannot be greater than end date');
                            return;
                        }
                        
                        if (new Date(startDate) < new Date(minDate)) {
                            toastr.error(`Start date cannot be earlier than ${minDate}`);
                            return;
                        }
                        
                        if (new Date(endDate) < new Date(minDate)) {
                            toastr.error(`End date cannot be earlier than ${minDate}`);
                            return;
                        }
                    }
                    
                    // Filter commission logs
                    filterCommissionLogsByDate(startDate, endDate);
                });
                
                // Reset date filter
                $('#resetDateFilter').on('click', function() {
                    $('#startDate').val('');
                    $('#endDate').val('');
                    $('#startDate').removeAttr('max');
                    $('#endDate').attr('min', minDate);
                    filterCommissionLogsByDate('', '');
                });

                const exportReferralCommissionCsvUrl = @json(url('admin/referrals/' . $referral->id . '/commission-logs/export/csv'));
                $('#exportReferralCommissionCsv').on('click', function () {
                    const startDate = $('#startDate').val();
                    const endDate = $('#endDate').val();
                    const params = new URLSearchParams();
                    if (startDate) {
                        params.set('start_date', startDate);
                    }
                    if (endDate) {
                        params.set('end_date', endDate);
                    }
                    const q = params.toString();
                    window.location = exportReferralCommissionCsvUrl + (q ? '?' + q : '');
                });
                
                // Allow Enter key to apply filter
                $('#startDate, #endDate').on('keypress', function(e) {
                    if (e.which === 13) {
                        $('#applyDateFilter').click();
                    }
                });
                
             
            });
            
            
            function updateSubmitButtonState() {
                const submitBtn = $('#saveTransactionBtn');
                const proofUrl = $('.image-url-input').val();
                
                if (isFileUploading) {
                    // Uploading - disable with uploading message
                    submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading Proof...');
                } else if (fileUploadRequired && !proofUrl) {
                    // File selected but not uploaded yet - disable
                    submitBtn.prop('disabled', true).html('<i class="voyager-check"></i> Save');
                } else {
                    // Ready to submit - enable
                    submitBtn.prop('disabled', false).html('<i class="voyager-check"></i> Save');
                }
            }
            
            function filterCommissionLogsByDate(startDate, endDate) {
                const referralId = $('#transactionForm').data('referral-id');
                const commissionPanel = $('.panel:has(h3:contains("Commission Logs")) .panel-body');
                
                // Show loading state
                commissionPanel.addClass('table-updating');
                
                $.ajax({
                    url: `/admin/referrals/${referralId}/commission-logs`,
                    type: 'GET',
                    data: { 
                        start_date: startDate,
                        end_date: endDate
                    },
                    success: function(response) {
                        // Remove loading state
                        commissionPanel.removeClass('table-updating');
                        
                        if (response.status === 'success') {
                            // Update commission logs table
                            commissionPanel.html(response.html);
                            
                            // Destroy and reinitialize DataTable
                            // if (commissionTable) {
                            //     commissionTable.destroy();
                            // }
                            // commissionTable = commissionPanel.find('.tablemain').DataTable({
                            //     "order": [[0, 'desc']],
                            //     "pageLength": 500,
                            //     "dom": 'frtip'
                            // });
                            
                            // Format numbers
                            const formatNumber = (num) => new Intl.NumberFormat('en-US', {
                                style: 'decimal',
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 0
                            }).format(num);
                            
                            // Update totals with animation
                            $('#totalCommission').fadeOut(200, function() {
                                console.log("totalCommission", response.data.totalCommission);
                                $(this).text(formatNumber(response.data.totalCommission)).fadeIn(200);
                            });
                            
                            // Note: totalPayout doesn't change with phase filters
                            // Only update if provided in response
                            if (response.data.totalPayout !== undefined) {
                                $('#totalPayout').fadeOut(200, function() {
                                    console.log("totalPayout", response.data.totalPayout);
                                    $(this).text(formatNumber(response.data.totalPayout)).fadeIn(200);
                                });
                            }
                            
                            $('#remainingAmount').fadeOut(200, function() {
                                $(this).text(formatNumber(response.data.remainingAmount)).fadeIn(200);
                            });
                            if (response.data.broughtForward !== undefined) {
                                $('#broughtForward').fadeOut(200, function() {
                                    $(this).text(formatNumber(response.data.broughtForward)).fadeIn(200);
                                });
                            }
                            if (response.data.carriedForward !== undefined) {
                                $('#carriedForward').fadeOut(200, function() {
                                    $(this).text(formatNumber(response.data.carriedForward)).fadeIn(200);
                                });
                            }
                            // Show message if no results
                            if (response.data.count === 0) {
                                toastr.info('No commission logs found for this period');
                            }
                        } else {
                            toastr.error(response.message || 'Failed to load commission logs');
                        }
                    },
                    error: function(xhr) {
                        // Remove loading state
                        commissionPanel.removeClass('table-updating');
                        
                        let errorMessage = 'Failed to load commission logs';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 0) {
                            errorMessage = 'Network error - please check your connection';
                        } else if (xhr.status === 404) {
                            errorMessage = 'Referral not found';
                        } else if (xhr.status === 500) {
                            errorMessage = 'Server error occurred';
                        }
                        
                        toastr.error(errorMessage);
                    }
                });
            }
            
            // Set max amount for transaction (payout limit)
            if (transactionAmount) {
                transactionAmount.max = remaining;
                transactionAmount.placeholder = `Max: ${remaining}`;
            }
            
            // Handle transaction form submission via AJAX
            $('#transactionForm').on('submit', function(e) {
                e.preventDefault();
                
                // Check if file is still uploading
                if (isFileUploading) {
                    toastr.warning('Please wait for the proof file to finish uploading');
                    return false;
                }
                
                // Check if file upload is required but not completed
                const proofUrl = $('.image-url-input').val();
                if (fileUploadRequired && !proofUrl) {
                    toastr.error('Please wait for the proof file to upload or select a file');
                    return false;
                }
                
                if (!confirm('Are you sure you want to add this transaction?')) {
                    return false;
                }
                
                const form = $(this);
                const referralId = form.data('referral-id');
                const submitBtn = $('#saveTransactionBtn');
                const originalBtnHtml = submitBtn.html();
                
                // Disable submit button and show loading
                submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
                
                // Add loading class to table
                $('.panel:has(h3:contains("Commission Logs")) .panel-body').addClass('table-updating');
                
                // Prepare form data
                const formData = new FormData(this);
                
                $.ajax({
                    url: `/admin/referrals/${referralId}/add-transaction`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        // Remove loading class
                        $('.table-updating').removeClass('table-updating');
                        
                        if (response.status === 'success') {
                            toastr.success("Transaction Added Successfully");
                            
                            // Update commission logs table (now includes transactions)
                            if (response.data.commissionLogsHtml) {
                                const commissionPanel = $('.panel:has(h3:contains("Commission Logs")) .panel-body');
                                commissionPanel.html(response.data.commissionLogsHtml);
                                
                                // Destroy and reinitialize DataTable for commission logs
                                if (commissionTable) {
                                    commissionTable.destroy();
                                }
                                commissionTable = commissionPanel.find('.tablemain').DataTable({
                                    "order": [[0, 'desc']],
                                    "pageLength": 100,
                                    "dom": 'frtip'
                                });
                            }
                            
                            // Update totals with animation
                            if (response.data.totalCommission !== undefined) {
                                const formatNumber = (num) => new Intl.NumberFormat('en-US', {
                                    style: 'decimal',
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                }).format(num);
                                
                                $('#totalCommission').fadeOut(200, function() {
                                    $(this).text(formatNumber(response.data.totalCommission)).fadeIn(200);
                                });
                                
                                $('#totalPayout').fadeOut(200, function() {
                                    $(this).text(formatNumber(response.data.totalPayout)).fadeIn(200);
                                });
                                
                                $('#remainingAmount').fadeOut(200, function() {
                                    $(this).text(formatNumber(response.data.remainingAmount)).fadeIn(200);
                                });
                                
                                // Update hidden remaining value
                                $('#remaining').val(response.data.remainingAmount);
                                transactionAmount.max = response.data.remainingAmount;
                                transactionAmount.placeholder = `Max: ${response.data.remainingAmount}`;
                            }
                            
                            // Reset form and upload state
                            form[0].reset();
                            $('#progressBar').val(0).hide();
                            $('#uploadStatus').hide().removeClass('uploading success error').text('');
                            $('#fileList').html('');
                            $('.image-url-input').val('');
                            $('.referralAdjustmentProof').val('');
                            isFileUploading = false;
                            fileUploadRequired = false;
                            console.log('🎉 Transaction saved successfully - Form reset');
                            
                            // Close modal
                            $('#ledgerAdjustment').modal('hide');
                        } else {
                            toastr.error(response.message || 'An error occurred');
                        }
                    },
                    error: function(xhr) {
                        // Remove loading class
                        $('.table-updating').removeClass('table-updating');
                        
                        let errorMessage = 'An error occurred while saving the transaction';
                        
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 0) {
                            errorMessage = 'Network error - please check your connection';
                        } else if (xhr.status === 404) {
                            errorMessage = 'Referral not found';
                        } else if (xhr.status === 403) {
                            errorMessage = 'Access denied';
                        } else if (xhr.status === 500) {
                            errorMessage = 'Server error occurred';
                        }
                        
                        toastr.error(errorMessage);
                    },
                    complete: function() {
                        // Re-enable submit button
                        submitBtn.prop('disabled', false).html(originalBtnHtml);
                    }
                });
            });
            
            // Reset form when modal is closed
            $('#ledgerAdjustment').on('hidden.bs.modal', function() {
                $('#transactionForm')[0].reset();
                // Reset date to today
                $('#transaction-date').val('{{ date('Y-m-d') }}');
                $('#progressBar').val(0).hide();
                $('#uploadStatus').hide().removeClass('uploading success error').text('');
                $('#fileList').html('');
                $('.image-url-input').val('');
                $('.referralAdjustmentProof').val('');
                isFileUploading = false;
                fileUploadRequired = false;
                updateSubmitButtonState();
                console.log('🔄 Modal closed - All upload states reset');
            });
            
            // Reset date when modal is opened
            $('#ledgerAdjustment').on('show.bs.modal', function() {
                $('#transaction-date').val('{{ date('Y-m-d') }}');
            });
            
            // Handle amount click to show proof image
            $(document).on('click', '.payment-image', function(e) {
                e.preventDefault();
                const imageUrl = $(this).data('image');
                if (imageUrl) {
                    $('#proofImagePreview').attr('src', imageUrl);
                    $('#proofImageModal').modal('show');
                }
            });
            // Handle amount click to show proof image
            $(document).on('click', '.text-link', function(e) {
                e.preventDefault();
                const link = $(this).data('link');
                window.open(window.location.origin + '/admin/' + link, '_blank');
            });

        </script>

    @endsection
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
