<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #f4f6f9;
            color: #1e293b;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .policy-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 16px;
        }
        .policy-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            padding: 32px;
        }
    </style>
</head>
<body>
    <div class="policy-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold">{{ $title }}</h3>
            <a href="{{ url('/') }}" class="btn btn-sm btn-outline-secondary">Back to Login</a>
        </div>
        <div class="policy-card">
            @if (!empty($content))
                {!! $content !!}
            @else
                <p class="text-muted mb-0">No content available yet.</p>
            @endif
        </div>
    </div>
</body>
</html>
