<x-app-layout>
    @vite(['resources/css/panel-monitor.css', 'resources/js/panel-monitor.js'])
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl md:text-3xl font-bold mb-6 text-gray-800">{{ $title }}</h1>
        
        <!-- Enhanced Form Filter -->
        <form method="GET" id="filter-form" action="{{ route('panel.show', ['id' => $panelId]) }}" class="mb-6">
            <div class="bg-white p-4 rounded-lg shadow-md">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <!-- Start Date -->
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" id="start_date" name="start_date" 
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               value="{{ $filterStartDate }}"
                               max="{{ now()->format('Y-m-d') }}">
                    </div>
                    
                    <!-- End Date -->
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Akhir</label>
                        <input type="date" id="end_date" name="end_date" 
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               value="{{ $filterEndDate }}"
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
                            <a href="{{ route('panel.export', ['id' => $panelId, 'start_date' => $filterStartDate, 'end_date' => $filterEndDate]) }}"
                               class="flex-1 inline-block text-center bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs">
                                Export
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Range Info -->
                @if($hasFilter)
                <div class="mt-3 p-2 bg-blue-50 rounded text-sm text-blue-700">
                    <strong>Info:</strong> 
                    @switch($rangeType)
                        @case('single_day')
                            Menampilkan data per jam untuk tanggal {{ Carbon\Carbon::parse($filterStartDate)->format('d M Y') }}
                            @break
                        @case('weekly')
                            Menampilkan rata-rata harian untuk periode {{ Carbon\Carbon::parse($filterStartDate)->format('d M') }} - {{ Carbon\Carbon::parse($filterEndDate)->format('d M Y') }}
                            @break
                        @case('monthly')
                            Menampilkan rata-rata mingguan untuk periode {{ Carbon\Carbon::parse($filterStartDate)->format('d M') }} - {{ Carbon\Carbon::parse($filterEndDate)->format('d M Y') }}
                            @break
                        @case('yearly')
                        @case('multi_year')
                            Menampilkan rata-rata bulanan untuk periode {{ Carbon\Carbon::parse($filterStartDate)->format('M Y') }} - {{ Carbon\Carbon::parse($filterEndDate)->format('M Y') }}
                            @break
                    @endswitch
                </div>
                @endif
            </div>
        </form>

        <!-- Enhanced Status Indicator -->
        <div id="status-indicator" class="mb-4 p-3 rounded-lg border {{ $hasFilter ? 'bg-blue-50 border-blue-200' : 'bg-green-50 border-green-200' }}">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div id="status-icon" class="w-3 h-3 rounded-full mr-2 {{ $hasFilter ? 'bg-blue-500' : 'bg-green-500 animate-pulse' }}"></div>
                    <span id="status-text" class="text-sm font-medium">
                        {{ $filterModeLabel ?? ($hasFilter ? 'Mode Filter: Data berdasarkan rentang tanggal' : 'Mode Realtime: Data terupdate otomatis setiap 1 menit') }}
                    </span>
                </div>
                @if($hasFilter)
                <div class="text-xs text-gray-500">
                    Total: {{ count($data) }} data points
                </div>
                @else
                <div class="text-xs text-gray-500" id="realtime-status">
                    Gauge tetap update realtime
                </div>
                @endif
            </div>
        </div>

        <!-- Error Messages -->
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-4">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Gauge Container untuk Tegangan, Arus, dan Daya -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Gauge Tegangan -->
            <div class="bg-white p-4 rounded-lg shadow-md">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                    Tegangan ({{ $voltageUnit }})
                    <span id="voltage-gauge-mode" class="text-sm text-gray-500 block">
                        {{ $hasFilter ? '(Mode Filter - Rata-rata)' : '(Update Realtime)' }}
                    </span>
                </h2>
                <div class="flex justify-center">
                    <div id="voltage-gauge-container" class="w-full max-w-md relative">
                        <canvas id="voltageGaugeChart" width="300" height="200"></canvas>
                        <div id="voltage-gauge-value" class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-gray-800" id="voltage-current-value">0</div>
                                <div class="text-sm text-gray-600">{{ $voltageUnit }}</div>
                                <div class="text-xs text-gray-500 mt-1" id="voltage-last-update">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gauge Arus -->
            <div class="bg-white p-4 rounded-lg shadow-md">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                    Arus ({{ $currentUnit }})
                    <span id="current-gauge-mode" class="text-sm text-gray-500 block">
                        {{ $hasFilter ? '(Mode Filter - Rata-rata)' : '(Update Realtime)' }}
                    </span>
                </h2>
                <div class="flex justify-center">
                    <div id="current-gauge-container" class="w-full max-w-md relative">
                        <canvas id="currentGaugeChart" width="300" height="200"></canvas>
                        <div id="current-gauge-value" class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-gray-800" id="current-current-value">0</div>
                                <div class="text-sm text-gray-600">{{ $currentUnit }}</div>
                                <div class="text-xs text-gray-500 mt-1" id="current-last-update">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gauge Daya -->
            <div class="bg-white p-4 rounded-lg shadow-md">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                    Daya ({{ $powerUnit }})
                    <span id="power-gauge-mode" class="text-sm text-gray-500 block">
                        {{ $hasFilter ? '(Mode Filter - Rata-rata)' : '(Update Realtime)' }}
                    </span>
                </h2>
                <div class="flex justify-center">
                    <div id="power-gauge-container" class="w-full max-w-md relative">
                        <canvas id="powerGaugeChart" width="300" height="200"></canvas>
                        <div id="power-gauge-value" class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-gray-800" id="power-current-value">0</div>
                                <div class="text-sm text-gray-600">{{ $powerUnit }}</div>
                                <div class="text-xs text-gray-500 mt-1" id="power-last-update">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Enhanced Statistics Cards -->
        @if($hasFilter && count($data) > 0)
        <div id="stats-container" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            @php
                $voltageValues = collect($data)->pluck($voltageField)->filter(fn($v) => $v > 0);
                $currentValues = collect($data)->pluck($currentField)->filter(fn($v) => $v > 0);
                $powerValues = collect($data)->map(fn($d) => ($d[$voltageField] ?? 0) * ($d[$currentField] ?? 0))->filter(fn($v) => $v > 0);
                
                $voltageAvg = $voltageValues->avg() ?: 0;
                $currentAvg = $currentValues->avg() ?: 0;
                $powerMax = $powerValues->max() ?: 0;
                $powerAvg = $powerValues->avg() ?: 0;
                $dataCount = count($data);
            @endphp
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-blue-500">
                <div class="text-sm text-gray-600">Rata-rata Tegangan</div>
                <div class="text-2xl font-bold text-blue-600">{{ number_format($voltageAvg, 2) }} {{ $voltageUnit }}</div>
                <div class="text-xs text-gray-500 mt-1">Max: {{ number_format($voltageValues->max() ?: 0, 2) }} {{ $voltageUnit }}</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-green-500">
                <div class="text-sm text-gray-600">Rata-rata Arus</div>
                <div class="text-2xl font-bold text-green-600">{{ number_format($currentAvg, 2) }} {{ $currentUnit }}</div>
                <div class="text-xs text-gray-500 mt-1">Max: {{ number_format($currentValues->max() ?: 0, 2) }} {{ $currentUnit }}</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-orange-500">
                <div class="text-sm text-gray-600">Rata-rata Daya</div>
                <div class="text-2xl font-bold text-orange-600">{{ number_format($powerAvg, 2) }} {{ $powerUnit }}</div>
                <div class="text-xs text-gray-500 mt-1">Max: {{ number_format($powerMax, 2) }} {{ $powerUnit }}</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-md border-l-4 border-purple-500">
                <div class="text-sm text-gray-600">Total Data Points</div>
                <div class="text-2xl font-bold text-purple-600">{{ number_format($dataCount) }}</div>
                <div class="text-xs text-gray-500 mt-1">
                    @switch($rangeType)
                        @case('single_day')
                            Data per jam
                            @break
                        @case('weekly')
                            Data harian
                            @break
                        @case('monthly')
                            Data mingguan
                            @break
                        @default
                            Data bulanan
                    @endswitch
                </div>
            </div>
        </div>
        @endif
        
        <!-- Enhanced Chart Containers -->
        <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6 mb-8">
            <!-- Grafik Tegangan -->
            <div class="bg-white p-4 rounded-lg shadow-md">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Grafik Tegangan ({{ $voltageUnit }})
                    <span id="voltage-chart-mode" class="text-sm text-gray-500 block">
                        @if($hasFilter)
                            {{ $filterModeLabel }}
                        @else
                            (Realtime - Hari ini, 06:00-18:00)
                        @endif
                    </span>
                </h2>
                <div class="chart-container" style="position: relative; height: 40vh; min-height: 300px;">
                    <canvas id="voltageChart"></canvas>
                </div>
            </div>

            <!-- Grafik Arus -->
            <div class="bg-white p-4 rounded-lg shadow-md">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Grafik Arus ({{ $currentUnit }})
                    <span id="current-chart-mode" class="text-sm text-gray-500 block">
                        @if($hasFilter)
                            {{ $filterModeLabel }}
                        @else
                            (Realtime - Hari ini, 06:00-18:00)
                        @endif
                    </span>
                </h2>
                <div class="chart-container" style="position: relative; height: 40vh; min-height: 300px;">
                    <canvas id="currentChart"></canvas>
                </div>
            </div>

            <!-- Grafik Daya -->
            <div class="bg-white p-4 rounded-lg shadow-md lg:col-span-2 xl:col-span-1">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Grafik Daya ({{ $powerUnit }})
                    <span id="power-chart-mode" class="text-sm text-gray-500 block">
                        @if($hasFilter)
                            {{ $filterModeLabel }}
                        @else
                            (Realtime - Hari ini, 06:00-18:00)
                        @endif
                    </span>
                </h2>
                <div class="chart-container" style="position: relative; height: 40vh; min-height: 300px;">
                    <canvas id="powerChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Enhanced Data Table with Better Responsive Design -->
        <div class="table-container">
            <div class="table-header">
                <h3>
                    @if($hasFilter)
                        @switch($rangeType)
                            @case('single_day')
                                Data Panel Solar - Rata-rata Per Jam ({{ Carbon\Carbon::parse($filterStartDate)->format('d M Y') }})
                                @break
                            @case('weekly')
                                Data Panel Solar - Rata-rata Harian
                                @break
                            @case('monthly')
                                Data Panel Solar - Rata-rata Mingguan
                                @break
                            @default
                                Data Panel Solar - Rata-rata Bulanan
                        @endswitch
                    @else
                        Data Panel Solar - Rata-rata Per Jam (Hari Ini)
                    @endif
                </h3>
                <p class="text-sm opacity-90">
                    @if($rangeType === 'single_day' || !$hasFilter)
                        Klik pada baris untuk melihat detail data mentah
                    @else
                        Menampilkan data agregat berdasarkan rentang tanggal
                    @endif
                </p>
            </div>
            
            <div class="table-responsive">
                <table id="expandableTable">
                    <thead>
                        <tr>
                            <th class="w-8 md:w-12"></th>
                            <th class="w-20 md:w-24">
                                @switch($rangeType)
                                    @case('single_day')
                                        Waktu
                                        @break
                                    @case('weekly')
                                        Tanggal
                                        @break
                                    @case('monthly')
                                        Periode
                                        @break
                                    @default
                                        Waktu
                                @endswitch
                            </th>
                            <th class="w-16 md:w-20">Voltage<span class="hidden sm:inline"> (V)</span></th>
                            <th class="w-16 md:w-20">Current<span class="hidden sm:inline"> (A)</span></th>
                            <th class="w-16 md:w-20">Power<span class="hidden sm:inline"> (W)</span></th>
                            <th class="hidden md:table-cell">Min/Max Voltage</th>
                            <th class="hidden md:table-cell">Min/Max Current</th>
                            <th class="w-12 md:w-16">Info</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Data akan dimuat di sini -->
                    </tbody>
                </table>
            </div>
            
            <div id="loadingIndicator" class="loading-container" style="display: none;">
                <div class="loading-spinner"></div>
                <p>Memuat detail data...</p>
            </div>
        </div>

    </div>

    <!-- Pass data to JavaScript -->
    <script>
        window.panelConfig = {
            hasFilter: {{ $hasFilter ? 'true' : 'false' }},
            rangeType: '{{ $rangeType ?? 'realtime' }}',
            tableData: @json($tableData ?? []),
            data: @json($data ?? []),
            panelId: {{ $panelId }},
            voltageField: '{{ $voltageField }}',
            currentField: '{{ $currentField }}',
            filterStartDate: '{{ $filterStartDate ?? '' }}',
            filterEndDate: '{{ $filterEndDate ?? '' }}'
        };
    </script>
</x-app-layout>