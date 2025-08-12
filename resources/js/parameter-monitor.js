// Enhanced Parameter Monitor JavaScript
import Chart from "chart.js/auto";
import "chartjs-adapter-date-fns";

class ParameterMonitor {
    constructor(config) {
        this.config = config;
        this.isFilterActive = config.isFilterActive;
        this.filterParams = config.filterParams;
        this.gaugePollingInterval = null;
        this.chartPollingInterval = null;
        this.gaugeChart = null;
        this.parameterChart = null;
        this.tableBody = document.getElementById("tableBody");

        console.log("🚀 Enhanced Parameter Monitor initialized");
        console.log("📊 Parameter type:", config.parameterType);
        console.log("🔧 Filter active:", this.isFilterActive);

        this.init();
    }

    init() {
        this.bindEvents();
        this.updateStatusIndicator();
        this.initializeChart();
        this.createGauge(0);

        // Start polling with delays to avoid race conditions
        setTimeout(() => this.startGaugePolling(), 500);
        setTimeout(() => this.startDataPolling(), 1000);
        setTimeout(() => {
            this.fetchChartData();
            this.fetchTableData();
        }, 1500);

        console.log("✅ Enhanced parameter monitor initialized successfully!");
    }

    bindEvents() {
        // Quick Filter functionality
        document.querySelectorAll(".quick-filter").forEach((button) => {
            button.addEventListener("click", (e) => this.handleQuickFilter(e));
        });

        // Form validation
        const filterForm = document.getElementById("filter-form");
        if (filterForm) {
            filterForm.addEventListener("submit", (e) => this.validateForm(e));
        }

        // Reset filter
        const resetBtn = document.getElementById("reset-filter");
        if (resetBtn) {
            resetBtn.addEventListener("click", () => this.resetFilter());
        }

        // Date input restrictions
        this.setupDateInputs();

        // Window events
        window.addEventListener("resize", () => this.handleResize());
        document.addEventListener("visibilitychange", () =>
            this.handleVisibilityChange()
        );
        window.addEventListener("beforeunload", () => this.cleanup());
    }

    handleQuickFilter(e) {
        const button = e.target;
        const days = parseInt(button.dataset.days);
        const startDateInput = document.getElementById("start_date");
        const endDateInput = document.getElementById("end_date");

        // Update active state
        document
            .querySelectorAll(".quick-filter")
            .forEach((btn) => btn.classList.remove("active"));
        button.classList.add("active");

        const today = new Date();
        let startDate, endDate;

        if (days === 0) {
            startDate = new Date(today);
            endDate = new Date(today);
        } else if (days === 1) {
            startDate = new Date(today);
            startDate.setDate(today.getDate() - 1);
            endDate = new Date(startDate);
        } else {
            startDate = new Date(today);
            startDate.setDate(today.getDate() - days + 1);
            endDate = new Date(today);
        }

        startDateInput.value = startDate.toISOString().split("T")[0];
        endDateInput.value = endDate.toISOString().split("T")[0];
    }

    validateForm(e) {
        const startDate = document.getElementById("start_date").value;
        const endDate = document.getElementById("end_date").value;

        if (startDate && endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            const today = new Date();
            today.setHours(23, 59, 59, 999);

            if (start > end) {
                e.preventDefault();
                alert(
                    "❌ Tanggal mulai tidak boleh lebih besar dari tanggal akhir."
                );
                return false;
            }

            if (start > today || end > today) {
                e.preventDefault();
                alert("❌ Tanggal tidak boleh melebihi hari ini.");
                return false;
            }

            const daysDiff =
                Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
            if (daysDiff > 365) {
                e.preventDefault();
                alert("❌ Rentang tanggal maksimal adalah 1 tahun (365 hari).");
                return false;
            }
        }
    }

    resetFilter() {
        const startDateInput = document.getElementById("start_date");
        const endDateInput = document.getElementById("end_date");

        if (startDateInput) startDateInput.value = "";
        if (endDateInput) endDateInput.value = "";

        document
            .querySelectorAll(".quick-filter")
            .forEach((btn) => btn.classList.remove("active"));

        console.log("🔄 Resetting to realtime mode...");

        // Redirect to clean URL
        const baseUrl = window.location.pathname;
        window.location.href = baseUrl;
    }

    setupDateInputs() {
        const today = new Date().toISOString().split("T")[0];
        const startDateInput = document.getElementById("start_date");
        const endDateInput = document.getElementById("end_date");

        if (startDateInput) {
            startDateInput.max = today;
            startDateInput.addEventListener("change", function () {
                if (endDateInput && this.value) {
                    endDateInput.min = this.value;
                    if (endDateInput.value && endDateInput.value < this.value) {
                        endDateInput.value = this.value;
                    }
                }
            });
        }

        if (endDateInput) {
            endDateInput.max = today;
            endDateInput.addEventListener("change", function () {
                if (startDateInput && this.value) {
                    startDateInput.max = this.value;
                }
            });
        }
    }

    getRangeType(startDate, endDate) {
        if (!startDate || !endDate) return "realtime";

        const start = new Date(startDate);
        const end = new Date(endDate);
        const daysDiff = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;

        if (daysDiff === 1) return "single_day";
        if (daysDiff <= 7) return "weekly";
        if (daysDiff <= 30) return "monthly";
        return "yearly";
    }

    getModeText(rangeType, hasFilter) {
        if (!hasFilter) {
            return {
                status: "Mode Pemantauan: Data realtime per jam (06:00 - 18:00)",
                gauge: "(Update otomatis setiap 1 menit)",
                chart: "- Realtime Per Jam (06:00 - 18:00)",
                table: "- Data Per Jam dengan Detail",
            };
        }

        switch (rangeType) {
            case "single_day":
                return {
                    status: "Mode Filter: Menampilkan data per jam untuk tanggal yang dipilih",
                    gauge: "(Tetap update realtime)",
                    chart: "- Data Per Jam (06:00 - 18:00)",
                    table: "- Data Per Jam dengan Detail",
                };
            case "weekly":
                return {
                    status: "Mode Filter: Menampilkan rata-rata harian",
                    gauge: "(Tetap update realtime)",
                    chart: "- Data Harian (Rata-rata)",
                    table: "- Data Harian",
                };
            case "monthly":
                return {
                    status: "Mode Filter: Menampilkan rata-rata mingguan",
                    gauge: "(Tetap update realtime)",
                    chart: "- Data Mingguan (Rata-rata)",
                    table: "- Data Mingguan",
                };
            case "yearly":
                return {
                    status: "Mode Filter: Menampilkan rata-rata bulanan",
                    gauge: "(Tetap update realtime)",
                    chart: "- Data Bulanan (Rata-rata)",
                    table: "- Data Bulanan",
                };
            default:
                return {
                    status: "Mode tidak dikenal",
                    gauge: "",
                    chart: "",
                    table: "",
                };
        }
    }

    updateStatusIndicator() {
        const indicator = document.getElementById("status-indicator");
        const icon = document.getElementById("status-icon");
        const text = document.getElementById("status-text");
        const gaugeMode = document.getElementById("gauge-mode");
        const chartMode = document.getElementById("chart-mode");
        const tableMode = document.getElementById("table-mode");
        const realtimeStatus = document.getElementById("realtime-status");

        const rangeType = this.getRangeType(
            this.filterParams.start_date,
            this.filterParams.end_date
        );
        const modeTexts = this.getModeText(rangeType, this.isFilterActive);

        if (this.isFilterActive) {
            indicator.className =
                "mb-4 p-3 rounded-lg border bg-blue-50 border-blue-200";
            icon.className = "w-3 h-3 rounded-full mr-2 bg-blue-500";
            if (realtimeStatus) {
                realtimeStatus.textContent = "Gauge tetap update realtime";
                realtimeStatus.className = "text-xs text-blue-600";
            }
        } else {
            indicator.className =
                "mb-4 p-3 rounded-lg border bg-green-50 border-green-200";
            icon.className =
                "w-3 h-3 rounded-full mr-2 bg-green-500 animate-pulse";
            if (realtimeStatus) {
                realtimeStatus.textContent = "Update 1 Menit";
                realtimeStatus.className = "text-xs text-green-600";
            }
        }

        text.textContent = modeTexts.status;
        if (gaugeMode) gaugeMode.textContent = modeTexts.gauge;
        if (chartMode) chartMode.textContent = modeTexts.chart;
        if (tableMode) tableMode.textContent = modeTexts.table;
    }

    calculateStatistics(data) {
        if (!data || data.length === 0) {
            return { average: 0, max: 0, min: 0, count: 0 };
        }

        const validData = data.filter(
            (d) => d.value !== null && d.value !== undefined
        );
        if (validData.length === 0) {
            return { average: 0, max: 0, min: 0, count: 0 };
        }

        const values = validData.map((d) => parseFloat(d.value));
        const sum = values.reduce((a, b) => a + b, 0);
        const average = sum / values.length;
        const max = Math.max(...values);
        const min = Math.min(...values);

        return {
            average: average.toFixed(2),
            max: max.toFixed(2),
            min: min.toFixed(2),
            count: validData.length,
        };
    }

    updateStatistics(data) {
        const stats = this.calculateStatistics(data);
        const statsContainer = document.getElementById("stats-container");

        if (this.isFilterActive && data.length > 0) {
            document.getElementById("stat-average").textContent = stats.average;
            document.getElementById("stat-max").textContent = stats.max;
            document.getElementById("stat-min").textContent = stats.min;
            document.getElementById("stat-count").textContent = stats.count;

            statsContainer.classList.remove("hidden");
            statsContainer.classList.add("stats-fade-in");
        } else {
            statsContainer.classList.add("hidden");
        }
    }

    getGaugeConfig(parameterType, currentValue) {
        let config = {
            min: 0,
            max: 100,
            zones: [
                { min: 0, max: 50, color: "#e44a00" },
                { min: 50, max: 75, color: "#f8bd19" },
                { min: 75, max: 100, color: "#6baa01" },
            ],
        };

        switch (parameterType.toLowerCase()) {
            case "temperature":
                config.min = 0;
                config.max = 50;
                config.zones = [
                    { min: 0, max: 18, color: "#3b82f6" },
                    { min: 18, max: 25, color: "#6baa01" },
                    { min: 25, max: 35, color: "#f8bd19" },
                    { min: 35, max: 50, color: "#e44a00" },
                ];
                break;
            case "wind_speed":
                config.min = 0;
                config.max = 100;
                config.zones = [
                    { min: 0, max: 10, color: "#6baa01" },
                    { min: 10, max: 25, color: "#f8bd19" },
                    { min: 25, max: 50, color: "#ff8c00" },
                    { min: 50, max: 100, color: "#e44a00" },
                ];
                break;
            case "light_intensity":
                config.min = 0;
                config.max = 50000;
                config.zones = [
                    { min: 0, max: 100, color: "#1f2937" },
                    { min: 100, max: 300, color: "#6b7280" },
                    { min: 300, max: 600, color: "#f8bd19" },
                    { min: 600, max: 1000, color: "#fbbf24" },
                ];
                break;
        }

        return config;
    }

    getZoneColor(value, zones) {
        for (let zone of zones) {
            if (value >= zone.min && value <= zone.max) {
                return zone.color;
            }
        }
        return zones[zones.length - 1].color;
    }

    createGauge(value) {
        const canvas = document.getElementById("gaugeChart");
        if (!canvas) {
            console.error("❌ Canvas gaugeChart not found");
            return;
        }

        const ctx = canvas.getContext("2d");

        if (this.gaugeChart) {
            this.gaugeChart.destroy();
        }

        const config = this.getGaugeConfig(this.config.parameterType, value);
        const percentage = Math.max(
            0,
            Math.min(
                100,
                ((value - config.min) / (config.max - config.min)) * 100
            )
        );

        // Create gradient
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        const zoneColor = this.getZoneColor(value, config.zones);
        gradient.addColorStop(0, zoneColor);
        gradient.addColorStop(1, zoneColor + "80");

        this.gaugeChart = new Chart(ctx, {
            type: "doughnut",
            data: {
                datasets: [
                    {
                        data: [percentage, 100 - percentage],
                        backgroundColor: [gradient, "#e5e7eb"],
                        borderWidth: 0,
                        cutout: "70%",
                        circumference: 180,
                        rotation: 270,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false },
                },
                animation: {
                    animateRotate: true,
                    duration: 1000,
                },
            },
        });

        // Animate value display
        this.animateValue("current-value", value, 1);

        // Update timestamp
        const timestamp = new Date().toLocaleTimeString("id-ID");
        const updateElement = document.getElementById("gauge-last-update");
        if (updateElement) {
            updateElement.textContent = `🕐 Update: ${timestamp}`;
        }
    }

    animateValue(elementId, targetValue, decimals = 0) {
        const element = document.getElementById(elementId);
        if (!element) return;

        const startValue = parseFloat(element.textContent) || 0;
        const duration = 1000;
        const startTime = Date.now();

        const updateValue = () => {
            const elapsed = Date.now() - startTime;
            const progress = Math.min(elapsed / duration, 1);

            // Easing function
            const easedProgress = 1 - Math.pow(1 - progress, 3);
            const currentValue =
                startValue + (targetValue - startValue) * easedProgress;

            element.textContent = currentValue.toFixed(decimals);

            if (progress < 1) {
                requestAnimationFrame(updateValue);
            }
        };

        updateValue();
    }

    initializeChart() {
        const ctx = document.getElementById("parameterChart");
        if (!ctx) {
            console.error("❌ Canvas parameterChart not found");
            return;
        }

        const context = ctx.getContext("2d");

        if (this.parameterChart) {
            this.parameterChart.destroy();
        }

        this.parameterChart = new Chart(context, {
            type: "line",
            data: {
                labels: [],
                datasets: [
                    {
                        label: `${this.config.title} (${this.config.unit})`,
                        data: [],
                        borderColor: "#3b82f6",
                        backgroundColor: "rgba(59, 130, 246, 0.1)",
                        borderWidth: 3,
                        pointRadius: 5,
                        pointHoverRadius: 8,
                        pointBackgroundColor: "#3b82f6",
                        pointBorderColor: "#ffffff",
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: "#2563eb",
                        pointHoverBorderColor: "#ffffff",
                        pointHoverBorderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        spanGaps: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: "index",
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: "rgba(0, 0, 0, 0.8)",
                        titleColor: "white",
                        bodyColor: "white",
                        borderColor: "#3b82f6",
                        borderWidth: 1,
                        callbacks: {
                            label: function (context) {
                                const value = context.parsed.y;
                                if (value === null || value === undefined) {
                                    return `${context.dataset.label}: No data`;
                                }
                                return `${
                                    context.dataset.label
                                }: ${value.toFixed(2)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        display: true,
                        title: {
                            display: true,
                            text: "Waktu",
                            font: { size: 12, weight: "bold" },
                            color: "#374151",
                        },
                        grid: {
                            color: "rgba(0, 0, 0, 0.1)",
                            borderDash: [2, 2],
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 0,
                            font: { size: 10 },
                            color: "#6b7280",
                        },
                    },
                    y: {
                        display: true,
                        title: {
                            display: true,
                            text: `${this.config.title} (${this.config.unit})`,
                            font: { size: 12, weight: "bold" },
                            color: "#374151",
                        },
                        grid: {
                            color: "rgba(0, 0, 0, 0.1)",
                            borderDash: [2, 2],
                        },
                        beginAtZero: false,
                        ticks: {
                            color: "#6b7280",
                        },
                    },
                },
                animation: {
                    duration: 1500,
                    easing: "easeInOutQuart",
                },
            },
        });
    }

    updateChart(responseData) {
        if (!this.parameterChart) return;

        const data = responseData.data || responseData;
        const meta = responseData.meta || {};
        const rangeType =
            meta.range_type ||
            this.getRangeType(
                this.filterParams.start_date,
                this.filterParams.end_date
            );

        console.log("📊 Updating chart with data:", data.length, "points");
        console.log("📈 Range type:", rangeType);

        let labels = [];
        let values = [];

        if (rangeType === "single_day" || rangeType === "realtime") {
            if (Array.isArray(data) && data.length > 0) {
                if (data[0].hour !== undefined) {
                    labels = data.map((d) => d.hour);
                    values = data.map((d) => d.value);
                } else {
                    const timeSlots = [];
                    for (let hour = 6; hour <= 18; hour++) {
                        timeSlots.push(
                            hour.toString().padStart(2, "0") + ":00"
                        );
                    }

                    labels = timeSlots;
                    values = new Array(timeSlots.length).fill(null);

                    data.forEach((item) => {
                        let hourKey = "";
                        if (item.hour) {
                            hourKey = item.hour;
                        } else if (item.reading_time) {
                            const date = new Date(item.reading_time);
                            hourKey =
                                date.getHours().toString().padStart(2, "0") +
                                ":00";
                        }

                        const index = timeSlots.indexOf(hourKey);
                        if (index !== -1) {
                            values[index] = item.value;
                        }
                    });
                }
            } else {
                for (let hour = 6; hour <= 18; hour++) {
                    labels.push(hour.toString().padStart(2, "0") + ":00");
                    values.push(null);
                }
            }
        } else {
            labels = data.map((d) => {
                if (d.date_formatted) return d.date_formatted;
                if (d.period) return d.period;

                const date = new Date(d.reading_time || d.created_at);
                switch (rangeType) {
                    case "weekly":
                        return date.toLocaleDateString("id-ID", {
                            day: "2-digit",
                            month: "2-digit",
                            year: "2-digit",
                        });
                    case "monthly":
                        return date.toLocaleDateString("id-ID", {
                            month: "short",
                            year: "2-digit",
                        });
                    case "yearly":
                        return date.toLocaleDateString("id-ID", {
                            month: "long",
                            year: "numeric",
                        });
                    default:
                        return date.toLocaleDateString("id-ID");
                }
            });

            values = data.map((d) => d.value);
        }

        this.parameterChart.data.labels = labels;
        this.parameterChart.data.datasets[0].data = values;
        this.parameterChart.update("none");

        console.log("✅ Chart updated successfully");
    }

    updateTable(responseData) {
        const data = responseData.data || responseData;
        const meta = responseData.meta || {};

        this.tableBody.innerHTML = "";

        if (!data || data.length === 0) {
            this.tableBody.innerHTML =
                '<tr><td colspan="5" class="no-data">📭 Tidak ada data tersedia untuk periode ini</td></tr>';
            return;
        }

        console.log("📋 Updating table with", data.length, "rows");

        data.forEach((row, index) => {
            const tr = document.createElement("tr");
            tr.className = "main-row";
            tr.dataset.index = index;

            // Icon column
            const iconCell = document.createElement("td");
            iconCell.className = "text-center";

            const isExpandable = row.detail_data && row.detail_data.length > 0;
            if (isExpandable) {
                iconCell.innerHTML = '<span class="expand-icon">▶</span>';
                tr.addEventListener("click", () =>
                    this.toggleDetailRow(tr, index, row)
                );
            } else {
                iconCell.innerHTML = "▶";
            }

            // Time column
            const timeCell = document.createElement("td");
            let timeText = "";

            if (row.hour) {
                timeText = row.hour;
            } else if (row.date_formatted) {
                timeText = row.date_formatted;
            } else if (row.period) {
                timeText = row.period;
            } else {
                const date = new Date(row.reading_time || row.created_at);
                timeText = date.toLocaleString("id-ID");
            }

            timeCell.innerHTML = `<strong>${timeText}</strong>`;

            // Value column
            const valueCell = document.createElement("td");
            valueCell.className = "value-cell text-right";
            valueCell.textContent =
                row.value !== null ? parseFloat(row.value).toFixed(2) : "-";

            // Min/Max column
            const minMaxCell = document.createElement("td");
            if (row.min_value !== undefined && row.max_value !== undefined) {
                minMaxCell.innerHTML = `
                    <div class="min-max-container">
                        <span class="min-max-item">Min: ${parseFloat(
                            row.min_value
                        ).toFixed(2)}</span>
                        <span class="min-max-item">Max: ${parseFloat(
                            row.max_value
                        ).toFixed(2)}</span>
                    </div>
                `;
            } else {
                minMaxCell.innerHTML =
                    '<div class="min-max-container"><span class="min-max-item">-</span></div>';
            }

            // Info column
            const infoCell = document.createElement("td");
            infoCell.className = "text-center";
            if (row.data_count) {
                infoCell.innerHTML = `<span class="badge">${row.data_count} data</span>`;
            } else {
                infoCell.innerHTML = '<span class="badge">0</span>';
            }

            tr.appendChild(iconCell);
            tr.appendChild(timeCell);
            tr.appendChild(valueCell);
            tr.appendChild(minMaxCell);
            tr.appendChild(infoCell);
            this.tableBody.appendChild(tr);

            // Add detail row placeholder if expandable
            if (isExpandable) {
                const detailTr = document.createElement("tr");
                detailTr.className = "detail-row";
                detailTr.id = `detail-${index}`;
                detailTr.style.display = "none";
                detailTr.innerHTML = `
                    <td colspan="5">
                        <div class="detail-container">
                            <h4 style="margin: 0 0 12px 0; color: #374151;">🔍 Detail Data ${timeText}</h4>
                            <div id="detailContent${index}">
                                <p style="color: #6b7280; margin: 20px 0;">👆 Menggunakan data yang sudah dimuat...</p>
                            </div>
                        </div>
                    </td>
                `;
                this.tableBody.appendChild(detailTr);
            }
        });

        console.log("✅ Table updated successfully");
    }

    toggleDetailRow(mainRow, index, rowData) {
        const expandIcon = mainRow.querySelector(".expand-icon");
        const detailRow = document.getElementById(`detail-${index}`);
        const detailContent = document.getElementById(`detailContent${index}`);

        if (!detailRow || !expandIcon || !detailContent) {
            console.error("❌ Detail row elements not found");
            return;
        }

        if (detailRow.style.display === "table-row") {
            detailRow.style.display = "none";
            expandIcon.classList.remove("rotated");
            mainRow.classList.remove("expanded");
        } else {
            detailRow.style.display = "table-row";
            expandIcon.classList.add("rotated");
            mainRow.classList.add("expanded");

            if (detailContent.innerHTML.includes("Menggunakan data")) {
                this.renderDetailData(detailContent, rowData);
            }
        }
    }

    renderDetailData(container, rowData) {
        if (!rowData.detail_data || rowData.detail_data.length === 0) {
            container.innerHTML =
                '<p style="color: #6b7280;">📭 Tidak ada data detail tersedia</p>';
            return;
        }

        const detailData = rowData.detail_data;
        const timeText =
            rowData.hour ||
            rowData.date_formatted ||
            rowData.period ||
            "Unknown";

        const tableHtml = `
            <div class="detail-summary">
                <small>📊 Detail Data ${timeText} - Total: ${
            detailData.length
        } data points</small>
            </div>
            <div class="table-responsive">
                <table class="detail-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Waktu</th>
                            <th>Nilai (${this.config.unit})</th>
                            <th>Waktu Lengkap</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${detailData
                            .map((data, idx) => {
                                const value = parseFloat(data.value || 0);

                                let timeDisplay = "N/A";
                                let fullTimeDisplay = "N/A";

                                if (data.reading_time) {
                                    const date = new Date(data.reading_time);
                                    if (!isNaN(date.getTime())) {
                                        timeDisplay = date.toLocaleTimeString(
                                            "id-ID",
                                            {
                                                hour: "2-digit",
                                                minute: "2-digit",
                                                second: "2-digit",
                                                hour12: false,
                                            }
                                        );
                                        fullTimeDisplay =
                                            date.toLocaleString("id-ID");
                                    }
                                }

                                return `
                                <tr>
                                    <td>${idx + 1}</td>
                                    <td class="time-cell">${timeDisplay}</td>
                                    <td class="value-cell">${value.toFixed(
                                        2
                                    )}</td>
                                    <td class="time-cell">${fullTimeDisplay}</td>
                                </tr>
                            `;
                            })
                            .join("")}
                    </tbody>
                </table>
            </div>
        `;

        container.innerHTML = tableHtml;
    }

    fetchGaugeData() {
        const url = this.config.routes.fetch;
        const params = new URLSearchParams({
            type: this.config.parameterType,
            mode: "gauge",
        });

        console.log("🔄 Fetching gauge data...");

        fetch(`${url}?${params}`)
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then((responseData) => {
                console.log("📊 Gauge data received:", responseData);
                const data = responseData.data || responseData;
                if (data && data.length > 0) {
                    this.createGauge(data[0].value || 0);
                } else {
                    this.createGauge(0);
                }
            })
            .catch((error) => {
                console.error("❌ Error fetching gauge data:", error);
                this.createGauge(0);

                const updateElement =
                    document.getElementById("gauge-last-update");
                if (updateElement) {
                    updateElement.textContent = "❌ Error loading";
                }
            });
    }

    fetchChartData() {
        const url = this.config.routes.fetch;
        const params = new URLSearchParams({
            type: this.config.parameterType,
            mode: "chart",
        });

        if (this.isFilterActive) {
            params.append("start_date", this.filterParams.start_date);
            params.append("end_date", this.filterParams.end_date);
        }

        console.log("🔄 Fetching chart data with params:", params.toString());

        fetch(`${url}?${params}`)
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then((responseData) => {
                console.log("📈 Chart data received:", responseData);
                this.updateChart(responseData);
                this.updateStatistics(responseData.data || responseData);
            })
            .catch((error) => {
                console.error("❌ Error fetching chart data:", error);
            });
    }

    fetchTableData() {
        const url = this.config.routes.fetch;
        const params = new URLSearchParams({
            type: this.config.parameterType,
            mode: "table",
        });

        if (this.isFilterActive) {
            params.append("start_date", this.filterParams.start_date);
            params.append("end_date", this.filterParams.end_date);
        }

        console.log("🔄 Fetching table data with params:", params.toString());

        fetch(`${url}?${params}`)
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then((responseData) => {
                console.log("📋 Table data received:", responseData);
                this.updateTable(responseData);
            })
            .catch((error) => {
                console.error("❌ Error fetching table data:", error);
                this.tableBody.innerHTML =
                    '<tr><td colspan="5" class="error">⚠️ Error memuat data tabel</td></tr>';
            });
    }

    startGaugePolling() {
        if (this.gaugePollingInterval) {
            clearInterval(this.gaugePollingInterval);
        }

        console.log("🔄 Starting gauge polling...");

        this.fetchGaugeData();
        this.gaugePollingInterval = setInterval(
            () => this.fetchGaugeData(),
            60000
        );
    }

    startDataPolling() {
        if (this.chartPollingInterval) {
            clearInterval(this.chartPollingInterval);
        }

        if (!this.isFilterActive) {
            console.log("🔄 Starting data polling (realtime mode)...");
            this.chartPollingInterval = setInterval(() => {
                this.fetchChartData();
                this.fetchTableData();
            }, 60000);
        } else {
            console.log("📊 Filter mode: Data polling disabled");
        }
    }

    stopDataPolling() {
        if (this.chartPollingInterval) {
            clearInterval(this.chartPollingInterval);
            this.chartPollingInterval = null;
            console.log("⏹️ Data polling stopped");
        }
    }

    handleResize() {
        setTimeout(() => {
            if (this.parameterChart) this.parameterChart.resize();
            if (this.gaugeChart) this.gaugeChart.resize();
            console.log("📐 Charts resized");
        }, 100);
    }

    handleVisibilityChange() {
        if (document.hidden) {
            console.log("👁️ Page hidden, stopping polling");
            this.stopDataPolling();
            if (this.gaugePollingInterval) {
                clearInterval(this.gaugePollingInterval);
                this.gaugePollingInterval = null;
            }
        } else {
            console.log("👁️ Page visible, resuming polling");
            this.startGaugePolling();
            if (!this.isFilterActive) {
                this.startDataPolling();
            }
        }
    }

    cleanup() {
        if (this.gaugePollingInterval) clearInterval(this.gaugePollingInterval);
        if (this.chartPollingInterval) clearInterval(this.chartPollingInterval);
        console.log("🧹 Cleanup completed");
    }
}

// Export for global use
window.ParameterMonitor = ParameterMonitor;
