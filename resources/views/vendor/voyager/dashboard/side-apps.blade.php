<style>

    .side-apps-icons {
        position: fixed;
        padding: 30px 0;
        width: 80px;
        display: flex;
        flex-direction: column;
        gap: 30px;
        text-align: center;
        height: 750px;
        background-color: #333;
        overflow: scroll;
        -ms-overflow-style: none;
        scrollbar-width: none;

    }

    .side-apps-icons a{
        margin: auto;
        width: max-content;
    }
    .side-apps-icons::-webkit-scrollbar {
        display: none;
    }
</style>
<div class="side-apps-icons">
    @foreach(all_apps() as $app)
        <a href="{{$app["url"]}}" class="btn btn-primary btn-sm" title="{{$app["title"]}}"><span class="{{$app["icon"] ?? "voyager-boat"}}"></span></a>
    @endforeach
</div>
