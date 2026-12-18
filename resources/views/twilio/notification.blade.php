@foreach($notifications as $notify)
    <?php
        $read = false;
        $read_users = json_decode($notify->read_users);
        $unread_users = json_decode($notify->unread_users);
    ?>

    @if($read_users && (in_array($user_id,$read_users)) || ($unread_users && in_array($user_id,$unread_users)))
        @if($read_users && (in_array($user_id,$read_users)))
            <?php $read = true; ?>
        @endif
    @endif
    <li class="notify_li" style="display: flex;align-items: center;padding-bottom: 10px;">
        <div class="notify_icon" style="width: 40px; margin-right: 15px">
            <img src="{{$notify->image}}" style="width: 100%">
        </div>
        <div class="notify_body" style="padding: 10px 0px;">
            <h4 style="font-weight: bold;margin-bottom: 5px">{{$notify->title}}</h4>
            <h5>{{$notify->body}}</h5>
        </div>
    </li>
@endforeach

