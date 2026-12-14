<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar acesso - PITAYA Control</title>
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
        <section class="auth-form-panel" aria-labelledby="recovery-title">
            <div class="auth-form-content">
                <h1 id="recovery-title">Recuperar acesso</h1>
                <p>Informe o e-mail cadastrado para receber um link seguro de redefinição de senha.</p>

                @if(session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-warning" role="alert">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="form-field">
                        <label for="email">E-mail cadastrado</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    </div>
                    <button type="submit" class="button">Enviar link de recuperação</button>
                </form>
                <a class="auth-recovery-link" href="{{ route('login') }}">Voltar à tela de acesso</a>
            </div>
        </section>
    </main>
</body>
</html>
