<div class="card users-no-color-card" style="margin-bottom: 20px;">
    <div class="card-header" style="background: #f8f9fa; font-weight: 600;">
        <i class="voyager-person"></i> Users without color ({{ $usersWithNoColor->count() }})
    </div>
    <div class="card-body">
        @forelse($usersWithNoColor as $u)
            <span class="user-chip">{{ $u->name }}</span>
        @empty
            <span class="text-muted">All users have a color assigned.</span>
        @endforelse
    </div>
</div>
