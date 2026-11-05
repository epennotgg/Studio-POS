<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Prevent Search Engine Indexing -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="bingbot" content="noindex, nofollow">
    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/icont.jpg') }}">
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('assets/icont.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/icont.jpg') }}">
    <title>@yield('title')</title>
    <!-- Font Awesome Local -->
    <link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
    <!-- Main CSS -->
    <link rel="stylesheet" href="{{ asset('css/app-styles.min.css') }}?v={{ filemtime(public_path('css/app-styles.min.css')) }}">
    @stack('styles')
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h1>DTHREE STUDIO</h1>
            <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        </div>
        
        <nav class="sidebar-nav">
            @if(Auth::check())
                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('dashboard.admin') }}" class="nav-item {{ request()->is('dashboard/admin') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                        <span class="nav-text">Dashboard Admin</span>
                    </a>
                @else
                    <a href="{{ route('dashboard.employee') }}" class="nav-item {{ request()->is('dashboard/employee') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                        <span class="nav-text">Dashboard</span>
                    </a>
                @endif
                
                <a href="{{ route('transaction.index') }}" class="nav-item {{ request()->is('kasir') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-cash-register"></i></span>
                    <span class="nav-text">Kasir</span>
                </a>
                
                <a href="{{ route('products.index') }}" class="nav-item {{ request()->is('products*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-boxes"></i></span>
                    <span class="nav-text">Manajemen Produk</span>
                </a>
                
                <a href="{{ route('booking.index') }}" class="nav-item {{ request()->is('booking*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span>
                    <span class="nav-text">Booking Studio</span>
                </a>
                
                <a href="{{ route('transaction.history') }}" class="nav-item {{ request()->is('transaksi/riwayat') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-history"></i></span>
                    <span class="nav-text">Riwayat Transaksi</span>
                </a>
                
                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('employee.index') }}" class="nav-item {{ request()->is('karyawan*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-users"></i></span>
                        <span class="nav-text">Manajemen Karyawan</span>
                    </a>
                    
                    @if(Route::has('audit_logs.index'))
                        <a href="{{ route('audit_logs.index') }}" class="nav-item {{ request()->is('audit-logs*') ? 'active' : '' }}">
                            <span class="nav-icon"><i class="fas fa-clipboard-list"></i></span>
                            <span class="nav-text">Audit Log</span>
                        </a>
                    @endif

                    <a href="{{ Route::has('landing-editor.index') ? route('landing-editor.index') : url('/landing-editor') }}" class="nav-item {{ request()->is('landing-editor*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-globe"></i></span>
                        <span class="nav-text">Landing Page Editor</span>
                    </a>
                    
                    <a href="{{ Route::has('server-panel.index') ? route('server-panel.index') : url('/server-panel') }}" class="nav-item {{ request()->is('server-panel*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-server"></i></span>
                        <span class="nav-text">Server Panel</span>
                    </a>
                    
                    @if(Route::has('backup.index'))
                        <a href="{{ route('backup.index') }}" class="nav-item {{ request()->is('backup*') ? 'active' : '' }}">
                            <span class="nav-icon"><i class="fas fa-database"></i></span>
                            <span class="nav-text">Backup & Restore</span>
                        </a>
                    @endif
                @endif
                
                <a href="{{ route('settings.index') }}" class="nav-item {{ request()->is('pengaturan') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-cog"></i></span>
                    <span class="nav-text">Pengaturan</span>
                </a>
            @endif
        </nav>
        
        @if(Auth::check())
        <div class="user-info flex items-center">
            <div class="user-avatar">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="user-details">
                <div class="user-name">{{ Auth::user()->name }}</div>
                <div class="user-role">{{ ucfirst(Auth::user()->role) }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST" style="margin-left: auto;">
                @csrf
                <button type="submit" class="btn btn-danger text-sm" style="padding: 4px 8px;">Logout</button>
            </form>
        </div>
        @endif
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="flex items-center gap-4">
                <button class="sidebar-toggle mobile" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 class="page-title">@yield('page-title', 'Dashboard')</h2>
            </div>
            <div class="flex items-center gap-2">
                <button id="themeToggle" class="btn btn-secondary inline-flex items-center gap-2" style="background: var(--secondary); color: white; padding: 6px 14px; border-radius: 10px; font-weight: 600;">
                    <i class="fas fa-moon mr-1"></i> <span class="theme-text">Dark Mode</span>
                </button>
                @yield('header-actions')
            </div>
        </div>
        
        <div class="content-wrapper">
            @if(session('success'))
                <div class="alert alert-success border-l-4 border-green-500 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-300 p-4 rounded-xl mb-6 shadow-sm flex justify-between items-center">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-3 text-lg"></i>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-green-500 hover:text-green-700 ml-4">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            @endif
            
            @if(session('error'))
                <div class="alert alert-danger border-l-4 border-red-500 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 p-4 rounded-xl mb-6 shadow-sm flex justify-between items-center">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3 text-lg"></i>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700 ml-4">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info border-l-4 border-blue-500 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 p-4 rounded-xl mb-6 shadow-sm flex justify-between items-center">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle mr-3 text-lg"></i>
                        <span class="font-medium">{{ session('info') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-700 ml-4">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            @endif
            
            @if($errors->any())
                <div class="alert alert-danger border-l-4 border-red-500 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 p-4 rounded-xl mb-6 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center font-bold">
                            <i class="fas fa-exclamation-triangle mr-2 text-lg"></i> Mohon periksa kesalahan berikut:
                        </div>
                        <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-red-500 hover:text-red-700 ml-4">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-disc ml-8 text-sm space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            
            @yield('content')
        </div>
    </div>
    
    <!-- Main JavaScript -->
    <script src="{{ asset('js/app-scripts.js') }}"></script>
    @stack('scripts')
</body>
</html>
