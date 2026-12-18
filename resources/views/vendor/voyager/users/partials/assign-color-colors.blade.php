@foreach($colors as $color)
    <div class="col-md-2">
        <div class="card assign-color-card">
            @php $userForThisColor = $users->firstWhere('color', $color); @endphp
            <div class="color-circle-wrap">
                <div class="color-circle-static" style="background-color: {{ $color }};" data-color="{{ $color }}" title="Click to copy {{ $color }}"></div>
                <span class="color-circle-initials">{{ firstLettersOfString($userForThisColor->name ?? '') }}</span>
            </div>
            <div class="user-select-wrap">
                <select class="form-control assign-color-user-select" data-color="{{ $color }}" data-previous-user-id="{{ $userForThisColor->id ?? '' }}">
                    <option value="">-- Select user --</option>
                    @foreach($users as $user)
                        @if(empty($user->color) || ($user->color === $color))
                            <option value="{{ $user->id }}" data-initials="{{ firstLettersOfString($user->name) }}" {{ ($user->color ?? '') === $color ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
    </div>
@endforeach
