<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | TechKnow ERP</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; text-align: center; padding: 20px;
               font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; color: #edebff;
               background: radial-gradient(900px 500px at 85% 10%, rgba(124,92,252,.28), transparent 60%), #0b0a1a; }
        .box { max-width: 460px; padding: 40px 34px; border-radius: 20px; background: rgba(255,255,255,.045);
               border: 1px solid rgba(255,255,255,.09); }
        .code { font-size: 4.5rem; font-weight: 200; line-height: 1;
                background: linear-gradient(90deg, #b39dff, #7c5cfc, #4c8dff); -webkit-background-clip: text;
                -webkit-text-fill-color: transparent; }
        h1 { font-size: 1.3rem; font-weight: 500; margin: 14px 0 8px; }
        p { color: #8c89a8; margin: 0 0 24px; font-size: .92rem; }
        a { display: inline-block; padding: 9px 22px; border-radius: 10px; background: #7c5cfc; color: #fff; text-decoration: none; font-size: .9rem; }
    </style>
</head>
<body>
    <div class="box">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/home') }}">Back to dashboard</a>
    </div>
</body>
</html>
