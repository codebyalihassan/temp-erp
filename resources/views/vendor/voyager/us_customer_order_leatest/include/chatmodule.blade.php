<style>
    .dpropen{
        border-left: solid 10px transparent;
        border-right: solid 10px transparent;
        border-top: solid 8px #fff;
        content: '';
        display: inline-block;
        width: 0;
        height: 0;
        margin-left: 5px;
    }

</style>
{{--@if(auth()->user()->hasRole('admin'))--}}
<a onclick="showChatDetails(this,'iframe')"
    data-action="{{ url('admin/chat/' . $order_taking->id . '-' . $order_detail->id) }}"
   class="btn btn-primary btn-sm chat-btn"
   style="margin-right: 0;">
    <span class="voyager-eye"></span> Chat

</a>
{{--@endif--}}
@if($loop->last)
    <style>
        .css-70qvj9{
            height: auto !important;
        }
    </style>

@endif
