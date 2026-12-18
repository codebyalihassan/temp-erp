<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} | Print247 Artwork Approval</title>
    <link rel="stylesheet" href="{{ asset('css/artwork-proof.css') }}">
</head>
<body class="proof-error-page">
    <main class="proof-error" role="main">
        <a class="proof-error__brand" href="https://print247.us/" aria-label="Print247 home">
            <img src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247">
        </a>
        <section class="proof-error__card" aria-labelledby="proof-error-title">
            <span class="proof-error__mark" aria-hidden="true">!</span>
            <p class="proof-eyebrow">Artwork Approval</p>
            <h1 id="proof-error-title">{{ $title }}</h1>
            <p>{{ $message }}</p>
            @if(!empty($closeTab))
                <button type="button" class="proof-button proof-button--primary" id="close-tab-button">OK</button>
                <p id="close-tab-hint" hidden style="margin:12px 0 0;font-size:13px;color:#6b7280;">
                    You can close this tab now.
                </p>
            @else
                <a class="proof-button proof-button--primary" href="https://print247.us/">Visit Print247</a>
            @endif
        </section>
        <p class="proof-error__footer">Secure artwork proofing by Print247</p>
    </main>
    @if(!empty($closeTab))
        <script>
            (function () {
                var button = document.getElementById('close-tab-button');
                var hint = document.getElementById('close-tab-hint');
                if (!button) { return; }
                button.addEventListener('click', function () {
                    window.close();
                    // Browsers block window.close() when the tab was not opened by script.
                    setTimeout(function () {
                        if (hint) { hint.hidden = false; }
                        button.focus();
                    }, 250);
                });
            })();
        </script>
    @endif
</body>
</html>
