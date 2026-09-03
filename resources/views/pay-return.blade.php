<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lumora — Payment status</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 16px;
            padding: 32px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
        }
        h1 { font-size: 18px; margin: 0 0 8px; color: #0f172a; }
        p { color: #64748b; font-size: 14px; margin: 0; }
        .success { color: #15803d; }
        .error { color: #b91c1c; }
    </style>
</head>
<body>
    <div class="card">
        @if($status === 'succeeded')
            <h1 class="success">Payment successful</h1>
            <p>Check your email for access details.</p>
        @elseif($status === 'processing')
            <h1>Payment processing</h1>
            <p>We'll email you once it's confirmed.</p>
        @else
            <h1 class="error">Payment not completed</h1>
            <p>Please try again from the subscription page.</p>
        @endif
    </div>
</body>
</html>
