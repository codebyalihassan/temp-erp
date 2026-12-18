@extends('voyager::master')

@php  $queryaccount=new App\QueryPlan(); @endphp
@can('browse',$queryaccount)

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Query Plans
                </p>
                @php
                $queryid=$plans[0]->query_id;
                $checkbutton=\App\Models\UsCustomerOrderLastest::find($queryid);

                @endphp
                @if(@$checkbutton->status_order==1 && @$checkbutton->processing==3 && queryPlansReadyForPendingManager((int) $queryid))
                    <form action="{{url('admin/query-plans/'.$queryid.'/approve')}}" style="display: inline-block;">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <span>Approve</span>
                        </button>
                    </form>
                @endif
                <button type="button" id="btnRefreshQueryPlans" class="btn btn-primary" title="Refresh table">
                    <i class="voyager-refresh"></i> <span>Refresh</span>
                </button>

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
                            <div class="panel-body" id="panelContent">
                                @include("vendor.voyager.query-plans.table")
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @else
        @include('vendor.voyager.errors.authenticate_error')
    @endcan
@section('css')
    <style>
        #panelContent .m29-name-wrap {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
        }
        #panelContent .m29-toggle {
            width: 22px;
            height: 22px;
            min-width: 22px;
            margin-top: 1px;
            padding: 0;
            border: 1px solid #c5d4e3;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        #panelContent .m29-toggle:hover {
            background: #e8f3fb;
            border-color: #7eafd4;
        }
        #panelContent .m29-toggle-icon {
            width: 0;
            height: 0;
            border-top: 4px solid transparent;
            border-bottom: 4px solid transparent;
            border-left: 6px solid #3c8dbc;
        }
        #panelContent .m29-parent-row.is-open .m29-toggle-icon {
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
            border-top: 6px solid #3c8dbc;
            border-bottom: 0;
        }
        #panelContent .m29-name,
        #panelContent .m29-child-label {
            margin: 0;
            font-weight: 700;
            line-height: 1.4;
            color: #243140;
        }
        #panelContent .m29-child-label {
            margin-left: 30px;
            font-weight: 600;
            color: #3d4d5c;
            position: relative;
        }
        #panelContent .m29-child-label:before {
            content: "";
            position: absolute;
            left: -16px;
            top: 0.7em;
            width: 10px;
            border-top: 1px solid #b7c6d4;
        }
        #panelContent tr.m29-parent-row > td {
            background: #f7fbfe;
            border-top: 1px solid #d5e4f0;
        }
        #panelContent tr.m29-parent-row.is-open > td {
            background: #eef6fb;
        }
        #panelContent tr.m29-child-row > td {
            background: #fff;
            border-top: 1px dashed #e6edf3;
        }
        #panelContent tr.m29-child-row > td:first-child {
            box-shadow: inset 3px 0 0 #8eb8d8;
        }
        #panelContent tr.m29-child-row.m29-collapsed {
            display: none !important;
        }
    </style>
@stop
@section('javascript')
    <script>
        const cU = window.location.href;
        const segments = cU.split('/').filter(Boolean);
        const lastIdUrl = segments[segments.length - 1];
        const panelContent = document.getElementById("panelContent");

        function refreshTable() {
            const btn = $('#btnRefreshQueryPlans');
            btn.prop('disabled', true).find('span').text('Refreshing...');
            $.ajax({
                url: `/admin/query-plans/${lastIdUrl}`,
                type: 'GET',
                cache: false,
                data: { _: Date.now() },
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    if (response && response.trim().length) {
                        panelContent.innerHTML = response;
                        applyDataTable();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', xhr.statusText);
                },
                complete: function() {
                    btn.prop('disabled', false).find('span').text('Refresh');
                }
            });
        }

        window.m29Toggle = function (btn) {
            var group = btn.getAttribute('data-group');
            var open = btn.getAttribute('data-open') === '1';
            document.querySelectorAll("tr[data-m29-group='" + group + "']").forEach(function (row) {
                row.classList.toggle('m29-collapsed', open);
            });
            btn.setAttribute('data-open', open ? '0' : '1');
            btn.setAttribute('title', open ? 'Show projects' : 'Hide projects');
            var parent = btn.closest('tr');
            if (parent) {
                parent.classList.toggle('is-open', !open);
            }
        };

        function applyDataTable() {
            if ($.fn.DataTable.isDataTable('.table')) {
                $('.table').DataTable().destroy();
            }
            $('.table').DataTable({
                pageLength: 25
            });
        }

        $('#btnRefreshQueryPlans').on('click', refreshTable);

        applyDataTable();
    </script>

@stop
