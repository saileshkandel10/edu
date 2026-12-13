<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — Aarem Online Educational Academy</title>
    {{-- Standalone inline styles on purpose: error pages must render
         even if the database/assets are the thing that failed. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body{margin:0;font-family:'Inter',system-ui,-apple-system,sans-serif;font-size:16px;background:#F8FAFC;color:#14213D;
             min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box}
        .card{background:#fff;border:1px solid #E2E8F0;border-radius:16px;box-shadow:0 10px 30px rgba(20,33,61,.08);
              max-width:520px;width:100%;padding:40px 32px;text-align:center}
        .code{font-size:38px;font-weight:700;color:#2563EB;line-height:1;margin:0}
        h1{font-size:18px;font-weight:600;margin:16px 0 8px}
        p{color:#64748B;line-height:1.7;margin:0 0 24px}
        a.btn{display:inline-block;background:#2563EB;color:#fff;text-decoration:none;font-weight:600;
              padding:12px 24px;border-radius:12px}
        a.btn:focus-visible{outline:3px solid #F59E0B;outline-offset:2px}
        .brand{margin-top:28px;font-size:13px;color:#64748B}
    </style>
</head>
<body>
    <main class="card">
        <p class="code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <a class="btn" href="{{ url('/') }}">Back to homepage</a>
        <p class="brand">Aarem Online Educational Academy — Learn Smart. Achieve More.</p>
    </main>
</body>
</html>
