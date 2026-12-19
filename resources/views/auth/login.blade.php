<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | TechKnow ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/sass/app.scss', 'resources/css/techknow.css', 'resources/js/app.js'])
</head>
<body class="tk-body">
<div class="tk-auth">
    <div class="tk-auth-card tk-glass">
        <div class="text-center mb-3">
            <img src="{{ asset('images/logo.png') }}" alt="TechKnow ERP" style="width:100%;max-width:300px">
        </div>
        <p class="text-center tk-muted mb-4" style="font-size:.85rem">Sign in to your ERP account</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <div class="tk-label">Email</div>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="form-control tk-input @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <div class="tk-label">Password</div>
                <input type="password" name="password" required
                       class="form-control tk-input @error('password') is-invalid @enderror">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label tk-muted" for="remember" style="font-size:.85rem">Remember me</label>
            </div>
            <button type="submit" class="tk-btn tk-submit">Sign In</button>
        </form>
    </div>
</div>
</body>
</html>
