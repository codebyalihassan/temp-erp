  @extends('voyager::master')

  @php  $access = new App\PendingApproval; @endphp
  @can('browse', $access)
      @section('page_header')
          <div class="container-fluid">
              <p class="page-title">
                  <i class="voyager-shop"></i> Pending Approval
              </p>
              @if (checkUserRoles('admin'))
                  <a href="{{ url('admin/pending-approvals/create') }}" class="btn btn-success btn-add-new">
                      <i class="voyager-plus"></i> <span>Request For Approval</span>
                  </a>
              @endif
          </div>
      @stop

      @section('content')
          <div class="page-content browse container-fluid">
              <div class="row">

                  <div class="col-md-12">
                      <div class="panel panel-bordered">
                          <div class="panel-body">
                              <ul class="nav nav-tabs" id="myTab"
                                  style="display: flex; justify-content: center; align-items: center; background-color: #f1f1f1; padding: 10px;">
                                  @foreach ($allModules as $module)
                                      <li class="{{ $module == 'all' ? 'active' : '' }} tab-filter"
                                          data-tab="{{ $module }}" style="margin-right: 10px; cursor: pointer;">
                                          <a
                                              style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                              {{ ucfirst($module) }}
                                              <span class="counter"
                                                  style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">(0)</span>
                                          </a>
                                      </li>
                                  @endforeach
                                  <li style="margin-right: 10px;">
                                      <select id="statusFilter" onchange="handleFilterChange()"
                                          style="width: 200px; height: 30px;border: none;">
                                          <option value="0" selected>Pending</option>
                                          <option value="1">Rejected</option>
                                          <option value="2">Approved</option>
                                          <option value="all">All</option>
                                      </select>
                                  </li>
                                  <li style="margin-right: 10px;">
                                      <select id="dateFilter" onchange="handleFilterChange()"
                                          style="width: 200px; height: 30px;border: none;">
                                          <option value="all">All</option>
                                          <option value="today" selected>Today</option>
                                          <option value="yesterday">Yesterday</option>
                                          <option value="this_week">This Week (Mon-Fri)</option>
                                          <option value="this_month">This Month</option>
                                          <option value="last_month">Last Month</option>
                                          <option value="this_year">This Year</option>
                                          <option value="last_year">Last Year</option>
                                      </select>
                                  </li>
                              </ul>
                              <div style="margin-bottom: 10px; display: flex; gap: 10px;">
                                  <button id="bulkApproveBtn" class="btn btn-success" style="display:none;">
                                      <i class="voyager-check"></i> Approve Selected (<span id="selectedCount">0</span>)
                                  </button>
                                  <button id="bulkRejectBtn" class="btn btn-danger" style="display:none;">
                                      <i class="voyager-x"></i> Reject Selected (<span id="selectedCountReject">0</span>)
                                  </button>
                              </div>
                              <div class="table-responsive">
                                  <table id="pendingApprovalTable" class="table table-hover">
                                      <thead>
                                          <tr>
                                              @if (checkUserRoles('developer'))
                                                  <th style="width: 30px;">
                                                      <input type="checkbox" id="selectAll">
                                                  </th>
                                              @endif
                                              <th>
                                                  Representative
                                              </th>
                                              <th>
                                                  Module
                                              </th>
                                              <th>
                                                  Company Name
                                              </th>
                                              <th>
                                                  Ref No
                                              </th>
                                              <th>
                                                  Request
                                              </th>
                                              <th>
                                                  Requested By
                                              </th>
                                              <th>
                                                  Comments
                                              </th>
                                              <th>
                                                  Status
                                              </th>
                                              {{-- @if (checkUserRoles('admin', 'supervisor', 'sale-head')) --}}
                                              <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                              {{-- @endif --}}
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
          </div>

          <div id="addressChangeModalDiv">
          </div>
      @stop
  @else
      @include('vendor.voyager.errors.authenticate_error')
  @endcan

  @section('javascript')
      <script>
          $(document).ready(function() {
              try {
                  initializeDataTable();
              } catch (error) {
                  console.error('Error during initialization:', error);
              }
          });

          let dataTable;
          let tabCountsRequest = null;

          function getActiveModule() {
              return $(".tab-filter.active").attr("data-tab") || "all";
          }

          function getStatusFilter() {
              return String($("#statusFilter").val() || "0");
          }

          function getDateFilter() {
              return String($("#dateFilter").val() || "today");
          }

          function abortPendingApprovalsAjax() {
              try {
                  const settings = dataTable && dataTable.settings()[0];
                  if (settings && settings.jqXHR && typeof settings.jqXHR.abort === "function") {
                      settings.jqXHR.abort();
                  }
              } catch (e) {}
          }

          function reloadPendingApprovalsTable(resetPaging) {
              if (!dataTable) {
                  return;
              }
              abortPendingApprovalsAjax();
              dataTable.ajax.reload(null, resetPaging !== false);
          }

          $(document).on("click", ".tab-filter", function(e) {
              e.preventDefault();
              const $tab = $(this);
              if ($tab.hasClass("active")) {
                  return false;
              }
              $(".tab-filter").removeClass("active");
              $tab.addClass("active");
              reloadPendingApprovalsTable(true);
              refreshTabCounts();
          });

          function initializeDataTable() {
              const urlParams = new URLSearchParams(window.location.search);
              const url = `/admin/pending-approvals/get/data-table?${urlParams.toString()}`;

              const columns = [
                  @if (checkUserRoles('developer'))
                      {
                          data: 'checkbox',
                          name: 'checkbox',
                          orderable: false,
                          searchable: false
                      },
                  @endif {
                      data: 'representative_name',
                      name: 'representative_name'
                  },
                  {
                      data: 'module_name',
                      name: 'module_name'
                  },
                  {
                      data: 'company_name',
                      name: 'company_name'
                  },
                  {
                      data: 'reference_number',
                      name: 'reference_number'
                  },
                  {
                      data: 'request_summary',
                      name: 'request_summary'
                  },
                  {
                      data: 'requested_date',
                      name: 'requested_date'
                  },
                  {
                      data: 'comments',
                      name: 'comments'
                  },
                  {
                      data: 'status',
                      name: 'status'
                  },
                  {
                      data: 'actions',
                      name: 'actions',
                      orderable: false,
                      searchable: false
                  }
              ];

              try {
                  dataTable = $('#pendingApprovalTable').DataTable({
                      searchDelay: 0,
                      processing: true,
                      serverSide: true,
                      ajax: {
                          url: url,
                          type: 'GET',
                          data: function(d) {
                              d.module = getActiveModule();
                              d.status = getStatusFilter();
                              d.date_filter = getDateFilter();
                              d.skip_counts = 1;
                          },
                          error: function(xhr, error, thrown) {
                              if (error === "abort") {
                                  return;
                              }
                              if (typeof window.erpRedirectIfSessionExpired === 'function' &&
                                  window.erpRedirectIfSessionExpired(xhr)) {
                                  return;
                              }
                              console.error('DataTable AJAX Error:', error, thrown);
                          }
                      },
                      columns: columns,
                      pageLength: 25,
                      lengthMenu: [
                          [10, 25, 50, 100],
                          [10, 25, 50, 100]
                      ],
                      language: {
                          processing: 'Loading...',
                          emptyTable: "No records found",
                          info: "Showing _START_ to _END_ of _TOTAL_ records",
                          infoEmpty: "Showing 0 to 0 of 0 records",
                          infoFiltered: "(filtered from _MAX_ total records)",
                          lengthMenu: "Show _MENU_ records per page",
                          search: "Search:",
                          zeroRecords: "No matching records found"
                      },
                      drawCallback: function() {
                          $('[data-bs-toggle="tooltip"]').tooltip();
                          $('#selectAll').prop('checked', false);
                          updateBulkButtons();
                          refreshTabCounts();
                      }
                  });

                  const searchInput = $('.dataTables_filter input').unbind();
                  let searchTimeout;

                  searchInput.on('keyup', function(e) {
                      e.preventDefault();
                      e.stopPropagation();
                      e.stopImmediatePropagation();

                      const searchValue = $(this).val().trim();
                      clearTimeout(searchTimeout);

                      if (searchValue.length > 0 && searchValue.length < 3) {
                          return false;
                      }

                      if (searchValue.length >= 3) {
                          searchTimeout = setTimeout(function() {
                              if (dataTable && dataTable.search() !== searchValue) {
                                  dataTable.search(searchValue).draw();
                              }
                          }, 1000);
                      } else if (searchValue.length === 0) {
                          if (dataTable && dataTable.search() !== '') {
                              dataTable.search('').draw();
                          }
                      }

                      return false;
                  });

                  refreshTabCounts();
              } catch (error) {
                  console.error('Error creating DataTable:', error);
              }
          }

          function refreshTabCounts() {
              if (tabCountsRequest) {
                  tabCountsRequest.abort();
              }
              tabCountsRequest = $.ajax({
                  url: '/admin/pending-approvals/get/tab-counts',
                  type: 'GET',
                  data: {
                      status: getStatusFilter(),
                      date_filter: getDateFilter()
                  },
                  success: function(resp) {
                      const overAllCounts = (resp && resp.overAllCounts) ? resp.overAllCounts : {};
                      $(".tab-filter").each(function() {
                          const tabData = $(this).attr("data-tab");
                          const count = overAllCounts[tabData] ?? 0;
                          $(this).find("span.counter").text(`(${count})`);
                      });
                  }
              });
          }

          function refreshTable() {
              reloadPendingApprovalsTable(false);
          }

          function handleFilterChange() {
              reloadPendingApprovalsTable(true);
              refreshTabCounts();
          }

          // Single approve/reject button handler - uses unified functions
          $(document).on("click", ".approveRequest", async function(e) {
              try {
                  e.preventDefault()
                  const element = e.target.tagName === "A" ? e.target : e.target.closest(".approveRequest");
                  const id = element.getAttribute("data-id")
                  const isReject = element.getAttribute("data-req") === "reject";

                  // Confirm action
                  const actionText = isReject ? "reject" : "approve";
                  if (!confirm(`Are you sure to want to ${actionText} this?`)) {
                      return;
                  }

                  showCustomLoaderMaster();

                  // Use unified functions
                  const result = isReject ?
                      await processSingleRejection(id) :
                      await processSingleApproval(id);

                  hideCustomLoaderMaster();

                  // Show result
                  if (result.success) {
                      toastr.success(`Successfully ${isReject ? 'rejected' : 'approved'}!`);
                      refreshTable();
                  } else {
                      if (result?.key == 'new_layer') {
                          if (result?.message) {
                              toastr.success(result.message);
                          } else {
                              toastr.success(`Successfully ${isReject ? 'rejected' : 'approved'}!`);
                          }
                          refreshTable();
                      } else {
                          toastr.error(result.error);
                      }
                  }
              } catch (error) {
                  console.error("Error in approveRequest click handler:", error);
                  hideCustomLoaderMaster();
                  toastr.error("Unexpected error occurred: " + error.message);
              }
          })

          async function changeStatusPendingApproval(url) {
              await $.ajax({
                  url: url,
                  type: 'post',
                  headers: {
                      'X-CSRF-TOKEN': csrfToken
                  },
                  success: function(response) {
                      if (response.status === "success") {
                          //   toastr.success(response.message)
                          refreshTable()
                      } else {
                          toastr.error(response.message)
                      }
                  },
                  error: function(xhr, status, error) {
                      toastr.error("Some error in Request")
                  }
              });
          }

          // Handle view address change button click
          $(document).on("click", ".view-address-change", function(e) {
              e.preventDefault();
              const id = $(this).data('id');

              $.ajax({
                  url: `/admin/pending-approvals/${id}/get/address-change-details`,
                  type: 'get',
                  success: function(response) {
                      if (response.status === "success") {
                          $("#addressChangeModalDiv").html(response.data);
                          $("#addressChangeModalDiv").find(".modal").modal("show");
                      } else {
                          $("#addressChangeModalDiv").html("");
                          toastr.error(response.message);
                      }
                  }
              })
          });

          function displayAddressDetails(previousAddress, newAddress) {
              // Clear previous content
              $('#previous-address').html('');
              $('#new-address').html('');

              // Display previous address
              if (previousAddress) {
                  if (typeof previousAddress === 'object') {
                      $('#previous-address').html(formatAddressObject(previousAddress));
                  } else {
                      $('#previous-address').html(`<p>${previousAddress}</p>`);
                  }
              } else {
                  $('#previous-address').html(
                      '<p style="color: #999; font-style: italic;">No previous address found</p>');
              }

              // Display new address
              if (newAddress) {
                  if (typeof newAddress === 'object') {
                      $('#new-address').html(formatAddressObject(newAddress));
                  } else {
                      $('#new-address').html(`<p>${newAddress}</p>`);
                  }
              } else {
                  $('#new-address').html('<p style="color: #999; font-style: italic;">No new address found</p>');
              }
          }

          function formatAddressObject(addressObj) {
              let html = '<div>';

              // Common address fields
              const addressFields = [
                  'street', 'address_line_1', 'address_line_2', 'address_line_3',
                  'city', 'state', 'province', 'country', 'postal_code', 'zip_code',
                  'company_name', 'contact_name', 'phone', 'email'
              ];

              addressFields.forEach(field => {
                  if (addressObj[field]) {
                      const label = field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                      html += `<p><strong>${label}:</strong> ${addressObj[field]}</p>`;
                  }
              });

              // If no standard fields found, display all fields
              if (html === '<div>') {
                  Object.keys(addressObj).forEach(key => {
                      const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                      html += `<p><strong>${label}:</strong> ${addressObj[key]}</p>`;
                  });
              }

              html += '</div>';
              return html;


          }

          // Handle Select All checkbox
          $(document).on('change', '#selectAll', function() {
              const isChecked = $(this).is(':checked');
              $('.approval-checkbox:visible').prop('checked', isChecked);
              updateBulkButtons();
          });

          // Handle individual checkbox
          $(document).on('change', '.approval-checkbox', function() {
              const totalCheckboxes = $('.approval-checkbox:visible').length;
              const checkedCheckboxes = $('.approval-checkbox:checked').length;
              $('#selectAll').prop('checked', totalCheckboxes === checkedCheckboxes);
              updateBulkButtons();
          });

          // Update bulk button visibility and count
          function updateBulkButtons() {
              const checkedCount = $('.approval-checkbox:checked').length;
              $('#selectedCount').text(checkedCount);
              $('#selectedCountReject').text(checkedCount);

              if (checkedCount > 0) {
                  $('#bulkApproveBtn').show();
                  $('#bulkRejectBtn').show();
              } else {
                  $('#bulkApproveBtn').hide();
                  $('#bulkRejectBtn').hide();
              }
          }

          // Unified function to process single approval with retry logic
          async function processSingleApproval(id, retryCount = 0) {
              const maxRetries = 2;
              try {
                  // First check approval status
                  const statusResponse = await $.ajax({
                      url: `/admin/pending-approvals/${id}/check/approval-status`,
                      type: 'get',
                      timeout: 30000 // 30 second timeout
                  });

                  if (statusResponse.status === "success") {
                      const payload = JSON.parse(statusResponse.data.request_payload || '{}') || {};
                      const method = statusResponse.data.request_method;
                      const url = statusResponse.data.request_url;
                      const statusName = statusResponse.data.status_name || '';

                      if (statusName === 'Reprint Approval') {
                          const comments = prompt('Please enter your comments for this reprint approval:');
                          if (comments === null) {
                              return {
                                  success: false,
                                  id: id,
                                  error: 'Approval cancelled'
                              };
                          }
                          if (!String(comments).trim()) {
                              return {
                                  success: false,
                                  id: id,
                                  error: 'Comments are required for reprint approval'
                              };
                          }
                          payload.comments = String(comments).trim();
                          payload.pending_approval_id = payload.pending_approval_id || id;
                      }

                      // Make the actual approval request
                      const approvalResponse = await $.ajax({
                          url: url,
                          type: method,
                          data: payload,
                          headers: {
                              'X-CSRF-TOKEN': csrfToken
                          },
                          timeout: 30000
                      });

                      if (approvalResponse.status === "success") {
                          // Update the approval status
                          await changeStatusPendingApproval(`/admin/pending-approvals/${id}/approved`);
                          return {
                              success: true,
                              id: id
                          };
                      } else {
                          return {
                              success: false,
                              id: id,
                              key: approvalResponse?.key ?? null,
                              message: approvalResponse?.new_message ?? null,
                              error: approvalResponse.message || 'Request failed'
                          };
                      }
                  } else {
                      // Status check failed - record is not in pending status
                      if (statusResponse.message.includes("Approved") || statusResponse.message.includes(
                              "Rejected")) {
                          return {
                              success: false,
                              id: id,
                              error: "One Record is already approved or rejected"
                          };
                      } else {
                          return {
                              success: false,
                              id: id,
                              error: statusResponse.message || 'Status check failed'
                          };
                      }
                  }
              } catch (xhr) {
                  // Retry logic for network errors
                  if (retryCount < maxRetries && xhr.status === 0) {
                      console.log(`Retrying record #${id}, attempt ${retryCount + 1}`);
                      await new Promise(resolve => setTimeout(resolve, 1000)); // Wait 1 second before retry
                      return processSingleApproval(id, retryCount + 1);
                  }

                  let errorMessage = "Status check failed";
                  if (xhr.responseJSON && xhr.responseJSON.message) {
                      if (xhr.responseJSON.message.includes("Approved") || xhr.responseJSON.message.includes(
                              "Rejected")) {
                          errorMessage = "One Record is already approved or rejected";
                      } else {
                          errorMessage = xhr.responseJSON.message;
                      }
                  } else if (xhr.status === 0) {
                      errorMessage = "Network error - please check connection";
                  } else if (xhr.status === 404) {
                      errorMessage = "Request URL not found";
                  } else if (xhr.status === 500) {
                      errorMessage = "Server error";
                  } else if (xhr.statusText === 'timeout') {
                      errorMessage = "Request timeout";
                  }
                  return {
                      success: false,
                      id: id,
                      error: errorMessage
                  };
              }
          }

          // Unified function to process single rejection with retry logic
          async function processSingleRejection(id, retryCount = 0) {
              const maxRetries = 2;
              try {
                  // First check approval status to ensure it's pending
                  const statusResponse = await $.ajax({
                      url: `/admin/pending-approvals/${id}/check/approval-status?type=reject`,
                      type: 'get',
                      timeout: 30000 // 30 second timeout
                  });

                  if (statusResponse.status === "success") {
                      // Record is pending, proceed with rejection
                      await changeStatusPendingApproval(`/admin/pending-approvals/${id}/rejected`);
                      return {
                          success: true,
                          id: id
                      };
                  } else {
                      // Status check failed - record is not in pending status
                      if (statusResponse.message.includes("Approved") || statusResponse.message.includes(
                              "Rejected")) {
                          return {
                              success: false,
                              id: id,
                              error: "One Record is already approved or rejected"
                          };
                      } else {
                          return {
                              success: false,
                              id: id,
                              error: statusResponse.message || 'Status check failed'
                          };
                      }
                  }
              } catch (xhr) {
                  // Retry logic for network errors
                  if (retryCount < maxRetries && xhr.status === 0) {
                      console.log(`Retrying record #${id} rejection, attempt ${retryCount + 1}`);
                      await new Promise(resolve => setTimeout(resolve, 1000)); // Wait 1 second before retry
                      return processSingleRejection(id, retryCount + 1);
                  }

                  let errorMessage = "Status check failed";
                  if (xhr.responseJSON && xhr.responseJSON.message) {
                      if (xhr.responseJSON.message.includes("Approved") || xhr.responseJSON.message.includes(
                              "Rejected")) {
                          errorMessage = "One Record is already approved or rejected";
                      } else {
                          errorMessage = xhr.responseJSON.message;
                      }
                  } else if (xhr.status === 0) {
                      errorMessage = "Network error - please check connection";
                  } else if (xhr.status === 404) {
                      errorMessage = "Request URL not found";
                  } else if (xhr.status === 500) {
                      errorMessage = "Server error";
                  } else if (xhr.statusText === 'timeout') {
                      errorMessage = "Request timeout";
                  }
                  return {
                      success: false,
                      id: id,
                      error: errorMessage
                  };
              }
          }

          // Handle Bulk Approve
          $(document).on('click', '#bulkApproveBtn', async function(e) {
              e.preventDefault();

              const selectedIds = [];
              $('.approval-checkbox:checked').each(function() {
                  selectedIds.push($(this).val());
              });

              if (selectedIds.length === 0) {
                  toastr.warning('Please select at least one record to approve');
                  return;
              }

              if (!confirm(`Are you sure you want to approve ${selectedIds.length} selected record(s)?`)) {
                  return;
              }

              // Disable buttons during processing
              $('#bulkApproveBtn, #bulkRejectBtn').prop('disabled', true);
              showCustomLoaderMaster();

              const totalRecords = selectedIds.length;
              let successCount = 0;
              let failedCount = 0;
              let errors = [];
              let processedCount = 0;

              // Show progress toast
              const progressToast = toastr.info(
                  `Processing 0 of ${totalRecords} records...`,
                  'Bulk Approval in Progress', {
                      timeOut: 0,
                      extendedTimeOut: 0,
                      closeButton: false,
                      tapToDismiss: false
                  }
              );

              // Process records with a slight delay between each to avoid overwhelming server
              for (const id of selectedIds) {
                  const result = await processSingleApproval(id);
                  processedCount++;

                  if (result.success) {
                      successCount++;
                  } else {
                      failedCount++;
                      errors.push(`Record #${result.id}: ${result.error}`);
                  }

                  // Update progress
                  if (progressToast) {
                      progressToast.find('.toast-message').text(
                          `Processing ${processedCount} of ${totalRecords} records... (${successCount} approved, ${failedCount} failed)`
                      );
                  }

                  // Small delay between requests to prevent server overload (100ms)
                  if (processedCount < totalRecords) {
                      await new Promise(resolve => setTimeout(resolve, 100));
                  }
              }

              // Clear progress toast
              if (progressToast) {
                  toastr.clear(progressToast);
              }

              hideCustomLoaderMaster();
              $('#bulkApproveBtn, #bulkRejectBtn').prop('disabled', false);

              // Show results
              if (successCount > 0 && failedCount === 0) {
                  toastr.success(`Successfully approved ${successCount} record(s)!`);
              } else if (successCount > 0 && failedCount > 0) {
                  toastr.warning(`Completed: ${successCount} approved, ${failedCount} failed`);
              } else {
                  toastr.error(`Failed to approve all records. ${failedCount} errors occurred.`);
              }

              if (errors.length > 0) {
                  // Show first few errors
                  errors.slice(0, 3).forEach(error => {
                      toastr.error(error, '', {
                          timeOut: 5000
                      });
                  });
                  if (errors.length > 3) {
                      toastr.warning(`And ${errors.length - 3} more errors. Check console for details.`);
                      console.log('All bulk approval errors:', errors);
                  }
              }

              $('#selectAll').prop('checked', false);
              refreshTable();
          });

          // Handle Bulk Reject
          $(document).on('click', '#bulkRejectBtn', async function(e) {
              e.preventDefault();

              const selectedIds = [];
              $('.approval-checkbox:checked').each(function() {
                  selectedIds.push($(this).val());
              });

              if (selectedIds.length === 0) {
                  toastr.warning('Please select at least one record to reject');
                  return;
              }

              if (!confirm(`Are you sure you want to reject ${selectedIds.length} selected record(s)?`)) {
                  return;
              }

              // Disable buttons during processing
              $('#bulkApproveBtn, #bulkRejectBtn').prop('disabled', true);
              showCustomLoaderMaster();

              const totalRecords = selectedIds.length;
              let successCount = 0;
              let failedCount = 0;
              let errors = [];
              let processedCount = 0;

              // Show progress toast
              const progressToast = toastr.info(
                  `Processing 0 of ${totalRecords} records...`,
                  'Bulk Rejection in Progress', {
                      timeOut: 0,
                      extendedTimeOut: 0,
                      closeButton: false,
                      tapToDismiss: false
                  }
              );

              // Process records with a slight delay between each to avoid overwhelming server
              for (const id of selectedIds) {
                  const result = await processSingleRejection(id);
                  processedCount++;

                  if (result.success) {
                      successCount++;
                  } else {
                      failedCount++;
                      errors.push(`Record #${result.id}: ${result.error}`);
                  }

                  // Update progress
                  if (progressToast) {
                      progressToast.find('.toast-message').text(
                          `Processing ${processedCount} of ${totalRecords} records... (${successCount} rejected, ${failedCount} failed)`
                      );
                  }

                  // Small delay between requests to prevent server overload (100ms)
                  if (processedCount < totalRecords) {
                      await new Promise(resolve => setTimeout(resolve, 100));
                  }
              }

              // Clear progress toast
              if (progressToast) {
                  toastr.clear(progressToast);
              }

              hideCustomLoaderMaster();
              $('#bulkApproveBtn, #bulkRejectBtn').prop('disabled', false);

              // Show results
              if (successCount > 0 && failedCount === 0) {
                  toastr.success(`Successfully rejected ${successCount} record(s)!`);
              } else if (successCount > 0 && failedCount > 0) {
                  toastr.warning(`Completed: ${successCount} rejected, ${failedCount} failed`);
              } else {
                  toastr.error(`Failed to reject all records. ${failedCount} errors occurred.`);
              }

              if (errors.length > 0) {
                  // Show first few errors
                  errors.slice(0, 3).forEach(error => {
                      toastr.error(error, '', {
                          timeOut: 5000
                      });
                  });
                  if (errors.length > 3) {
                      toastr.warning(`And ${errors.length - 3} more errors. Check console for details.`);
                      console.log('All bulk rejection errors:', errors);
                  }
              }

              $('#selectAll').prop('checked', false);
              refreshTable();
          });
      </script>
  @stop
