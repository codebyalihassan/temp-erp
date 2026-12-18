<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Department Users</title>
    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #d1d5db;
            --head: #f3f4f6;
            --accent: #111827;
            --danger: #b91c1c;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            color: var(--ink);
            font-family: Georgia, "Times New Roman", serif;
            background: #fff;
            line-height: 1.4;
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line);
            font-family: system-ui, -apple-system, sans-serif;
        }
        .toolbar h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 650;
            letter-spacing: -0.02em;
        }
        .toolbar .meta {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 0.85rem;
        }
        .btn-print {
            appearance: none;
            border: 1px solid var(--ink);
            background: var(--ink);
            color: #fff;
            padding: 8px 16px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print:hover { opacity: 0.9; }
        .department {
            margin-bottom: 32px;
        }
        .department-title {
            margin: 0 0 10px;
            font-size: 1.05rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 2px solid var(--accent);
            padding-bottom: 6px;
        }
        .department-count {
            color: var(--muted);
            font-weight: 400;
            font-size: 0.85rem;
            text-transform: none;
            letter-spacing: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 0.9rem;
        }
        th, td {
            border: 1px solid var(--line);
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: var(--head);
            font-weight: 650;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        td.id { width: 80px; white-space: nowrap; }
        td.name { width: 35%; }
        td.actions { width: 110px; white-space: nowrap; }
        tr.is-head td {
            background: #f9fafb;
            font-weight: 600;
        }
        .head-tag {
            display: inline-block;
            margin-left: 8px;
            padding: 1px 6px;
            border: 1px solid var(--line);
            font-size: 0.7rem;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            vertical-align: middle;
        }
        .btn-inactive {
            appearance: none;
            border: 1px solid var(--danger);
            background: #fff;
            color: var(--danger);
            padding: 4px 10px;
            font-size: 0.75rem;
            font-weight: 650;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .btn-inactive:hover { background: #fef2f2; }
        .btn-inactive:disabled {
            opacity: 0.5;
            cursor: wait;
        }
        .empty {
            color: var(--muted);
            font-style: italic;
            padding: 10px 0;
            font-family: system-ui, -apple-system, sans-serif;
        }
        @media print {
            body { padding: 0; }
            .toolbar,
            .no-print { display: none !important; }
            tr { break-inside: avoid; page-break-inside: avoid; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>Department Users</h1>
            <p class="meta">Generated {{ now()->format('M j, Y g:i A') }}</p>
        </div>
        <button type="button" class="btn-print" onclick="window.print()">Print</button>
    </div>

    @foreach ($allDepartments as $department => $users)
        <section class="department">
            <h2 class="department-title">
                {{ ucfirst($department) }}
                <span class="department-count">({{ $users->count() }})</span>
            </h2>

            @if ($users->isEmpty())
                <p class="empty">No users</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                                <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $index => $user)
                            @php
                                $isCeo = $department === 'ceo';
                                $isHead = !$isCeo && $department !== 'other' && $index === 0;
                            @endphp
                            <tr data-user-id="{{ $user->id }}" @if ($isCeo || $isHead) class="is-head" @endif>
                                <td class="id">{{ $user->id }}</td>
                                <td class="name">
                                    {{ $user->name }}
                                    @if ($isCeo)
                                        <span class="head-tag">CEO</span>
                                    @elseif ($isHead)
                                        <span class="head-tag">Head</span>
                                    @endif
                                </td>
                                <td>{{ $user->email }}</td>
                                <td class="actions no-print">
                                    <button
                                        type="button"
                                        class="btn-inactive"
                                        data-user-id="{{ $user->id }}"
                                            data-user-name="{{ $user->name }}"
                                        >Inactive</button>
                                    </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach

    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const url = @json(url('/admin/department-users-inactive'));

            document.querySelectorAll('.btn-inactive').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const userId = btn.getAttribute('data-user-id');
                    const userName = btn.getAttribute('data-user-name') || ('#' + userId);

                    if (!confirm('Mark "' + userName + '" as inactive?')) {
                        return;
                    }

                    btn.disabled = true;

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ user_id: Number(userId) })
                    })
                    .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                    .then(function (result) {
                        if (!result.ok || !result.data.success) {
                            throw new Error((result.data && result.data.message) || 'Failed to update user.');
                        }
                        const row = btn.closest('tr');
                        if (row) {
                            row.remove();
                        }
                    })
                    .catch(function (err) {
                        btn.disabled = false;
                        alert(err.message || 'Failed to update user.');
                    });
                });
            });
        })();
    </script>
</body>
</html>
