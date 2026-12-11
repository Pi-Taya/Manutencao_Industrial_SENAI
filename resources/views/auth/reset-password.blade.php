<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha - PITAYA Control</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-page" style="--login-background: url('{{ asset('images/fundo_login.jpg') }}')">
    <main class="auth-card">
        <aside class="auth-brand-panel" aria-label="PITAYA Control">
            <img src="{{ asset('images/logo_pitaya.png') }}" alt="PITAYA Control">
        </aside>
        <section class="auth-form-panel" aria-labelledby="reset-title">
            <div class="auth-form-content">
                <h1 id="reset-title">Nova senha</h1>
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="form-field">
                        <label for="email">E-mail</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                    </div>
                    <div class="form-field">
                        <label for="password">Nova senha</label>
                        <input type="password" name="password" id="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Confirme a nova senha</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" minlength="8" required>
                    </div>
                    <button type="submit" class="button">Redefinir senha</button>
                </form>
                <a class="auth-recovery-link" href="{{ route('login') }}">Voltar à tela de acesso</a>
            </div>
        </section>
    </main>
</body>
</html>
