@php
    $commentItems = $comments ?? [];
@endphp
@if (!empty($commentItems))
    <div class="sr-comments-timeline">
        @foreach ($commentItems as $comment)
            @php
                $isRevision = ($comment['type'] ?? '') === 'revision';
            @endphp
            <div class="sr-comment-item {{ $isRevision ? 'is-revision' : 'is-sale' }}">
                {{-- <div class="sr-comment-head">
                    <span class="sr-comment-type">
                        @if ($isRevision)
                            Revision Comment
                        @else
                            Sale Rep Comment
                        @endif
                    </span>
                </div> --}}
                <div class="sr-comment-body">{{ $comment['text'] ?? '' }}</div>
                <div class="sr-comment-meta">
                    @if (!empty($comment['user_name']))
                        <span>{{ $comment['user_name'] }}</span>
                    @endif
                    @if (!empty($comment['at']))
                        <span>{{ $comment['at'] }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="sr-comments-box">—</div>
@endif
