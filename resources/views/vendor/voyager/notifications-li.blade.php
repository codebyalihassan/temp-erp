@foreach(getNotificationsOfUser() as $notify_Single)
    <li class="list_Tag_Notification" data-link="{{$notify_Single->link}}">
        <div class="notification_List">
            <div class="notification_Image">
                <img src="{{$notify_Single->image}}" alt="">
            </div>
            <div class="notification_Data">
                <div class="notification_Title">{{$notify_Single->title}}</div>
                <div class="notification_Description_And_Time">
                    <div class="notification_Description">{{$notify_Single->body}}</div>
                    <div class="notification_Time">{{getDateForNotification($notify_Single->created_at)}}</div>
                </div>
            </div>
        </div>
    </li>
@endforeach
