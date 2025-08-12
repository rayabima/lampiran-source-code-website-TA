<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <title>{{ config('app.name', 'Solar Dashboard') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Tailwind CSS & Flowbite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.2.1/flowbite.min.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        /* Gradient backgrounds */
        .bg-emerald-gradient { background: linear-gradient(135deg, #059669 0%, #047857 100%); }
        .bg-slate-gradient { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); }
        .bg-dashboard { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); }
        
        /* Glass effect */
        .glass { 
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .glass-dark { 
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Custom animations */
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .animate-pulse-slow {
            animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        /* Status indicators */
        .status-online { 
            position: relative;
        }
        .status-online::before {
            content: '';
            position: absolute;
            top: -2px;
            right: -2px;
            width: 12px;
            height: 12px;
            background: #10b981;
            border: 2px solid white;
            border-radius: 50%;
            animation: ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
    </style>
</head>
<body class="bg-dashboard text-slate-800 antialiased min-h-screen">
    <!-- Background Pattern -->
    <div class="fixed inset-0 -z-10">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_50%,rgba(120,119,198,0.1),transparent)] opacity-70"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(120,200,200,0.1),transparent)] opacity-70"></div>
    </div>

    <!-- Navigation -->
    <nav class="glass sticky top-0 z-50 border-b border-slate-200/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo & Brand -->
                <div class="flex items-center space-x-4">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-4 hover:opacity-80 transition-opacity cursor-pointer">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-emerald-gradient rounded-xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-solar-panel text-white text-lg"></i>
                            </div>
                        </div>
                        <div>
                            <h1 class="text-xl font-bold text-slate-800">SiMoPanel</h1>
                            <p class="text-xs text-slate-500">Panel Surya Terapung Desa Kesongo</p>
                        </div>
                    </a>
                </div>

                <!-- Clock & User Actions -->
                <div class="flex items-center space-x-6">
                    <!-- Clock -->
                    <div class="hidden sm:block text-right">
                        <div class="font-bold text-lg text-slate-800" id="clock">--:--:--</div>
                        <div class="text-xs text-slate-500" id="date">dd/mm/yyyy</div>
                    </div>
                    <!-- User Menu -->
                    <div class="relative">
                        <button type="button" class="flex items-center space-x-3 p-2 rounded-xl hover:bg-slate-100/50 transition-colors duration-200" onclick="toggleUserMenu()">
                            <div class="w-8 h-8 bg-slate-gradient rounded-lg flex items-center justify-center">
                                <i class="fas fa-user text-white text-sm"></i>
                            </div>
                            <i class="fas fa-chevron-down text-slate-500 text-xs"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                    <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 glass rounded-xl shadow-xl border border-slate-200/50 overflow-hidden">
                        <div class="py-2">
                        <a href="{{ route('profile.show') }}" class="flex items-center px-4 py-2 text-sm text-slate-700 hover:bg-slate-100/50 transition-colors duration-200">
                            <i class="fas fa-user-circle mr-3 text-slate-500"></i>
                            Profile
                        </a>
                         @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.listusers.index') }}" class="flex items-center px-4 py-2 text-sm text-slate-700 hover:bg-slate-100/50 transition-colors duration-200">
                                <i class="fas fa-users mr-3 text-slate-500"></i>
                                Daftar User
                            </a>
                            <a href="{{ route('admin.threshold.index') }}" class="flex items-center px-4 py-2 text-sm text-slate-700 hover:bg-slate-100/50 transition-colors duration-200">
                                <i class="fas fa-sliders-h mr-3 text-slate-500"></i>
                                Threshold
                            </a>
                            <a href="{{ route('admin.data-error') }}" class="flex items-center px-4 py-2 text-sm text-slate-700 hover:bg-slate-100/50 transition-colors duration-200">
                                <i class="fas fa-exclamation-triangle mr-3 text-slate-500"></i>
                                Data Error
                            </a>
                         @endif
                            </div>
                            <hr class="my-2 border-slate-200">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors duration-200">
                                    <i class="fas fa-sign-out-alt mr-3"></i>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Toast Notification -->
    <div id="toast-container" class="fixed top-20 right-4 z-50 space-y-2"></div>

    <!-- Main Content -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="glass border-t border-slate-200/50 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col sm:flex-row justify-between items-center">
                <div class="flex items-center space-x-2 text-sm text-slate-600">
                    <i class="fas fa-copyright"></i>
                    <span>2025 SiMoPanel Desa Kesongo.</span>
                </div>
                <div class="flex items-center space-x-4 mt-4 sm:mt-0">
                    <span class="flex items-center text-sm text-slate-600">
                        <span class="w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse"></span>
                        Sistem Online
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Clock function
        function updateClock() {
            const now = new Date();
            const clockElement = document.getElementById('clock');
            const dateElement = document.getElementById('date');
            
            if (clockElement && dateElement) {
                // Format manual untuk memastikan menggunakan titik dua
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                clockElement.textContent = `${hours}:${minutes}:${seconds}`;
                
                dateElement.textContent = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }
        }

        function toggleUserMenu() {
            const menu = document.getElementById('userMenu');
            menu.classList.toggle('hidden');
        }

        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('userMenu');
            const button = event.target.closest('button');
            
            if (!button || !button.onclick) {
                menu.classList.add('hidden');
            }
        });

        // Toast notification function
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `glass rounded-xl p-4 shadow-lg border border-slate-200/50 transform transition-all duration-300 translate-x-full`;
            
            const iconMap = {
                success: 'fas fa-check-circle text-green-500',
                error: 'fas fa-exclamation-circle text-red-500',
                warning: 'fas fa-exclamation-triangle text-yellow-500',
                info: 'fas fa-info-circle text-blue-500'
            };

            toast.innerHTML = `
                <div class="flex items-center space-x-3">
                    <i class="${iconMap[type]}"></i>
                    <span class="text-sm font-medium text-slate-800">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-slate-400 hover:text-slate-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;

            document.getElementById('toast-container').appendChild(toast);
            
            // Animate in
            setTimeout(() => toast.classList.remove('translate-x-full'), 100);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        // Initialize
        setInterval(updateClock, 1000);
        updateClock();
    </script>

    @stack('scripts')
</body>
</html>