<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · UniCircle</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #F8FAFC; color: #0F172A; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 24rem; margin: 1.5rem; padding: 2rem; background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; text-align: center; }
        .brand { color: #4F46E5; font-weight: 700; }
        h1 { font-size: 1.5rem; margin: 1rem 0 .5rem; }
        p { margin: 0; line-height: 1.5; color: #475569; }
    </style>
</head>
<body>
    <main>
        <div class="brand">UniCircle</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
    </main>
</body>
</html>
