<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- Anti Search Engine Indexing -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="bingbot" content="noindex, nofollow">

    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/icont.jpg') }}">
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('assets/icont.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/icont.jpg') }}">

    <title>Login</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
    <!-- Main CSS with internal Inter font asset -->
    <link rel="stylesheet" href="{{ asset('css/app-styles.min.css') }}?v={{ filemtime(public_path('css/app-styles.min.css')) }}">

    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.75) 0%, rgba(15, 23, 42, 0.85) 100%), 
                        url("{{ asset('assets/banner.jpg') }}") center/cover no-repeat fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 380px;
            padding: 32px 28px;
        }

        .dark-mode .login-card {
            background: rgba(15, 23, 42, 0.92);
            border-color: rgba(255, 255, 255, 0.1);
            color: #f8fafc;
        }

        .form-input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .form-input-box i.input-icon {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 14px;
        }

        .form-input-box input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            background: #ffffff;
            color: #1e293b;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-input-box input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }

        .toggle-pin-btn {
            position: absolute;
            right: 14px;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0;
            font-size: 14px;
        }

        .toggle-pin-btn:hover {
            color: #475569;
        }

        .btn-submit-login {
            width: 100%;
            padding: 12px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }

        .btn-submit-login:hover {
            background: #1d4ed8;
        }

        .btn-submit-login:active {
            transform: scale(0.99);
        }
    </style>
</head>
<body>

    <div class="login-card">
        <!-- Logo & Header -->
        <div class="text-center mb-6">
            <img src="{{ asset('assets/icont.jpg') }}" alt="Logo Studio" class="w-16 h-16 rounded-2xl mx-auto mb-3 shadow-md object-cover border-2 border-white">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight m-0">DTHREE STUDIO</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Login ke Aplikasi</p>
        </div>

        <!-- Error Notification -->
        @if($errors->any())
            <div class="bg-red-50 text-red-600 border border-red-200 p-3 rounded-xl mb-4 text-xs flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-sm flex-shrink-0"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Form Login -->
        <form action="{{ route('login.process') }}" method="POST" id="loginForm">
            @csrf

            <div class="mb-4">
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Username</label>
                <div class="form-input-box">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">PIN Akses</label>
                <div class="form-input-box">
                    <i class="fas fa-key input-icon"></i>
                    <input type="password" name="pin" id="pinInput" placeholder="Masukkan PIN" required>
                    <button type="button" class="toggle-pin-btn" onclick="togglePinVisibility()">
                        <i class="fas fa-eye" id="pinToggleIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit-login" id="btnSubmit">
                Masuk <i class="fas fa-sign-in-alt ml-1"></i>
            </button>
        </form>
    </div>

    <script>
        function togglePinVisibility() {
            const pinInput = document.getElementById('pinInput');
            const icon = document.getElementById('pinToggleIcon');
            
            if (pinInput.type === 'password') {
                pinInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pinInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('btnSubmit');
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Memproses...';
            btn.disabled = true;
            btn.style.opacity = '0.8';
        });
    </script>
</body>
</html>