<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seleccionar usuario | Cauchos Alfa</title>
    <link rel="stylesheet" href="{{ asset('/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/bootstrap-icons.min.css') }}">
    <style>
        :root {
            --red: #d81e05;
            --red-dark: #b31805;
            --void: #0a0a0b;
            --charcoal: #141416;
        }

        body {
            background: radial-gradient(ellipse at top, rgba(216, 30, 5, .15), transparent 60%), var(--void);
            color: #f2f2f2;
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        .login-card {
            background: var(--charcoal);
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            width: 100%;
            max-width: 440px;
        }

        .login-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(216, 30, 5, 0.1);
            color: var(--red);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .user-option {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            color: #f2f2f2;
            transition: all 0.2s ease;
            text-align: left;
            width: 100%;
            padding: 0.9rem 1.1rem;
        }

        .user-option:hover {
            background: rgba(216, 30, 5, 0.12);
            border-color: var(--red);
            color: #ffffff;
        }

        .user-role {
            font-size: 0.85rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="login-card p-4 p-md-5 shadow-lg">
        <div class="text-center mb-4">
            <div class="login-icon mb-3">
                <i class="bi bi-people"></i>
            </div>
            <h3 class="fw-bold mb-1">¿Quién eres?</h3>
            <p class="text-secondary small mb-0">
                Hay varias cuentas asociadas a este correo. Selecciona con cuál deseas ingresar:
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.select-user.store') }}" class="d-grid gap-2">
            @csrf
            @foreach ($users as $user)
                <button type="submit" name="user_id" value="{{ $user->id }}" class="user-option d-flex align-items-center justify-content-between">
                    <div>
                        <div class="fw-semibold">{{ $user->name }}</div>
                        <div class="user-role">{{ $user->role?->name ?? 'Sin rol' }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-secondary"></i>
                </button>
            @endforeach
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('login') }}" class="text-secondary small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i> Volver al inicio de sesión
            </a>
        </div>
    </div>
</body>
</html>
