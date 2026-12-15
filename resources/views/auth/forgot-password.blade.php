<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password · Student Academic Review System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<main class="login-card" id="main">
    <div class="login-logo"><x-icon name="cap" /></div>
    <h1>Forgot Password</h1>
    <p class="muted">Enter your registered email. We will send a 6-digit <strong>TAC</strong> (Transaction Authorization Code) to your email for verification.</p>

    <div class="alert alert-info" style="text-align:left">
        <x-icon name="info" />
        <span>Please make sure your email can be accessed. The TAC will be sent to that email.</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert"><x-icon name="x" /><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="POST" action="{{ route('password.tac') }}" novalidate data-loading-form>
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="username" required autofocus
                   placeholder="e.g. syamimi@siswa.upsi.edu.my" value="{{ old('email') }}">
        </div>
        <button type="submit" class="btn btn-primary btn-block" data-loading-text="Sending TAC…">Request TAC</button>
        <p class="hint" style="text-align:center; color:var(--rejected); margin-top:10px">
            *TAC is valid for 10 minutes and can be used once only.
        </p>
    </form>

    <p style="margin-top:18px"><a href="{{ route('password.reset') }}">Click here</a> if you already have a TAC code.</p>
    <p><a href="{{ route('login') }}">Back to login</a></p>
</main>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
