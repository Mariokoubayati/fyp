<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose a new password · UniCircle</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #F8FAFC; color: #0F172A; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 24rem; margin: 1.5rem; padding: 2rem; background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; text-align: center; }
        .brand { color: #4F46E5; font-weight: 700; }
        h1 { font-size: 1.5rem; margin: 1rem 0 .5rem; }
        p { margin: 0; line-height: 1.5; color: #475569; }
        form { margin-top: 1.5rem; text-align: left; }
        label { display: block; margin: 1rem 0 .25rem; font-size: .875rem; font-weight: 600; }
        input { box-sizing: border-box; width: 100%; padding: .75rem; font-size: 1rem; border: 1px solid #CBD5E1; border-radius: 10px; }
        button { width: 100%; margin-top: 1.5rem; padding: .875rem; font-size: 1rem; font-weight: 600; color: #fff; background: #4F46E5; border: 0; border-radius: 10px; }
        .error { margin-top: 1rem; color: #DC2626; }
    </style>
</head>
<body>
    <main>
        <div class="brand">UniCircle</div>
        <h1>Choose a new password</h1>
        <p>For {{ $email }}</p>
        <form method="POST" action="{{ route('password.update') }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <label for="password">New password (at least 8 characters)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required autofocus>
            <label for="password_confirmation">Type it again</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            @if ($error)
                <p class="error" role="alert">{{ $error }}</p>
            @endif
            <button type="submit">Save password</button>
        </form>
    </main>
</body>
</html>
