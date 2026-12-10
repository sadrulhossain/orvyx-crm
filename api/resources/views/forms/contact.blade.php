<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Contact us</title>
    <style>
        :root { color-scheme: light dark; --primary: #0f766e; --canvas: #f4f8f7; --card: #fff; --ink: #0f1f1d; --muted: #4a5f5b; --line: #7a908c; --danger: #b91c1c; }
        @media (prefers-color-scheme: dark) { :root { --canvas: #0a1514; --card: #10201e; --ink: #e6f2f0; --muted: #9db5b1; --line: #5f7f7a; --danger: #f87171; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; color: var(--ink); background: var(--canvas); font: 14px/1.5 ui-sans-serif, system-ui, "Segoe UI", Roboto, Arial, sans-serif; }
        main { width: min(30rem, calc(100vw - 2rem)); margin: 1rem 0; background: var(--card); border: 1px solid var(--line); border-radius: .875rem; padding: 1.75rem; }
        h1 { margin: 0 0 1rem; font-size: 1.25rem; }
        label { display: block; margin-bottom: .85rem; }
        label span { display: block; margin-bottom: .25rem; color: var(--muted); font-weight: 600; }
        input, textarea { width: 100%; padding: .55rem .7rem; border: 1px solid var(--line); border-radius: .625rem; background: var(--card); color: var(--ink); font: inherit; }
        button { width: 100%; padding: .6rem; border: 0; border-radius: .625rem; background: var(--primary); color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        .error { margin: .25rem 0 0; color: var(--danger); }
        .ok { padding: .75rem; border-radius: .625rem; border: 1px solid var(--primary); }
        /* The honeypot: real visitors never see or reach it. */
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
    </style>
</head>
<body>
<main>
    <h1>Contact us</h1>
    @if (session('sent'))
        <p class="ok" role="status">Thank you. We will be in touch soon.</p>
    @else
        <form method="POST" action="{{ url('forms/contact') }}">
            @csrf
            <label><span>Name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">@error('name')<p class="error" role="alert">{{ $message }}</p>@enderror</label>
            <label><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">@error('email')<p class="error" role="alert">{{ $message }}</p>@enderror</label>
            <label><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="50" autocomplete="tel">@error('phone')<p class="error" role="alert">{{ $message }}</p>@enderror</label>
            <label><span>Company</span><input name="company_name" value="{{ old('company_name') }}" maxlength="255" autocomplete="organization"></label>
            <label><span>How can we help?</span><textarea name="message" rows="4" maxlength="2000">{{ old('message') }}</textarea></label>
            <div class="hp" aria-hidden="true"><label><span>Leave this empty</span><input name="website" tabindex="-1" autocomplete="off"></label></div>
            <button type="submit">Send</button>
        </form>
    @endif
</main>
</body>
</html>
