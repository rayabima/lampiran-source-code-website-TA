<x-app-layout>
    {{-- Include Vite assets --}}
    @vite(['resources/css/parameter-monitor.css', 'resources/js/parameter-monitor.js'])
    
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl md:text-3xl font-bold mb-6 text-gray-800">{{ $title }}</h1>
        
        <!-- Enhanced Form Filter -->
        <form method="GET" id="filter-form" action="{{ url()->current() }}" class="mb-6">
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <!-- Start Date -->
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" id="start_date" name="start_date" 
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               value="{{ request('start_date') }}"
                               max="{{ now()->format('Y-m-d') }}">
                    </div>
                    
                    <!-- End Date -->
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Akhir</label>
                        <input type="date" id="end_date" name="end_date" 
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               value="{{ request('end_date') }}"
                               max="{{ now()->format('Y-m-d') }}">
                    </div>
                    
                    <!-- Quick Filter Buttons -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Filter Cepat</label>
                        <div class="flex flex-wrap gap-1">
                            <button type="button" class="quick-filter px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded" data-days="0">Hari ini</button>
                            <button type="button" class="quick-filter px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded" data-days="1">Kemarin</button>
                            <button type="button" class="quick-filter px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded" data-days="7">7 Hari</button>
                            <button type="button" class="quick-filter px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded" data-days="30">30 Hari</button>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200 ease-in-out text-sm">
                            Tampilkan Data
                        </button>
                        <div class="flex gap-2">
                            <button type="button" id="reset-filter" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 rounded text-xs">
                                Reset
                            </button>
                            <a href="{{ route('parameters.export', ['type' => $type, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}"
                               class="flex-1 inline-block text-center bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs">
                                Export
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Range Info -->
                @if(request('start_date') && request('end_date'))
                <div class="mt-3 p-2 bg-blue-50 rounded text-sm text-blue-700">
                    <strong>Info:</strong> 
                    Menampilkan data untuk periode {{ \Carbon\Carbon::parse(request('start_date'))->format('d M Y') }} - {{ \Carbon\Carbon::parse(request('end_date'))->format('d M Y') }}
                </div>
                @endif
            </div>
        </form>

        <!-- Enhanced Status Indicator -->
        <div id="status-indicator" class="mb-4 p-3 rounded-lg border {{ request('start_date') && request('end_date') ? 'bg-blue-50 border-blue-200' : 'bg-green-50 border-green-200' }}">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div id="status-icon" class="w-3 h-3 rounded-full mr-2 {{ request('start_date') && request('end_date') ? 'bg-blue-500' : 'bg-green-500 animate-pulse' }}"></div>
                    <span id="status-text" class="text-sm font-medium">
                        {{ request('start_date') && request('end_date') ? 'Mode Filter: Data berdasarkan rentang tanggal' : 'Mode Realtime: Data terupdate otomatis setiap 1 menit' }}
                    </span>
                </div>
                <div class="text-xs text-gray-500" id="realtime-status">
                    {{ request('start_date') && request('end_date') ? 'Gauge tetap update realtime' : 'Update otomatis aktif' }}
                </div>
            </div>
        </div>

        <!-- Enhanced Gauge Container -->
        <div class="bg-white p-4 rounded-lg shadow-md mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                {{ $title }} ({{ $unit }})
                <span id="gauge-mode" class="text-sm text-gray-500 block">
                    {{ request('start_date') && request('end_date') ? '(Tetap Update Realtime)' : '(Update Realtime)' }}
                </span>
            </h2>
            <div class="flex justify-center">
                <div id="gauge-container" class="w-full max-w-md relative">
                    <canvas id="gaugeChart" width="300" height="200"></canvas>
                    <div id="gauge-value" class="absolute inset-0 flex items-center justify-center">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-800" id="current-value">0</div>
                            <div class="text-sm text-gray-600">{{ $unit }}</div>
                            <div class="text-xs text-gray-500 mt-1" id="gauge-last-update">Loading...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Enhanced Statistics Cards -->
        <div id="stats-container" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8 {{ request('start_date') && request('end_date') ? '' : 'hidden' }}">
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-blue-500">
                <div class="text-sm text-gray-600">Rata-rata</div>
                <div class="text-2xl font-bold text-blue-600" id="stat-average">0</div>
                <div class="text-xs text-gray-500 mt-1">Nilai rata-rata</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-green-500">
                <div class="text-sm text-gray-600">Maksimum</div>
                <div class="text-2xl font-bold text-green-600" id="stat-max">0</div>
                <div class="text-xs text-gray-500 mt-1">Nilai tertinggi</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-orange-500">
                <div class="text-sm text-gray-600">Minimum</div>
                <div class="text-2xl font-bold text-orange-600" id="stat-min">0</div>
                <div class="text-xs text-gray-500 mt-1">Nilai terendah</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-purple-500">
                <div class="text-sm text-gray-600">Total Data</div>
                <div class="text-2xl font-bold text-purple-600" id="stat-count">0</div>
                <div class="text-xs text-gray-500 mt-1">Data points</div>
            </div>
        </div>
        
        <!-- Enhanced Chart Container -->
        <div class="bg-white p-4 rounded-lg shadow-md mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                Grafik {{ $title }} ({{ $unit }})
                <span id="chart-mode" class="text-sm text-gray-500 block">
                    @if(request('start_date') && request('end_date'))
                        (Mode Filter - Data berdasarkan rentang tanggal)
                    @else
                        (Realtime - Hari ini, 06:00-18:00)
                    @endif
                </span>
            </h2>
            <div class="chart-container" style="position: relative; height: 40vh; min-height: 300px;">
                <canvas id="parameterChart"></canvas>
            </div>
        </div>

        <!-- Enhanced Data Table -->
        <div class="table-container">
            <div class="table-header">
                <h3>
                    Data {{ $title }}
                    <span id="table-mode" class="text-sm opacity-90 block">
                        @if(request('start_date') && request('end_date'))
                            Mode Filter - Data berdasarkan rentang tanggal
                        @else
                            Mode Realtime - Data per jam hari ini
                        @endif
                    </span>
                </h3>
                <p class="text-sm opacity-90">
                    Klik pada baris untuk melihat detail data (jika tersedia)
                </p>
            </div>
            
            <div class="table-responsive">
                <table id="expandableDataTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;"></th>
                            <th>Waktu</th>
                            <th>Nilai ({{ $unit }})</th>
                            <th>Min/Max</th>
                            <th>Info</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Data akan dimuat via JavaScript -->
                    </tbody>
                </table>
            </div>
            
            <div id="loadingIndicator" class="loading-container" style="display: none;">
                <div class="loading-spinner"></div>
                <p>Memuat data...</p>
            </div>
        </div>
    </div>

    {{-- Initialize Parameter Monitor --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Configuration for Parameter Monitor
            const config = {
                parameterType: '{{ $type }}',
                title: '{{ $title }}',
                unit: '{{ $unit }}',
                isFilterActive: {{ request('start_date') && request('end_date') ? 'true' : 'false' }},
                filterParams: {
                    start_date: '{{ request('start_date') }}',
                    end_date: '{{ request('end_date') }}'
                },
                routes: {
                    fetch: '{{ route('parameters.fetch') }}',
                    export: '{{ route('parameters.export', ['type' => $type]) }}'
                }
            };
            
            // Initialize Parameter Monitor
            new ParameterMonitor(config);
        });
    </script>
</x-app-layout>