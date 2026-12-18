<div id="" class="tab-pane fade in ">
    <div class="table-responsive">
        <table id="" class="table table-hover table-responsive querytable" style="width: 100% !important;">
            <thead>
            <tr>
                @if($tab_data == "printing_labour_time")
                    <th>Finishing</th>
                    <th>Multiplyer</th>
                    <th>Make Ready Time (min)</th>
                    <th>Reduction time</th>
                @elseif($tab_data == "pouch_labour_time")
                    <th>Mylor Bag type</th>
                    <th>Multiplyer</th>
                    <th>Time Consuption (min)</th>
                    <th>Speed Reduction</th>
                @elseif($tab_data == "slitting_labour_time")
                    <th>Finishing</th>
                    <th>Multiplyer</th>
                    <th>Make Ready Time (min)</th>
                    <th>Reduction time</th>
                @else

                @endif
                {{--                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
            </tr>
            </thead>
            <tbody>
            @foreach($labourTimes as $labourTime)
                <tr>
                    @if($tab_data == "printing_labour_time")
                        <td>{{$labourTime->finishing}}</td>
                        <td>{{$labourTime->multiplyer}}</td>
                        <td>{{$labourTime->make_ready_time}}</td>
                        <td>{{$labourTime->reduction_time}}</td>
                    @elseif($tab_data == "pouch_labour_time")
                        <td>{{$labourTime->mylor_bag_type}}</td>
                        <td>{{$labourTime->multiplyer}}</td>
                        <td>{{$labourTime->time_consumes}}</td>
                        <td>{{$labourTime->speed_reduction}}</td>
                    @elseif($tab_data == "slitting_labour_time")
                        <td>{{$labourTime->finishing}}</td>
                        <td>{{$labourTime->multiplyer}}</td>
                        <td>{{$labourTime->make_ready_time}}</td>
                        <td>{{$labourTime->reduction_time}}</td>
                    @else

                    @endif
                    {{--                        <td></td>--}}
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
