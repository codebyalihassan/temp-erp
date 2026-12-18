@if($finishes->isEmpty())
    <div class="alert alert-warning text-center">
        No finishes found for this order.
    </div>
@else
    <div class="row">
        @foreach($finishes as $group)
            <div class="col-md-4" style="margin-bottom: 15px;">
                <div class="panel panel-bordered">
                    <div class="panel-heading">
                        <strong>{{ $group['attribute'] }}</strong>
                    </div>
                    <div class="panel-body">
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach($group['finishes'] as $finish)
                                <li>
                                    {{ $finish['name'] }}
                                    <small class="text-muted">(ID: {{ $finish['id'] }})</small>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
