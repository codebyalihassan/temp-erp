@extends('voyager::master')

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-list"></i>
                    Custom Mylar Bag — Queries
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Status 4/5 · quote_date after {{ $fromDate }} · click a button to open calculate price (button hides after click)
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="get" action="{{ route('admin.custom-mylar-bag-queries.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">From quote date</label>
                            <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control mr-3">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <span class="text-muted" style="margin-left: 12px;" id="remaining-count">
                                Remaining: {{ $ids->count() }}
                            </span>
                        </form>

                        @if($ids->isEmpty())
                            <p class="text-muted">No queries found.</p>
                        @else
                            <div id="query-buttons" style="display: flex; flex-wrap: wrap; gap: 8px;">
                                @foreach($ids as $id)
                                    <button
                                        type="button"
                                        class="btn btn-primary query-open-btn"
                                        data-id="{{ $id }}"
                                        data-url="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $id . '/edit') }}"
                                    >
                                        {{ $id }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            var remainingEl = document.getElementById('remaining-count');

            function updateRemaining() {
                var left = document.querySelectorAll('.query-open-btn').length;
                if (remainingEl) {
                    remainingEl.textContent = 'Remaining: ' + left;
                }
            }

            document.querySelectorAll('.query-open-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var url = btn.getAttribute('data-url');
                    window.open(url, '_blank');
                    btn.remove();
                    updateRemaining();
                });
            });
        })();
    </script>
@stop
