<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quote Generator</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-sm-10">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body">
                    <h2 class="text-center mb-4">Step 1: Solve the CAPTCHA</h2>

                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                        <pre class="bg-light p-3 rounded small">{{ json_encode(session('quote'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    @endif

                    <form method="GET" action="{{ route('quote.submit') }}">
                        @csrf
                        <div class="mb-3 text-center">
                            <img src="https://quote-systems.vercel.app/api/captcha-image" class="img-fluid rounded border" alt="CAPTCHA" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Enter CAPTCHA Code:</label>
                            <input type="text" name="captcha_code" class="form-control" required>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Generate Quote</button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <form method="GET" action="{{ url('/quote-form') }}">
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-secondary">Refresh Captcha</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
