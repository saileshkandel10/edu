<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login · Aarem</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-navy px-4 py-10">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
        <div class="mb-6 text-center">
            <img src="{{ asset('images/logo.svg') }}" alt="Aarem" class="mx-auto h-14 w-14">
            <h1 class="mt-3 font-heading text-2xl font-extrabold">Aarem Admin</h1>
            <p class="caption mt-1 text-muted">Learn Smart. Achieve More.</p>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm font-semibold text-success">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username" class="input @error('email') border-red-400 @enderror">
                @error('email') <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required
                       autocomplete="current-password" class="input @error('password') border-red-400 @enderror">
                @error('password') <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line text-primary">
                Remember me
            </label>
            <button type="submit" class="btn w-full rounded-xl bg-primary px-4 py-3 text-white transition hover:bg-primary-dark">
                Log in to Admin
            </button>
        </form>
        <p class="caption mt-5 text-center text-muted">
            <a href="{{ route('home') }}" class="underline hover:text-primary">← Back to website</a>
        </p>
    </div>
</body>
</html>
