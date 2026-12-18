<div class="row">
    <div class="col-md-12">
        <label>Comments For Manager</label>
        @if(@$order_taking->comments_for_manager)
            @php $comments_for_manager = json_decode($order_taking->comments_for_manager,true) ?? []; @endphp
            @if(count($comments_for_manager) > 0)
            <ul style="padding-left: 20px;">
                @foreach($comments_for_manager as $comment)
                <li>{{ $comment }}</li>
                @endforeach
            </ul>
            @endif
        @endif
        <textarea class="form-control" name="comments_for_manager" placeholder="Enter Comments" rows="3"></textarea>
    </div>
</div>