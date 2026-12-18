<style>
    .red-circle {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 2px;
    }
</style>

@if(in_array(auth()->user()->id, [54, 17,18,43]))
    @php
        $finishes = $order_detail->all_finishing_name->pluck('name')->toArray();
//        dd($finishes);
        $colors = [
            'foil' => 'red',
            'spot uv' => 'brown',
            'drip' => 'orange',
            'raised' => 'darkblue',
            'spot pouch' => 'green',
            'pant' => 'black'
        ];

        $colorMatches = [];

        foreach ($colors as $key => $color) {
            $filtered = array_values(array_filter($finishes, fn($item) => stripos($item, $key) !== false));
            if (!empty($filtered)) {
                $colorMatches[] = ['color' => $color, 'title' => $filtered[0]];
            }
        }
    @endphp

    <div>
        @foreach($colorMatches as $match)
            <p class="red-circle" title="{{ $match['title'] }}" style="background-color: {{ $match['color'] }} !important;"></p>
        @endforeach
    </div>
@endif
