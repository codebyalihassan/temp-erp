@extends('voyager::master')

@section('page_title', 'IT Support Tickets')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-8">
                <p class="page-title">
                    <i class="voyager-ticket"></i> IT Support Tickets
                </p>
                <a href="{{ route('voyager.support-tickets.create') }}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>New Ticket</span>
                </a>
            </div>
            <div class="col-md-4 text-right">
                @if($isItStaff)
                    <span class="label label-primary">IT Queue: <span id="count-it-queue">{{ $counts['it_queue'] }}</span></span>
                @endif
                <span class="label label-warning">Awaiting me: <span id="count-assigned-to-me">{{ $counts['assigned_to_me'] }}</span></span>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .tickets-loader {
            position: absolute;
            inset: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.75);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
        }
        .tickets-loader-box {
            text-align: center;
            color: #555;
            font-weight: 600;
        }
        .tickets-spinner {
            width: 36px;
            height: 36px;
            margin: 0 auto 10px;
            border: 4px solid #dbe3ef;
            border-top-color: #22a7f0;
            border-radius: 50%;
            animation: tickets-spin 0.7s linear infinite;
        }
        @keyframes tickets-spin {
            to { transform: rotate(360deg); }
        }
    </style>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <ul class="nav nav-tabs" id="ticket-tabs" style="margin-bottom: 15px;">
                    @if($isItStaff)
                        <li class="{{ $tab === 'it_queue' ? 'active' : '' }}">
                            <a href="#" data-tab="it_queue">IT Queue</a>
                        </li>
                        <li class="{{ $tab === 'all' ? 'active' : '' }}">
                            <a href="#" data-tab="all">All Tickets</a>
                        </li>
                    @endif
                    <li class="{{ $tab === 'created_by_me' ? 'active' : '' }}">
                        <a href="#" data-tab="created_by_me">Created by me</a>
                    </li>
                    <li class="{{ $tab === 'assigned_to_me' ? 'active' : '' }}">
                        <a href="#" data-tab="assigned_to_me">Assigned to me</a>
                    </li>
                </ul>

                <form id="ticket-filter-form" class="form-inline" style="margin-bottom: 15px;" onsubmit="return false;">
                    <input type="text" id="ticket-search" class="form-control" placeholder="Search # or subject"
                           value="{{ request('search') }}">
                    <select id="ticket-status" class="form-control">
                        <option value="">All statuses</option>
                        @foreach($statuses as $statusOption)
                            <option value="{{ $statusOption }}" {{ request('status') === $statusOption ? 'selected' : '' }}>{{ str_replace('_', ' ', $statusOption) }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="table-responsive" style="position: relative;">
                    <div id="tickets-loader" class="tickets-loader">
                        <div class="tickets-loader-box">
                            <div class="tickets-spinner"></div>
                            <div>Loading tickets...</div>
                        </div>
                    </div>
                    <table id="tickets-table" class="table table-hover">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Module</th>
                            <th>Creator</th>
                            <th>Current Assignee</th>
                            <th>Updated</th>
                            <th class="text-right">Actions</th>
                        </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            var currentTab = '{{ $tab }}';
            var searchTimer = null;

            function showLoader() {
                $('#tickets-loader').show();
            }
            function hideLoader() {
                $('#tickets-loader').hide();
            }
            function updateCounts(counts) {
                if (!counts) {
                    return;
                }
                if (typeof counts.it_queue !== 'undefined') {
                    $('#count-it-queue').text(counts.it_queue);
                }
                if (typeof counts.assigned_to_me !== 'undefined') {
                    $('#count-assigned-to-me').text(counts.assigned_to_me);
                }
            }

            var table = $('#tickets-table').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                pageLength: 25,
                order: [],
                language: {
                    processing: 'Loading tickets...',
                    emptyTable: 'No tickets found.'
                },
                ajax: {
                    url: '/admin/support-tickets/get/data',
                    data: function (d) {
                        d.tab = currentTab;
                        d.status = $('#ticket-status').val();
                        d.search_term = $('#ticket-search').val();
                    },
                    dataSrc: function (json) {
                        updateCounts(json.counts);
                        return json.data;
                    }
                },
                columns: [
                    { data: 'ticket_no', orderable: false },
                    { data: 'subject', orderable: false },
                    { data: 'status', orderable: false },
                    { data: 'priority', orderable: false },
                    { data: 'module', orderable: false },
                    { data: 'creator', orderable: false },
                    { data: 'assignee', orderable: false },
                    { data: 'updated_at', orderable: false },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
                ]
            });

            $('#tickets-table')
                .on('preXhr.dt', showLoader)
                .on('xhr.dt error.dt', hideLoader);

            $('#ticket-tabs').on('click', 'a[data-tab]', function (e) {
                e.preventDefault();
                currentTab = $(this).data('tab');
                $(this).closest('li').addClass('active').siblings().removeClass('active');
                table.ajax.reload();
            });

            $('#ticket-status').on('change', function () {
                table.ajax.reload();
            });

            $('#ticket-search').on('keyup', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    table.ajax.reload();
                }, 350);
            });
        });
    </script>
@stop
