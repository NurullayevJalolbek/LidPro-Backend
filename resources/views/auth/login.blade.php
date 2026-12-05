<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a1235">
    <title>Tizimga kirish | LidPro CRM</title>
    <link rel="stylesheet" href="{{ asset('login.css') }}">
</head>
<body>
    <div class="backdrop" aria-hidden="true">
        <div class="facets facets--left"><span></span><span></span><span></span></div>
        <div class="facets facets--right"><span></span><span></span><span></span></div>
    </div>

    <main class="login-card" aria-labelledby="page-title">
        <header class="card-header">
            <img class="wordmark" src="{{ asset('lidpro-wordmark-dark.png') }}" width="924" height="152" alt="LidPro CRM">
        </header>

        <div class="card-content">
            @auth
                <div class="intro">
                    <h1 id="page-title">Tizimga muvaffaqiyatli kirdingiz</h1>
                    <p>{{ auth()->user()->username }}</p>
                </div>

                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="primary-button" type="submit">Chiqish</button>
                </form>
            @else
                <div class="intro">
                    <h1 id="page-title">Tizimga kirish</h1>
                    <p>Login va parolingizni kiriting.</p>
                </div>

                <form action="{{ route('login.store') }}" method="post">
                    @csrf
                    <div class="field">
                        <label for="username">Login</label>
                        <input id="username" name="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false"
                            placeholder="Loginingizni kiriting" maxlength="64" required
                            value="{{ is_string(old('username')) ? old('username') : '' }}"
                            @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        @error('username')
                            <p class="field-error" id="username-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">Parol</label>
                        <div class="password-field">
                            <input id="password" name="password" type="password" autocomplete="current-password"
                                placeholder="Parolingizni kiriting" required
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button id="password-toggle" class="password-toggle" type="button"
                                aria-controls="password" aria-label="Parolni ko‘rsatish" aria-pressed="false" hidden>
                                <span class="eye" aria-hidden="true"></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="primary-button" type="submit">Kirish</button>
                </form>

                <script>
                    const password = document.getElementById('password');
                    const passwordToggle = document.getElementById('password-toggle');

                    passwordToggle.hidden = false;
                    passwordToggle.addEventListener('click', () => {
                        const visible = password.type === 'password';
                        password.type = visible ? 'text' : 'password';
                        passwordToggle.setAttribute('aria-pressed', String(visible));
                    });
                </script>
            @endauth
        </div>
    </main>
</body>
</html>
