@extends('voyager::master')

@can('browse', new \App\Models\CliqUser())
@section('page_title', 'Cliq Users')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0;">
            <div class="col-md-8">
                <p class="page-title" style="margin-bottom: 4px;">
                    <i class="voyager-people"></i> Cliq Users
                </p>
                <p class="text-muted" style="margin: 0;">
                    Sync organization users from Zoho Cliq and auto-link them to ERP users by email.
                </p>
            </div>
            <div class="col-md-4 text-right" style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                <span class="badge badge-info" id="cliqUsersTotalBadge">Total: {{ $totalCount }}</span>
                <span class="badge badge-success" id="cliqUsersLinkedBadge">Linked: {{ $linkedCount }}</span>
                <button type="button" class="btn btn-primary" id="syncCliqUsersBtn">
                    <i class="voyager-refresh"></i> Sync Cliq Users
                </button>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-md-4">
                                <input type="text" id="cliqUsersSearch" class="form-control" placeholder="Search name, email, Cliq ID, ERP user...">
                            </div>
                            <div class="col-md-3">
                                <select id="cliqUsersFilter" class="form-control">
                                    <option value="all">All Users</option>
                                    <option value="linked">Linked Only</option>
                                    <option value="unlinked">Unlinked Only</option>
                                </select>
                            </div>
                        </div>

                        <ul class="nav nav-tabs" id="cliqUsersTabs" style="margin-bottom: 15px;">
                            <li class="active"><a href="#" data-filter="all">All <span class="counter" id="all_count">(0)</span></a></li>
                            <li><a href="#" data-filter="linked">Linked <span class="counter" id="linked_count">(0)</span></a></li>
                            <li><a href="#" data-filter="unlinked">Unlinked <span class="counter" id="unlinked_count">(0)</span></a></li>
                        </ul>

                        <div class="table-responsive">
                            <table class="table table-hover" id="cliqUsersTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Display Name</th>
                                        <th>Name</th>
                                        <th>Cliq Email</th>
                                        <th>Cliq User ID</th>
                                        <th>Type</th>
                                        <th>Link Status</th>
                                        <th>ERP User</th>
                                        <th>Last Synced</th>
                                    </tr>
                                </thead>
                                <tbody id="cliqUsersTableBody">
                                    <tr>
                                        <td colspan="9" class="text-center" style="padding: 20px;">
                                            <i class="fa fa-spinner fa-spin"></i> Loading Cliq users...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
<script>
(function () {
    let currentFilter = 'all';
    let searchTimer = null;

    function loadTableData() {
        const search = $('#cliqUsersSearch').val() || '';

        $.ajax({
            url: '{{ url('admin/cliq-users/table-data') }}',
            type: 'GET',
            data: {
                search: search,
                filter: currentFilter,
            },
            success: function (response) {
                if (response.status === 'success') {
                    $('#cliqUsersTableBody').html(response.html);

                    if (response.counts) {
                        $('#all_count').text('(' + response.counts.all + ')');
                        $('#linked_count').text('(' + response.counts.linked + ')');
                        $('#unlinked_count').text('(' + response.counts.unlinked + ')');
                        $('#cliqUsersTotalBadge').text('Total: ' + response.counts.all);
                        $('#cliqUsersLinkedBadge').text('Linked: ' + response.counts.linked);
                    }
                } else {
                    toastr.error(response.message || 'Failed to load Cliq users.');
                }
            },
            error: function (xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Failed to load Cliq users.';
                toastr.error(message);
            }
        });
    }

    $('#cliqUsersSearch').on('keyup', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadTableData, 300);
    });

    $('#cliqUsersFilter').on('change', function () {
        currentFilter = $(this).val();
        $('#cliqUsersTabs li').removeClass('active');
        $('#cliqUsersTabs a[data-filter="' + currentFilter + '"]').parent().addClass('active');
        loadTableData();
    });

    $('#cliqUsersTabs a').on('click', function (e) {
        e.preventDefault();
        currentFilter = $(this).data('filter');
        $('#cliqUsersFilter').val(currentFilter);
        $('#cliqUsersTabs li').removeClass('active');
        $(this).parent().addClass('active');
        loadTableData();
    });

    $('#syncCliqUsersBtn').on('click', function () {
        const $btn = $(this);
        const originalHtml = $btn.html();

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');

        $.ajax({
            url: '{{ url('admin/cliq-users') }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            success: function (response) {
                if (response.status === 'success') {
                    const stats = response.stats || {};
                    toastr.success(
                        'Synced ' + (stats.total_remote || 0) + ' Cliq users. ' +
                        'Created: ' + (stats.created || 0) + ', Updated: ' + (stats.updated || 0) + ', ' +
                        'Linked: ' + (stats.linked || 0) + ', Unlinked: ' + (stats.unlinked || 0) + '.'
                    );
                    loadTableData();
                } else {
                    toastr.error(response.message || 'Cliq sync failed.');
                }
            },
            error: function (xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Cliq sync request failed.';
                toastr.error(message);
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    loadTableData();
})();
</script>
@endsection
@else
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <h1>You are not authorized to access this page.</h1>
                </div>
            </div>
        </div>
    </div>
</div>
@endcan