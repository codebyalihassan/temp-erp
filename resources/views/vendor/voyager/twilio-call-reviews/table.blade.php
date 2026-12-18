<tr>

    <td>{{$call->name}}</td>
    <td>
        <audio controls>
            <source src="{{$call->recording}}">
        </audio>
    </td>
    <td>
        <select @if($call->status) disabled @endif class="form-control" name="review" style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
            <option value="">Please Select</option>
            <?php $reviews = ['excellent','good','average','bad'] ; ?>
            @foreach($reviews as $status)
                <option value="{{$status}}" @if($call->status && $call->status === $status) selected @endif>{{ucfirst($status)}}</option>
            @endforeach
        </select>
    </td>
    <td>
        @if($call->comments)
            {{$call->comments}}
        @else
            <textarea name="comments" cols="20" rows="5"></textarea>
        @endif
    </td>
    <td>
        @if(!$call->status && !$call->comments)
            <button class="btn btn-primary update-review" data-id="{{$call->id}}">Save</button>
        @endif
    </td>
</tr>
