<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database backup download</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 28rem; margin: 2rem auto; padding: 0 1rem; }
        label { display: block; margin-bottom: 0.35rem; font-weight: 600; }
        input[type="password"] { width: 100%; padding: 0.5rem; box-sizing: border-box; margin-bottom: 1rem; }
        .checkbox-row { margin-bottom: 1rem; display: flex; align-items: flex-start; gap: 0.5rem; }
        .checkbox-row input { margin-top: 0.2rem; }
        .checkbox-row label { font-weight: normal; margin-bottom: 0; }
        button { padding: 0.5rem 1rem; cursor: pointer; }
        .error { color: #b00020; margin-bottom: 1rem; }
        .hint { font-size: 0.875rem; color: #555; margin-top: 1.5rem; line-height: 1.4; }
    </style>
</head>
<body>
    <h1>Download database backup</h1>
    <p>Enter the same password as <code>DB_PASSWORD</code> in your application configuration.</p>

    @if (!empty($error))
        <p class="error">{{ $error }}</p>
    @endif

    <form method="post" action="{{ url()->current() }}{{ request()->getQueryString() ? '?' . e(request()->getQueryString()) : '' }}">
        @csrf
        <label for="db_password">Database password</label>
        <input type="password" id="db_password" name="db_password" required autocomplete="current-password" autofocus>

        <div class="checkbox-row">
            <input type="checkbox" id="empty_long_tables" name="empty_long_tables" value="1" checked>
            <label for="empty_long_tables">Include long tables <strong>empty</strong> (CREATE TABLE only, no rows — same list as excluded from the main dump).</label>
        </div>

        <button type="submit">Download SQL</button>
    </form>

    <p class="hint">Large dumps can take many minutes. Use HTTPS only. Ensure PHP and the web server allow long-running requests and that <code>mysqldump</code> is on the server PATH, or set <code>MYSQLDUMP_PATH</code> in <code>.env</code> (e.g. <code>C:\xampp\mysql\bin\mysqldump.exe</code> on XAMPP).</p>
    <p class="hint">You can open this page with <code>?empty_long_tables=1</code> to pre-check that option.</p>
</body>
</html>
