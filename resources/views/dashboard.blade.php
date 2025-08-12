<x-app-layout>
    <!-- Page Header -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Improved Success Notification Banner -->
        @if (session('success'))
        <div id="successBanner" class="mb-6 notification-banner success-banner">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-white text-sm"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-green-800">
                            Berhasil!
                        </p>
                        <p class="text-sm text-green-700">
                            {{ session('success') }}
                        </p>
                    </div>
                </div>
                <button onclick="closeBanner('successBanner')" class="flex-shrink-0 ml-4 text-green-600 hover:text-green-800 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
            <div class="progress-line"></div>
        </div>
        @endif

        <!-- Improved Error Notification Banner -->
        @if (session('error'))
        <div id="errorBanner" class="mb-6 notification-banner error-banner">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-red-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-red-800">
                            Terjadi Kesalahan!
                        </p>
                        <p class="text-sm text-red-700">
                            {{ session('error') }}
                        </p>
                    </div>
                </div>
                <button onclick="closeBanner('errorBanner')" class="flex-shrink-0 ml-4 text-red-600 hover:text-red-800 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
            <div class="progress-line error-progress"></div>
        </div>
        @endif

        <!-- Improved Warning Notification Banner -->
        @if (session('warning'))
        <div id="warningBanner" class="mb-6 notification-banner warning-banner">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-yellow-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation text-white text-sm"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-yellow-800">
                            Peringatan!
                        </p>
                        <p class="text-sm text-yellow-700">
                            {{ session('warning') }}
                        </p>
                    </div>
                </div>
                <button onclick="closeBanner('warningBanner')" class="flex-shrink-0 ml-4 text-yellow-600 hover:text-yellow-800 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
            <div class="progress-line warning-progress"></div>
        </div>
        @endif

        <div class="glass rounded-2xl p-6 mb-8 border border-slate-200/50">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                <div>
                    <h2 class="text-3xl font-bold text-slate-800 mb-2">Sistem Monitoring Panel Surya Desa Kesongo</h2>
                    <p class="text-slate-600">Pemantauan real-time kinerja panel surya dan kondisi lingkungan 
                      untuk optimalisasi energi terbarukan</p>
                </div>
                <div class="flex items-center space-x-4 mt-4 sm:mt-0">
                    <!-- Status Indicator -->
                    <div class="flex items-center space-x-2 px-4 py-2 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                        <span>Online</span>
                    </div>
                    <!-- Last Update -->
                    <div class="text-sm text-slate-500">
                        <i class="fas fa-clock mr-1"></i>
                        Last update: <span id="lastUpdate">--</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Dashboard Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
            <!-- Solar Panel 1 -->
            <a href="{{ route('panel.show', ['id' => 1]) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-blue-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center status-online">
                                <i class="fas fa-solar-panel text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Pemantauan Input Panel 1</h3>
                                <p class="text-xs text-slate-500">Pemantauan aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1 text-xs text-slate-500">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <!-- Tegangan -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Tegangan</span>
                                <span class="text-lg font-bold" id="tegangan1">-- V</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 V</span>
                                <span>150 V</span>
                            </div>
                        </div>
                        
                        <!-- Arus -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Arus</span>
                                <span class="text-lg font-bold" id="arus1">-- A</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-red-500 to-red-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 A</span>
                                <span>100 A</span>
                            </div>
                        </div>

                        <!-- Daya -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Daya</span>
                                <span class="text-lg font-bold" id="daya1">-- W</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-green-500 to-green-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 W</span>
                                <span>15000 W</span>
                            </div>
                        </div>
                    </div>
                </div>
            </a>

            <!-- Solar Panel 2 -->
            <a href="{{ route('panel.show', ['id' => 2]) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-blue-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center status-online">
                                <i class="fas fa-solar-panel text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Pemantauan Input Panel 2</h3>
                                <p class="text-xs text-slate-500">Pemantauan aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1 text-xs text-slate-500">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <!-- Tegangan -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Tegangan</span>
                                <span class="text-lg font-bold" id="tegangan2">-- V</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 V</span>
                                <span>150 V</span>
                            </div>
                        </div>
                        
                        <!-- Arus -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Arus</span>
                                <span class="text-lg font-bold" id="arus2">-- A</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-red-500 to-red-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 A</span>
                                <span>100 A</span>
                            </div>
                        </div>

                        <!-- Daya -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Daya</span>
                                <span class="text-lg font-bold" id="daya2">-- W</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-green-500 to-green-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 W</span>
                                <span>15000 W</span>
                            </div>
                        </div>
                    </div>
                </div>
            </a>

            <!-- Solar Panel 3 -->
            <a href="{{ route('panel.show', ['id' => 3]) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-blue-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center status-online">
                                <i class="fas fa-solar-panel text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Pemantauan Input Panel 3</h3>
                                <p class="text-xs text-slate-500">Pemantauan aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1 text-xs text-slate-500">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <!-- Tegangan -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Tegangan</span>
                                <span class="text-lg font-bold" id="tegangan3">-- V</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 V</span>
                                <span>150 V</span>
                            </div>
                        </div>
                        
                        <!-- Arus -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Arus</span>
                                <span class="text-lg font-bold" id="arus3">-- A</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-red-500 to-red-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 A</span>
                                <span>100 A</span>
                            </div>
                        </div>

                        <!-- Daya -->
                        <div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-slate-600">Daya</span>
                                <span class="text-lg font-bold" id="daya3">-- W</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden mt-2">
                                <div class="bg-gradient-to-r from-green-500 to-green-600 h-full rounded-full transition-all duration-500 ease-in-out" style="width: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 mt-1">
                                <span>0 W</span>
                                <span>15000 W</span>
                            </div>
                        </div>
                    </div>
                </div>
            </a>

            <!-- Environmental Parameters -->
            <a href="{{ route('parameter.show', ['type' => 'temperature']) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-orange-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-red-500 rounded-xl flex items-center justify-center animate-float">
                                <i class="fas fa-temperature-half text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Suhu Lingkungan</h3>
                                <p class="text-xs text-slate-500">Sensor aktif</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center py-4">
                        <div class="text-4xl font-bold text-orange-600 mb-2" id="suhu">--°C</div>
                        <div class="text-sm text-slate-600">Pemantauan suhu</div>
                    </div>
                </div>
            </a>

            <a href="{{ route('parameter.show', ['type' => 'light_intensity']) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-yellow-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-yellow-400 to-orange-500 rounded-xl flex items-center justify-center animate-pulse-slow">
                                <i class="fas fa-sun text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Intensitas Cahaya</h3>
                                <p class="text-xs text-slate-500">Sensor cahaya</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center py-4">
                        <div class="text-4xl font-bold text-yellow-600 mb-2" id="cahaya">-- Lux</div>
                        <div class="text-sm text-slate-600">Pemantauan cahaya</div>
                    </div>
                </div>
            </a>

            <a href="{{ route('parameter.show', ['type' => 'wind_speed']) }}" class="group block transform transition-all duration-300 hover:scale-105">
                <div class="glass rounded-2xl p-6 border border-slate-200/50 hover:border-cyan-300/50 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-cyan-500 to-blue-500 rounded-xl flex items-center justify-center">
                                <i class="fas fa-wind text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-800">Kecepatan Angin</h3>
                                <p class="text-xs text-slate-500">Sensor angin</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center py-4">
                        <div class="text-4xl font-bold text-cyan-600 mb-2" id="angin">-- m/s</div>
                        <div class="text-sm text-slate-600">Pemantauan angin</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Improved Toast Notification Container -->
    <div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-3 max-w-sm">
        <!-- Toast notifications will be dynamically inserted here -->
    </div>

    <style>
        /* Enhanced glass effect */
        .glass {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        /* Notification Banner Styles */
        .notification-banner {
            position: relative;
            padding: 16px 20px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            animation: slideInDown 0.5s ease-out;
            overflow: hidden;
        }

        .success-banner {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.05) 100%);
            border-left: 4px solid #22c55e;
        }

        .error-banner {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.05) 100%);
            border-left: 4px solid #ef4444;
        }

        .warning-banner {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(217, 119, 6, 0.05) 100%);
            border-left: 4px solid #f59e0b;
        }

        /* Progress Line Animation */
        .progress-line {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, #22c55e, #16a34a);
            border-radius: 0 0 12px 12px;
            animation: progressShrink 5s linear forwards;
        }

        .error-progress {
            background: linear-gradient(90deg, #ef4444, #dc2626);
        }

        .warning-progress {
            background: linear-gradient(90deg, #f59e0b, #d97706);
        }

        /* Toast Notification Styles */
        .toast-notification {
            position: relative;
            padding: 12px 16px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            animation: slideInRight 0.3s ease-out;
            max-width: 384px;
            min-width: 300px;
        }

        .toast-success {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.95) 0%, rgba(22, 163, 74, 0.9) 100%);
            color: white;
        }

        .toast-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.95) 0%, rgba(220, 38, 38, 0.9) 100%);
            color: white;
        }

        .toast-warning {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.95) 0%, rgba(217, 119, 6, 0.9) 100%);
            color: white;
        }

        .toast-info {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.95) 0%, rgba(37, 99, 235, 0.9) 100%);
            color: white;
        }

        /* Animations */
        @keyframes slideInDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        @keyframes slideOutUp {
            from {
                transform: translateY(0);
                opacity: 1;
            }
            to {
                transform: translateY(-100%);
                opacity: 0;
            }
        }

        @keyframes progressShrink {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        @keyframes progressFill {
            from {
                width: 0%;
            }
            to {
                width: var(--progress-width);
            }
        }

        /* Panel card hover effect */
        .group:hover .glass {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        /* Progress bar container styling */
        .progress-container {
            position: relative;
            overflow: hidden;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.2);
        }

        /* Progress bar animation */
        .progress-bar {
            transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 9999px;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        /* Shimmer effect untuk progress bars */
        .progress-bar::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent
            );
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% {
                left: -100%;
            }
            100% {
                left: 100%;
            }
        }

        /* Status indicators */
        .status-online {
            position: relative;
        }

        .status-online::after {
            content: '';
            position: absolute;
            top: -2px;
            right: -2px;
            width: 8px;
            height: 8px;
            background: #10b981;
            border: 2px solid white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        /* Float animation */
        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-5px);
            }
        }

        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        /* Pulse slow animation */
        @keyframes pulse-slow {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        .animate-pulse-slow {
            animation: pulse-slow 3s ease-in-out infinite;
        }

        /* Power progress bar specific styling */
        .power-progress {
            background: linear-gradient(90deg, #10b981, #059669);
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.3);
        }

        /* Voltage progress bar specific styling */
        .voltage-progress {
            background: linear-gradient(90deg, #3b82f6, #2563eb);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.3);
        }

        /* Current progress bar specific styling */
        .current-progress {
            background: linear-gradient(90deg, #ef4444, #dc2626);
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.3);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .glass {
                padding: 1rem;
            }
            
            .progress-container {
                height: 8px;
            }

            .toast-notification {
                min-width: 280px;
                max-width: 320px;
            }

            .notification-banner {
                padding: 12px 16px;
            }
        }

        /* Fade out animation classes */
        .fade-out-up {
            animation: slideOutUp 0.3s ease-in forwards;
        }

        .fade-out-right {
            animation: slideOutRight 0.3s ease-in forwards;
        }
    </style>

    {{-- JavaScript untuk Dashboard --}}
    @push('scripts')
        <script>
            window.thresholds = @json($thresholds ?? []);
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script>
            // Enhanced Notification System - Compatible with existing dashboard.js
            class NotificationManager {
                constructor() {
                    this.toastContainer = document.getElementById('toastContainer');
                    this.toastCounter = 0;
                    // Keep compatibility with existing toast system
                    this.toastQueue = [];
                    this.isToastShowing = false;
                }

                // New modern toast system
                showToast(message, type = 'info', duration = 5000) {
                    const toastId = `toast-${this.toastCounter++}`;
                    const icons = {
                        success: 'fas fa-check-circle',
                        error: 'fas fa-exclamation-triangle',
                        warning: 'fas fa-exclamation',
                        info: 'fas fa-info-circle',
                        // Compatibility with old system
                        danger: 'fas fa-exclamation-triangle'
                    };

                    // Map old types to new types
                    if (type === 'danger') type = 'error';

                    const toast = document.createElement('div');
                    toast.id = toastId;
                    toast.className = `toast-notification toast-${type}`;
                    toast.innerHTML = `
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="flex-shrink-0">
                                    <i class="${icons[type]} text-lg"></i>
                                </div>
                                <p class="text-sm font-medium flex-1">${message}</p>
                            </div>
                            <button onclick="notificationManager.removeToast('${toastId}')" 
                                    class="flex-shrink-0 ml-4 hover:opacity-70 transition-opacity">
                                <i class="fas fa-times text-sm"></i>
                            </button>
                        </div>
                    `;

                    this.toastContainer.appendChild(toast);

                    // Auto remove after duration
                    if (duration > 0) {
                        setTimeout(() => {
                            this.removeToast(toastId);
                        }, duration);
                    }

                    return toastId;
                }

                // Legacy toast function for compatibility with dashboard.js
                showLegacyToast(message, type = "danger") {
                    this.toastQueue.push({ message, type });
                    if (!this.isToastShowing) {
                        this.displayNextToast();
                    }
                }

                displayNextToast() {
                    if (this.toastQueue.length === 0) {
                        this.isToastShowing = false;
                        return;
                    }

                    this.isToastShowing = true;
                    const { message, type } = this.toastQueue.shift();

                    // Use new toast system instead of old flowbite toast
                    const mappedType = type === 'danger' ? 'error' : type === 'warning' ? 'warning' : 'success';
                    this.showToast(message, mappedType, 4000);

                    // Continue with queue after delay
                    setTimeout(() => {
                        this.isToastShowing = false;
                        if (this.toastQueue.length > 0) {
                            this.displayNextToast();
                        }
                    }, 300);
                }

                // Remove toast notification
                removeToast(toastId) {
                    const toast = document.getElementById(toastId);
                    if (toast) {
                        toast.classList.add('fade-out-right');
                        setTimeout(() => {
                            if (toast.parentNode) {
                                toast.parentNode.removeChild(toast);
                            }
                        }, 300);
                    }
                }

                // Convenience methods
                showSuccess(message, duration = 5000) {
                    return this.showToast(message, 'success', duration);
                }

                showError(message, duration = 7000) {
                    return this.showToast(message, 'error', duration);
                }

                showWarning(message, duration = 6000) {
                    return this.showToast(message, 'warning', duration);
                }

                showInfo(message, duration = 5000) {
                    return this.showToast(message, 'info', duration);
                }
            }

            // Initialize notification manager
            const notificationManager = new NotificationManager();

            // Replace global showToast function for compatibility with dashboard.js
            window.showToast = function(message, type = "danger") {
                notificationManager.showLegacyToast(message, type);
            };

            // Dashboard.js variables and functions integration
            const thresholds = window.thresholds || {
                tegangan: {},
                arus: {},
                suhu: {},
                cahaya: {},
                angin: {},
            };

            let lastWarnings = {};

            // Enhanced threshold checking with better notifications
            function getThresholdKey(id, type) {
                if (type === "tegangan") {
                    if (id === "tegangan1") return "voltage1";
                    if (id === "tegangan2") return "voltage2";
                    if (id === "tegangan3") return "voltage3";
                } else if (type === "arus") {
                    if (id === "arus1") return "current1";
                    if (id === "arus2") return "current2";
                    if (id === "arus3") return "current3";
                } else if (type === "daya") {
                    if (id === "daya1") return "power1";
                    if (id === "daya2") return "power2";
                    if (id === "daya3") return "power3";
                } else if (type === "suhu") {
                    return "temperature";
                } else if (type === "cahaya") {
                    return "light_intensity";
                } else if (type === "angin") {
                    return "wind_speed";
                }
                return null;
            }

            function updateProgressBar(panelNum, type, value) {
                console.log(`=== UPDATE PROGRESS BAR ===`);
                console.log(`Panel: ${panelNum}, Type: ${type}, Value: ${value}`);

                let panelCard = null;
                const selectors = [
                    `a[href*="panel.show"][href*="id=${panelNum}"]`,
                    `a[href="${window.location.origin}/panel/${panelNum}"]`,
                    `a[href*="${panelNum}"]`,
                ];

                for (let selector of selectors) {
                    try {
                        panelCard = document.querySelector(selector);
                        if (panelCard) {
                            console.log(`✅ Found panel card using selector: ${selector}`);
                            break;
                        }
                    } catch (e) {
                        console.log(`❌ Selector error: ${selector} - ${e.message}`);
                    }
                }

                if (!panelCard) {
                    const allLinks = document.querySelectorAll("a");
                    for (let link of allLinks) {
                        const panelText = link.querySelector("h3");
                        if (panelText && panelText.textContent.trim() === `Panel ${panelNum}`) {
                            panelCard = link;
                            break;
                        }
                    }
                }

                if (!panelCard) {
                    console.error(`❌ Panel card not found for panel ${panelNum}`);
                    return;
                }

                let targetProgressBar = null;
                let progress = 0;

                if (type === "tegangan") {
                    targetProgressBar = panelCard.querySelector(".bg-gradient-to-r.from-blue-500.to-blue-600");
                    const maxVoltage = 150;
                    progress = Math.min(100, Math.max(0, (value / maxVoltage) * 100));
                } else if (type === "arus") {
                    targetProgressBar = panelCard.querySelector(".bg-gradient-to-r.from-red-500.to-red-600");
                    const maxCurrent = 100;
                    progress = Math.min(100, Math.max(0, (value / maxCurrent) * 100));
                } else if (type === "daya") {
                    targetProgressBar = panelCard.querySelector(".bg-gradient-to-r.from-green-500.to-green-600");
                    const maxPower = 15000;
                    progress = Math.min(100, Math.max(0, (value / maxPower) * 100));
                }

                if (targetProgressBar) {
                    targetProgressBar.style.width = progress + "%";
                    targetProgressBar.style.transition = "width 0.5s ease-in-out";
                    console.log(`✅ Updated ${type} progress bar for panel ${panelNum}: ${progress}%`);
                }
            }

            function calculatePower(voltage, current) {
                if (voltage && current && !isNaN(voltage) && !isNaN(current)) {
                    return (parseFloat(voltage) * parseFloat(current)).toFixed(2);
                }
                return 0;
            }

            function updateStatus(id, value, type) {
                const el = document.getElementById(id);
                if (!el) {
                    console.warn(`Element with id ${id} not found`);
                    return;
                }

                // Update nilai
                if (type === "tegangan") {
                    el.textContent = value + " V";
                } else if (type === "arus") {
                    el.textContent = value + " A";
                } else if (type === "daya") {
                    el.textContent = value + " W";
                } else if (type === "suhu") {
                    el.textContent = value + "°C";
                } else if (type === "cahaya") {
                    el.textContent = value + " Lux";
                } else if (type === "angin") {
                    el.textContent = value + " m/s";
                }

                el.classList.remove("text-green-500", "text-yellow-500", "text-red-500");

                const thresholdKey = getThresholdKey(id, type);
                const limit = thresholds[thresholdKey];

                let status = "baik";

                if (limit && typeof limit === "object") {
                    if (limit.min !== undefined && value < limit.min) {
                        status = "bahaya";
                    } else if (limit.max !== undefined && value > limit.max) {
                        status = "bahaya";
                    } else {
                        status = "baik";
                    }
                } else {
                    status = "baik";
                }

                if (status === "baik") el.classList.add("text-green-500");
                else el.classList.add("text-red-500");

                // Update progress bar
                if (type === "tegangan" || type === "arus" || type === "daya") {
                    const match = id.match(/(\d+)$/);
                    if (match) {
                        const panelNum = match[1];
                        setTimeout(() => {
                            updateProgressBar(panelNum, type, value);
                        }, 100);
                    }
                }

                // Enhanced notifications
                if (lastWarnings[id] !== status) {
                    if (status === "bahaya") {
                        const panelMatch = id.match(/(\d+)$/);
                        const panelNum = panelMatch ? panelMatch[1] : '';
                        const typeText = type === 'tegangan' ? 'Tegangan' : 
                                        type === 'arus' ? 'Arus' : 
                                        type === 'daya' ? 'Daya' : 
                                        type === 'suhu' ? 'Suhu' : 
                                        type === 'cahaya' ? 'Intensitas Cahaya' : 
                                        type === 'angin' ? 'Kecepatan Angin' : type;
                        
                        const message = panelNum ? 
                            `Panel ${panelNum}: ${typeText} melewati batas! (${value}${type === 'tegangan' ? 'V' : type === 'arus' ? 'A' : type === 'daya' ? 'W' : type === 'suhu' ? '°C' : type === 'cahaya' ? ' Lux' : ' m/s'})` :
                            `${typeText} melewati batas! (${value}${type === 'tegangan' ? 'V' : type === 'arus' ? 'A' : type === 'daya' ? 'W' : type === 'suhu' ? '°C' : type === 'cahaya' ? ' Lux' : ' m/s'})`;
                        
                        notificationManager.showError(message);
                    }
                    lastWarnings[id] = status;
                }
            }

            function updatePanelData(panelNum, voltage, current) {
                updateStatus(`tegangan${panelNum}`, voltage, "tegangan");
                updateStatus(`arus${panelNum}`, current, "arus");
                const power = calculatePower(voltage, current);
                updateStatus(`daya${panelNum}`, power, "daya");
                console.log(`Panel ${panelNum} - V: ${voltage}V, I: ${current}A, P: ${power}W`);
            }

            async function fetchData() {
                if (Object.keys(lastWarnings).length === 0) {
                    lastWarnings = {};
                }
                try {
                    const response = await fetch("/api/solar-readings/latest");
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    const data = await response.json();

                    updatePanelData(1, data.voltage1, data.current1);
                    updatePanelData(2, data.voltage2, data.current2);
                    updatePanelData(3, data.voltage3, data.current3);

                    updateStatus("suhu", data.temperature, "suhu");
                    updateStatus("cahaya", data.light_intensity, "cahaya");
                    updateStatus("angin", data.wind_speed, "angin");

                    console.log("Data updated successfully", data);
                    
                    // Show success notification occasionally
                    if (Math.random() > 0.97) { // 3% chance
                        notificationManager.showSuccess('Data sensor berhasil diperbarui');
                    }

                    const lastUpdateEl = document.getElementById("lastUpdate");
                    if (lastUpdateEl) {
                        lastUpdateEl.textContent = new Date().toLocaleTimeString("id-ID");
                    }
                } catch (error) {
                    console.error("Gagal fetch data monitoring:", error);
                    
                }
            }

            // Function to close banner notifications
            function closeBanner(bannerId) {
                const banner = document.getElementById(bannerId);
                if (banner) {
                    banner.classList.add('fade-out-up');
                    setTimeout(() => {
                        if (banner.parentNode) {
                            banner.parentNode.removeChild(banner);
                        }
                    }, 300);
                }
            }

            // Auto-hide banner notifications
            function setupBannerAutoHide() {
                const banners = document.querySelectorAll('.notification-banner');
                banners.forEach(banner => {
                    setTimeout(() => {
                        if (banner && banner.parentNode) {
                            closeBanner(banner.id);
                        }
                    }, 5000);
                });
            }

            // Connection status monitoring
            function checkConnectionStatus() {
                const isOnline = navigator.onLine;
                
                if (!isOnline) {
                    notificationManager.showError('Koneksi internet terputus. Data mungkin tidak terupdate.', 0);
                } else {
                    // Remove offline notifications when back online
                    const errorToasts = document.querySelectorAll('.toast-error');
                    errorToasts.forEach(toast => {
                        if (toast.textContent.includes('Koneksi internet terputus')) {
                            notificationManager.removeToast(toast.id);
                        }
                    });
                }
            }

            // Additional UI enhancements
            function setupCardAnimations() {
                document.querySelectorAll('.group').forEach(card => {
                    card.addEventListener('mouseenter', function() {
                        this.style.transform = 'scale(1.02) translateY(-4px)';
                    });
                    
                    card.addEventListener('mouseleave', function() {
                        this.style.transform = 'scale(1) translateY(0)';
                    });
                });
            }

            function addRippleEffect() {
                document.querySelectorAll('button').forEach(button => {
                    button.addEventListener('click', function(e) {
                        const ripple = document.createElement('div');
                        ripple.classList.add('absolute', 'bg-white', 'bg-opacity-25', 'rounded-full', 'animate-ping');
                        ripple.style.width = ripple.style.height = '20px';
                        ripple.style.left = (e.clientX - this.offsetLeft - 10) + 'px';
                        ripple.style.top = (e.clientY - this.offsetTop - 10) + 'px';
                        
                        this.style.position = 'relative';
                        this.appendChild(ripple);
                        
                        setTimeout(() => {
                            ripple.remove();
                        }, 600);
                    });
                });
            }

            // Initialize when DOM is loaded
            document.addEventListener('DOMContentLoaded', function() {
                console.log("Enhanced Dashboard with notifications loaded");
                console.log("Available thresholds:", thresholds);

                setupCardAnimations();
                addRippleEffect();
                setupBannerAutoHide();
                checkConnectionStatus();

                // Listen for online/offline events
                window.addEventListener('online', checkConnectionStatus);
                window.addEventListener('offline', checkConnectionStatus);

                // Global functions for compatibility
                window.showNotification = function(message, type = 'info', duration = 5000) {
                    return notificationManager.showToast(message, type, duration);
                };

                window.handleDataUpdate = function(status, message) {
                    switch(status) {
                        case 'success':
                            notificationManager.showSuccess(message || 'Data berhasil diperbarui');
                            break;
                        case 'error':
                            notificationManager.showError(message || 'Gagal memperbarui data');
                            break;
                        case 'warning':
                            notificationManager.showWarning(message || 'Peringatan sistem');
                            break;
                        default:
                            notificationManager.showInfo(message || 'Informasi sistem');
                    }
                };

                // Initial data fetch with delay
                setTimeout(() => {
                    fetchData();
                }, 1000);
            });

            // Set interval for data updates (15 minutes)
            setInterval(fetchData, 60000);

            // Export for global access
            window.notificationManager = notificationManager;
        </script>
    @endpush
</x-app-layout>