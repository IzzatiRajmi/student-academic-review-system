<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password · Student Academic Review System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<main class="login-card" id="main">
    <div class="login-logo"><x-icon name="cap" /></div>
    <h1>Reset Password</h1>
    <p class="muted">Enter the TAC sent to your email and choose a new password.</p>

    @if (session('success'))
        <div class="alert alert-success" role="status"><x-icon name="check" /><span>{{ session('success') }}</span></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert"><x-icon name="x" /><span>Please fix the highlighted fields.</span></div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" novalidate data-loading-form>
        @csrf
        <div class="field @error('email') has-error @enderror">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="username" required
                   value="{{ old('email', $email) }}" placeholder="e.g. syamimi@siswa.upsi.edu.my">
            @error('email')<small class="error-text">{{ $message }}</small>@enderror
        </div>

        <div class="field @error('tac') has-error @enderror">
            <label for="tac">TAC Code</label>
            <input id="tac" name="tac" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                   required placeholder="6-digit TAC" value="{{ old('tac') }}" @if (old('email', $email)) autofocus @endif>
            @error('tac')<small class="error-text">{{ $message }}</small>@enderror
        </div>

        <div class="field @error('password') has-error @enderror">
            <label for="password">New Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required
                   placeholder="At least 8 characters with letters and numbers">
            @error('password')<small class="error-text">{{ $message }}</small>@enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm New Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                   placeholder="Type the new password again">
        </div>

        <button type="submit" class="btn btn-primary btn-block" data-loading-text="Resetting…">Reset Password</button>
    </form>

    <p style="margin-top:18px">Did not receive a TAC? <a href="{{ route('password.request') }}">Request a new TAC</a></p>
    <p><a href="{{ route('login') }}">Back to login</a></p>
</main>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
