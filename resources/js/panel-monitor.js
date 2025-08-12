// resources/js/panel-monitor.js
import Chart from "chart.js/auto";
import "chartjs-adapter-date-fns";

class PanelMonitor {
    constructor() {
        this.isFilterActive = false;
        this.rangeType = "realtime";
        this.chartPollingInterval = null;
        this.gaugePollingInterval = null;

        // Chart instances
        this.voltageGaugeChart = null;
        this.currentGaugeChart = null;
        this.powerGaugeChart = null;
        this.voltageChart = null;
        this.currentChart = null;
        this.powerChart = null;

        // Configuration
        this.CHART_POLLING_INTERVAL = 1 * 60 * 1000; // 1 minute
        this.GAUGE_POLLING_INTERVAL = 1 * 60 * 1000; // 1 minute

        // Data
        this.tableData = [];
        this.chartData = [];
        this.panelId = null;
        this.voltageField = "";
        this.currentField = "";
        this.filterParams = {
            startDate: "",
            endDate: "",
        };

        console.log("🚀 Panel Monitor initialized");
    }

    // Initialize with server data
    init(config) {
        this.isFilterActive = config.hasFilter || false;
        this.rangeType = config.rangeType || "realtime";
        this.tableData = config.tableData || [];
        this.chartData = config.data || [];
        this.panelId = config.panelId;
        this.voltageField = config.voltageField;
        this.currentField = config.currentField;
        this.filterParams = {
            startDate: config.filterStartDate || "",
            endDate: config.filterEndDate || "",
        };

        console.log("📊 Panel Monitor configuration:", {
            panelId: this.panelId,
            isFilterActive: this.isFilterActive,
            rangeType: this.rangeType,
            tableDataCount: this.tableData.length,
            chartDataCount: this.chartData.length,
        });

        // Initialize components
        this.initializeEventListeners();
        this.initializeDateInputs();
        this.loadTableData();
        this.initializeCharts();
        this.initializeGauges(0, 0, 0);

        // Start polling with delay
        setTimeout(() => {
            this.startGaugePolling();
        }, 500);

        if (!this.isFilterActive) {
            setTimeout(() => {
                this.startChartPolling();
            }, 1000);
        }

        this.updateStatusIndicator();
        console.log("✅ Panel Monitor initialized successfully!");
    }

    // Event Listeners
    initializeEventListeners() {
        // Quick filter buttons
        document.querySelectorAll(".quick-filter").forEach((button) => {
            button.addEventListener("click", (e) => this.handleQuickFilter(e));
        });

        // Form validation
        const filterForm = document.getElementById("filter-form");
        if (filterForm) {
            filterForm.addEventListener("submit", (e) =>
                this.handleFormSubmit(e)
            );
        }

        // Reset filter
        const resetFilterBtn = document.getElementById("reset-filter");
        if (resetFilterBtn) {
            resetFilterBtn.addEventListener("click", () =>
                this.handleResetFilter()
            );
        }

        // Page visibility and resize handlers
        document.addEventListener("visibilitychange", () =>
            this.handleVisibilityChange()
        );
        window.addEventListener("resize", () => this.handleWindowResize());
        window.addEventListener("beforeunload", () => this.cleanup());
    }

    // Quick Filter Handler
    handleQuickFilter(event) {
        const button = event.target;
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

        if (startDateInput)
            startDateInput.value = startDate.toISOString().split("T")[0];
        if (endDateInput)
            endDateInput.value = endDate.toISOString().split("T")[0];
    }

    // Form Validation
    handleFormSubmit(event) {
        const startDate = document.getElementById("start_date")?.value;
        const endDate = document.getElementById("end_date")?.value;

        if (startDate && endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            const today = new Date();
            today.setHours(23, 59, 59, 999);

            if (start > end) {
                event.preventDefault();
                window.Utils?.showToast(
                    "❌ Tanggal mulai tidak boleh lebih besar dari tanggal akhir.",
                    "error"
                );
                return false;
            }

            if (start > today || end > today) {
                event.preventDefault();
                window.Utils?.showToast(
                    "❌ Tanggal tidak boleh melebihi hari ini.",
                    "error"
                );
                return false;
            }

            const daysDiff =
                Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
            if (daysDiff > 365) {
                event.preventDefault();
                window.Utils?.showToast(
                    "❌ Rentang tanggal maksimal adalah 1 tahun (365 hari).",
                    "error"
                );
                return false;
            }
        }
    }

    // Reset Filter
    handleResetFilter() {
        const startDateInput = document.getElementById("start_date");
        const endDateInput = document.getElementById("end_date");

        if (startDateInput) startDateInput.value = "";
        if (endDateInput) endDateInput.value = "";

        document
            .querySelectorAll(".quick-filter")
            .forEach((btn) => btn.classList.remove("active"));

        console.log("🔄 Resetting to realtime mode...");
        window.location.href = `/panel/${this.panelId}`;
    }

    // Date Input Setup
    initializeDateInputs() {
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

    // Table Management
    loadTableData() {
        const tbody = document.getElementById("tableBody");
        if (!tbody) {
            console.error("❌ Element tableBody tidak ditemukan");
            return;
        }

        console.log("📋 Loading table data...");

        if (!this.tableData || this.tableData.length === 0) {
            tbody.innerHTML =
                '<tr><td colspan="8" class="no-data">📭 Tidak ada data tersedia untuk periode ini</td></tr>';
            return;
        }

        tbody.innerHTML = "";

        this.tableData.forEach((row, index) => {
            const tr = document.createElement("tr");
            tr.className = "expandable-row";
            tr.dataset.index = index;

            const voltage = parseFloat(
                row[this.voltageField] || row.voltage || 0
            );
            const current = parseFloat(
                row[this.currentField] || row.current || 0
            );
            const power = voltage * current;

            const timeDisplay = this.formatTimeDisplay(row);
            const isExpandable =
                (this.rangeType === "single_day" || !this.isFilterActive) &&
                row.is_expandable;

            tr.innerHTML = this.generateTableRowHTML(
                timeDisplay,
                voltage,
                current,
                power,
                row,
                isExpandable
            );
            tbody.appendChild(tr);

            if (isExpandable) {
                tr.addEventListener("click", () =>
                    this.toggleDetailRow(tr, index)
                );

                const detailTr = this.createDetailRow(index, timeDisplay);
                tbody.appendChild(detailTr);
            }
        });

        console.log(
            "✅ Table loaded successfully with",
            this.tableData.length,
            "rows"
        );
    }

    formatTimeDisplay(row) {
        if (this.rangeType === "single_day" || !this.isFilterActive) {
            return (
                row.hour_label ||
                row.hour ||
                (row.reading_time
                    ? new Date(row.reading_time).toLocaleTimeString("id-ID", {
                          hour: "2-digit",
                          minute: "2-digit",
                      })
                    : "N/A")
            );
        } else if (this.rangeType === "weekly") {
            return (
                row.date_label ||
                (row.reading_time
                    ? new Date(row.reading_time).toLocaleDateString("id-ID")
                    : "N/A")
            );
        } else if (this.rangeType === "monthly") {
            return row.date_label || row.period || "Week";
        } else {
            return row.date_label || row.period || "Month";
        }
    }

    generateTableRowHTML(
        timeDisplay,
        voltage,
        current,
        power,
        row,
        isExpandable
    ) {
        const expandIcon = isExpandable
            ? '<span class="expand-icon">▶</span>'
            : "📊";

        return `
            <td class="text-center">${expandIcon}</td>
            <td><strong>${timeDisplay}</strong></td>
            <td class="text-right">${voltage.toFixed(2)}</td>
            <td class="text-right">${current.toFixed(2)}</td>
            <td class="text-right"><strong>${power.toFixed(2)}</strong></td>
            <td class="hidden md:table-cell">
                <div class="min-max-container">
                    <span class="min-max-item">Min: ${(
                        row.min_voltage || 0
                    ).toFixed(2)}V</span>
                    <span class="min-max-item">Max: ${(
                        row.max_voltage || 0
                    ).toFixed(2)}V</span>
                </div>
            </td>
            <td class="hidden md:table-cell">
                <div class="min-max-container">
                    <span class="min-max-item">Min: ${(
                        row.min_current || 0
                    ).toFixed(2)}A</span>
                    <span class="min-max-item">Max: ${(
                        row.max_current || 0
                    ).toFixed(2)}A</span>
                </div>
            </td>
            <td class="text-center">
                <span class="badge">${row.data_count || 0}</span>
            </td>
        `;
    }

    createDetailRow(index, timeDisplay) {
        const detailTr = document.createElement("tr");
        detailTr.className = "detail-row";
        detailTr.dataset.parentIndex = index;
        detailTr.style.display = "none";
        detailTr.innerHTML = `
            <td colspan="8">
                <div class="detail-container">
                    <h4 style="margin: 0 0 12px 0; color: #374151;">🔍 Detail Data ${timeDisplay}</h4>
                    <div id="detailContent${index}">
                        <p style="color: #6b7280; margin: 20px 0;">👆 Klik untuk memuat detail data...</p>
                    </div>
                </div>
            </td>
        `;
        return detailTr;
    }

    toggleDetailRow(mainRow, index) {
        const expandIcon = mainRow.querySelector(".expand-icon");
        const detailRow = document.querySelector(
            `[data-parent-index="${index}"]`
        );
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

            if (detailContent.innerHTML.includes("Klik untuk memuat")) {
                this.loadDetailData(index, detailContent);
            }
        }
    }

    async loadDetailData(index, container) {
        container.innerHTML =
            '<p style="color: #6b7280;">⏳ Memuat data...</p>';

        try {
            const rowData = this.tableData[index];

            if (rowData.detail_data && rowData.detail_data.length > 0) {
                this.renderDetailTable(container, rowData.detail_data);
                return;
            }

            if (rowData.hour || rowData.hour_label) {
                const hour = (rowData.hour || rowData.hour_label).split(":")[0];
                const date =
                    this.filterParams.startDate ||
                    new Date().toISOString().split("T")[0];

                const response = await window.fetchAPI(
                    `/panels/${this.panelId}/hourly-details?hour=${hour}&date=${date}`
                );
                this.renderDetailTable(container, response);
            } else {
                container.innerHTML =
                    '<p style="color: #ef4444;">❌ Data tidak tersedia</p>';
            }
        } catch (error) {
            console.error("❌ Error loading detail data:", error);
            container.innerHTML =
                '<p style="color: #ef4444;">⚠️ Error memuat data detail</p>';
        }
    }

    renderDetailTable(container, detailData) {
        if (!detailData || detailData.length === 0) {
            container.innerHTML =
                '<p style="color: #6b7280;">📭 Tidak ada data detail tersedia</p>';
            return;
        }

        const tableHtml = `
            <div class="table-responsive">
                <table class="detail-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Voltage (V)</th>
                            <th>Current (A)</th>
                            <th>Power (W)</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${detailData
                            .map((data) => {
                                const voltage = parseFloat(
                                    data[this.voltageField] || data.voltage || 0
                                );
                                const current = parseFloat(
                                    data[this.currentField] || data.current || 0
                                );
                                const power = voltage * current;

                                let timeDisplay = "N/A";
                                if (data.reading_time) {
                                    if (
                                        typeof data.reading_time === "string" &&
                                        data.reading_time.includes(":") &&
                                        data.reading_time.length <= 8
                                    ) {
                                        timeDisplay = data.reading_time;
                                    } else {
                                        const date = new Date(
                                            data.reading_time
                                        );
                                        if (!isNaN(date.getTime())) {
                                            timeDisplay =
                                                date.toLocaleTimeString(
                                                    "id-ID",
                                                    {
                                                        hour: "2-digit",
                                                        minute: "2-digit",
                                                        second: "2-digit",
                                                        hour12: false,
                                                    }
                                                );
                                        }
                                    }
                                }

                                return `
                                <tr>
                                    <td>${timeDisplay}</td>
                                    <td class="text-right">${voltage.toFixed(
                                        2
                                    )}</td>
                                    <td class="text-right">${current.toFixed(
                                        2
                                    )}</td>
                                    <td class="text-right"><strong>${power.toFixed(
                                        2
                                    )}</strong></td>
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

    // Gauge Management
    createGauge(canvasId, value, type, existingChart) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) {
            console.error(`❌ Canvas ${canvasId} not found`);
            return null;
        }

        if (existingChart) {
            existingChart.destroy();
        }

        const ctx = canvas.getContext("2d");
        let maxValue, color, gradientColor;

        switch (type) {
            case "voltage":
                maxValue = Math.max(250, value * 1.2);
                color = "#10b981";
                gradientColor = "#34d399";
                break;
            case "current":
                maxValue = Math.max(50, value * 1.2);
                color = "#f59e0b";
                gradientColor = "#fbbf24";
                break;
            case "power":
                maxValue = Math.max(1000, value * 1.2);
                color = "#ef4444";
                gradientColor = "#f87171";
                break;
            default:
                maxValue = 100;
                color = "#6b7280";
                gradientColor = "#9ca3af";
        }

        const percentage = Math.min((value / maxValue) * 100, 100);
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, gradientColor);
        gradient.addColorStop(1, color);

        return new Chart(ctx, {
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
    }

    initializeGauges(voltageValue = 0, currentValue = 0, powerValue = 0) {
        try {
            this.voltageGaugeChart = this.createGauge(
                "voltageGaugeChart",
                voltageValue,
                "voltage",
                this.voltageGaugeChart
            );
            this.currentGaugeChart = this.createGauge(
                "currentGaugeChart",
                currentValue,
                "current",
                this.currentGaugeChart
            );
            this.powerGaugeChart = this.createGauge(
                "powerGaugeChart",
                powerValue,
                "power",
                this.powerGaugeChart
            );

            this.animateValue("voltage-current-value", voltageValue, 1);
            this.animateValue("current-current-value", currentValue, 1);
            this.animateValue("power-current-value", powerValue, 1);

            console.log("✅ Gauges initialized successfully");
        } catch (error) {
            console.error("❌ Error initializing gauges:", error);

            [
                "voltage-current-value",
                "current-current-value",
                "power-current-value",
            ].forEach((id) => {
                const element = document.getElementById(id);
                if (element) element.textContent = "0.0";
            });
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

    // Chart Management
    initializeCharts() {
        console.log("📊 Initializing charts for range type:", this.rangeType);

        if (!this.chartData || this.chartData.length === 0) {
            console.warn("⚠️ No chart data available, creating empty charts");
            this.createEmptyCharts();
            return;
        }

        try {
            const { labels, voltageData, currentData, powerData } =
                this.prepareChartData();
            this.createCharts(labels, voltageData, currentData, powerData);
        } catch (error) {
            console.error("❌ Error initializing charts:", error);
            this.createEmptyCharts();
        }
    }

    prepareChartData() {
        let labels, voltageData, currentData, powerData;

        if (this.rangeType === "single_day" || !this.isFilterActive) {
            labels = this.chartData.map((item) => {
                if (item.hour_label) return item.hour_label;
                if (item.hour) return item.hour;
                if (item.reading_time) {
                    const date = new Date(item.reading_time);
                    return date.toLocaleTimeString("id-ID", {
                        hour: "2-digit",
                        minute: "2-digit",
                        hour12: false,
                    });
                }
                return "N/A";
            });
        } else if (this.rangeType === "weekly") {
            labels = this.chartData.map((item) => {
                if (item.date_label) return item.date_label;
                if (item.reading_time) {
                    const date = new Date(item.reading_time);
                    return date.toLocaleDateString("id-ID", {
                        day: "2-digit",
                        month: "short",
                    });
                }
                return "N/A";
            });
        } else if (this.rangeType === "monthly") {
            labels = this.chartData.map(
                (item) => item.date_label || item.period || "Week"
            );
        } else {
            labels = this.chartData.map((item) => {
                if (item.date_label) return item.date_label;
                if (item.reading_time) {
                    const date = new Date(item.reading_time);
                    return date.toLocaleDateString("id-ID", {
                        month: "short",
                        year: "numeric",
                    });
                }
                return "N/A";
            });
        }

        voltageData = this.chartData.map((item) => {
            const voltage = parseFloat(
                item[this.voltageField] || item.voltage || 0
            );
            return isNaN(voltage) ? 0 : voltage;
        });

        currentData = this.chartData.map((item) => {
            const current = parseFloat(
                item[this.currentField] || item.current || 0
            );
            return isNaN(current) ? 0 : current;
        });

        powerData = this.chartData.map((item) => {
            const power = parseFloat(item.power || 0);
            if (power > 0) return power;

            const voltage = parseFloat(
                item[this.voltageField] || item.voltage || 0
            );
            const current = parseFloat(
                item[this.currentField] || item.current || 0
            );
            return voltage * current;
        });

        return { labels, voltageData, currentData, powerData };
    }

    createCharts(labels, voltageData, currentData, powerData) {
        const getXAxisLabel = () => {
            switch (this.rangeType) {
                case "single_day":
                    return this.isFilterActive
                        ? "Waktu (Per Jam)"
                        : "Waktu (06:00 - 18:00)";
                case "weekly":
                    return "Tanggal";
                case "monthly":
                    return "Periode Mingguan";
                default:
                    return "Waktu";
            }
        };

        const chartOptions = (title, unit, color) => ({
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: "index",
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: "rgba(0, 0, 0, 0.8)",
                    titleColor: "white",
                    bodyColor: "white",
                    borderColor: color,
                    borderWidth: 1,
                    callbacks: {
                        label: function (context) {
                            return `${title}: ${context.parsed.y.toFixed(
                                2
                            )} ${unit}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: getXAxisLabel(),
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
                        text: `${title} (${unit})`,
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
        });

        // Destroy existing charts
        if (this.voltageChart) this.voltageChart.destroy();
        if (this.currentChart) this.currentChart.destroy();
        if (this.powerChart) this.powerChart.destroy();

        // Create voltage chart
        const voltageCanvas = document.getElementById("voltageChart");
        if (voltageCanvas) {
            const ctx = voltageCanvas.getContext("2d");
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, "rgba(16, 185, 129, 0.2)");
            gradient.addColorStop(1, "rgba(16, 185, 129, 0.05)");

            this.voltageChart = new Chart(ctx, {
                type: "line",
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "Tegangan (V)",
                            data: voltageData,
                            borderColor: "#10b981",
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 5,
                            pointHoverRadius: 8,
                            pointBackgroundColor: "#10b981",
                            pointBorderColor: "#ffffff",
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: "#059669",
                            pointHoverBorderColor: "#ffffff",
                            pointHoverBorderWidth: 3,
                        },
                    ],
                },
                options: chartOptions("Tegangan", "V", "#10b981"),
            });
        }

        // Create current chart
        const currentCanvas = document.getElementById("currentChart");
        if (currentCanvas) {
            const ctx = currentCanvas.getContext("2d");
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, "rgba(245, 158, 11, 0.2)");
            gradient.addColorStop(1, "rgba(245, 158, 11, 0.05)");

            this.currentChart = new Chart(ctx, {
                type: "line",
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "Arus (A)",
                            data: currentData,
                            borderColor: "#f59e0b",
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 5,
                            pointHoverRadius: 8,
                            pointBackgroundColor: "#f59e0b",
                            pointBorderColor: "#ffffff",
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: "#d97706",
                            pointHoverBorderColor: "#ffffff",
                            pointHoverBorderWidth: 3,
                        },
                    ],
                },
                options: chartOptions("Arus", "A", "#f59e0b"),
            });
        }

        // Create power chart
        const powerCanvas = document.getElementById("powerChart");
        if (powerCanvas) {
            const ctx = powerCanvas.getContext("2d");
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, "rgba(239, 68, 68, 0.2)");
            gradient.addColorStop(1, "rgba(239, 68, 68, 0.05)");

            this.powerChart = new Chart(ctx, {
                type: "line",
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "Daya (W)",
                            data: powerData,
                            borderColor: "#ef4444",
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 5,
                            pointHoverRadius: 8,
                            pointBackgroundColor: "#ef4444",
                            pointBorderColor: "#ffffff",
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: "#dc2626",
                            pointHoverBorderColor: "#ffffff",
                            pointHoverBorderWidth: 3,
                        },
                    ],
                },
                options: chartOptions("Daya", "W", "#ef4444"),
            });
        }

        console.log("✅ Charts created successfully");
    }

    createEmptyCharts() {
        const emptyLabels = [
            "06:00",
            "08:00",
            "10:00",
            "12:00",
            "14:00",
            "16:00",
            "18:00",
        ];
        const emptyData = new Array(emptyLabels.length).fill(null);

        const createEmptyChart = (canvasId, title, unit, color) => {
            const canvas = document.getElementById(canvasId);
            if (canvas) {
                const ctx = canvas.getContext("2d");
                return new Chart(ctx, {
                    type: "line",
                    data: {
                        labels: emptyLabels,
                        datasets: [
                            {
                                label: `${title} (${unit})`,
                                data: emptyData,
                                borderColor: color,
                                backgroundColor: `${color}20`,
                                borderWidth: 2,
                                borderDash: [5, 5],
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function () {
                                        return "📭 Tidak ada data tersedia";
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
                                    color: "#6b7280",
                                },
                                ticks: { color: "#6b7280" },
                            },
                            y: {
                                display: true,
                                title: {
                                    display: true,
                                    text: `${title} (${unit})`,
                                    color: "#6b7280",
                                },
                                ticks: { color: "#6b7280" },
                            },
                        },
                    },
                });
            }
        };

        this.voltageChart = createEmptyChart(
            "voltageChart",
            "Tegangan",
            "V",
            "#10b981"
        );
        this.currentChart = createEmptyChart(
            "currentChart",
            "Arus",
            "A",
            "#f59e0b"
        );
        this.powerChart = createEmptyChart(
            "powerChart",
            "Daya",
            "W",
            "#ef4444"
        );

        console.log("📭 Empty charts created");
    }

    // Data Fetching
    async fetchLatestGaugeData() {
        console.log("🔄 Fetching latest gauge data...");

        let url = `/panels/${this.panelId}/latest`;
        const params = new URLSearchParams();

        if (
            this.isFilterActive &&
            this.filterParams.startDate &&
            this.filterParams.endDate
        ) {
            params.append("start_date", this.filterParams.startDate);
            params.append("end_date", this.filterParams.endDate);
            url += "?" + params.toString();
        }

        try {
            const data = await window.fetchAPI(url);
            console.log("📊 Latest gauge data received:", data);

            const voltage = parseFloat(data.voltage || 0);
            const current = parseFloat(data.current || 0);
            const power = voltage * current;

            this.initializeGauges(voltage, current, power);

            const timestamp = new Date().toLocaleTimeString("id-ID");
            const voltageUpdate = document.getElementById(
                "voltage-last-update"
            );
            const currentUpdate = document.getElementById(
                "current-last-update"
            );
            const powerUpdate = document.getElementById("power-last-update");

            if (data.is_filter_mode) {
                const updateText = `📊 Avg: ${data.period || "Filter Period"}`;
                if (voltageUpdate) voltageUpdate.textContent = updateText;
                if (currentUpdate) currentUpdate.textContent = updateText;
                if (powerUpdate) powerUpdate.textContent = updateText;
            } else {
                const updateText = `🕐 Update: ${timestamp}`;
                if (voltageUpdate) voltageUpdate.textContent = updateText;
                if (currentUpdate) currentUpdate.textContent = updateText;
                if (powerUpdate) powerUpdate.textContent = updateText;
            }

            this.updateGaugeModeIndicators(true, data.is_filter_mode);
        } catch (error) {
            console.error("❌ Error fetching latest gauge data:", error);

            if (this.chartData && this.chartData.length > 0) {
                const lastData = this.chartData[this.chartData.length - 1];
                const voltage = parseFloat(lastData[this.voltageField] || 0);
                const current = parseFloat(lastData[this.currentField] || 0);
                const power = voltage * current;

                this.initializeGauges(voltage, current, power);

                const errorMsg = "⚠️ Data terakhir tersimpan";
                [
                    "voltage-last-update",
                    "current-last-update",
                    "power-last-update",
                ].forEach((id) => {
                    const element = document.getElementById(id);
                    if (element) element.textContent = errorMsg;
                });
            } else {
                this.initializeGauges(0, 0, 0);

                const errorMsg = "❌ Error loading";
                [
                    "voltage-last-update",
                    "current-last-update",
                    "power-last-update",
                ].forEach((id) => {
                    const element = document.getElementById(id);
                    if (element) element.textContent = errorMsg;
                });
            }

            this.updateGaugeModeIndicators(false, this.isFilterActive);
        }
    }

    async fetchChartData() {
        if (this.isFilterActive) {
            console.log("📊 Filter mode active, skipping chart data fetch");
            return;
        }

        console.log("🔄 Fetching chart data for real-time mode...");

        try {
            const data = await window.fetchAPI(
                `/panels/${this.panelId}/fetch-data?mode=chart`
            );
            console.log("📈 Chart data received, length:", data.length);
            this.updateChartsWithData(data);
        } catch (error) {
            console.error("❌ Error fetching chart data:", error);
        }
    }

    updateChartsWithData(data) {
        if (
            !this.voltageChart ||
            !this.currentChart ||
            !this.powerChart ||
            !data
        ) {
            console.warn("⚠️ Charts not initialized or no data");
            return;
        }

        try {
            const labels = data.map((item) => {
                if (item.hour_label) return item.hour_label;
                const date = new Date(item.reading_time || item.created_at);
                return date.toLocaleTimeString("id-ID", {
                    hour: "2-digit",
                    minute: "2-digit",
                    hour12: false,
                });
            });

            const voltageData = data.map((item) =>
                parseFloat(item[this.voltageField] || 0)
            );
            const currentData = data.map((item) =>
                parseFloat(item[this.currentField] || 0)
            );
            const powerData = data.map((item) => parseFloat(item.power || 0));

            this.voltageChart.data.labels = labels;
            this.voltageChart.data.datasets[0].data = voltageData;
            this.voltageChart.update("none");

            this.currentChart.data.labels = labels;
            this.currentChart.data.datasets[0].data = currentData;
            this.currentChart.update("none");

            this.powerChart.data.labels = labels;
            this.powerChart.data.datasets[0].data = powerData;
            this.powerChart.update("none");

            console.log("✅ Charts updated successfully");
        } catch (error) {
            console.error("❌ Error updating charts:", error);
        }
    }

    // Polling Management
    startGaugePolling() {
        console.log("🔄 Starting gauge polling...");

        this.fetchLatestGaugeData();

        const interval = this.isFilterActive
            ? this.GAUGE_POLLING_INTERVAL * 2
            : this.GAUGE_POLLING_INTERVAL;

        this.gaugePollingInterval = setInterval(() => {
            this.fetchLatestGaugeData();
        }, interval);

        this.updateStatusIndicator();
    }

    startChartPolling() {
        if (this.isFilterActive) {
            console.log("📊 Filter mode active, chart polling disabled");
            return;
        }

        console.log("🔄 Starting chart polling...");

        this.fetchChartData();

        this.chartPollingInterval = setInterval(() => {
            this.fetchChartData();
        }, this.CHART_POLLING_INTERVAL);
    }

    stopGaugePolling() {
        console.log("⏹️ Stopping gauge polling...");
        if (this.gaugePollingInterval) {
            clearInterval(this.gaugePollingInterval);
            this.gaugePollingInterval = null;
        }
    }

    stopChartPolling() {
        console.log("⏹️ Stopping chart polling...");
        if (this.chartPollingInterval) {
            clearInterval(this.chartPollingInterval);
            this.chartPollingInterval = null;
        }
    }

    // Status Management
    updateStatusIndicator() {
        const statusIcon = document.getElementById("status-icon");
        const realtimeStatus = document.getElementById("realtime-status");

        if (this.isFilterActive) {
            if (statusIcon) {
                statusIcon.className = "w-3 h-3 rounded-full mr-2 bg-blue-500";
            }
            if (realtimeStatus) {
                realtimeStatus.textContent = "Gauge update berkala";
                realtimeStatus.className = "text-xs text-blue-600";
            }
        } else {
            if (statusIcon) {
                statusIcon.className =
                    "w-3 h-3 rounded-full mr-2 bg-green-500 animate-pulse";
            }
            if (realtimeStatus) {
                realtimeStatus.textContent = "Update 1 menit";
                realtimeStatus.className = "text-xs text-green-600";
            }
        }
    }

    updateGaugeModeIndicators(isOnline, isFilterMode = false) {
        const indicators = [
            "voltage-gauge-mode",
            "current-gauge-mode",
            "power-gauge-mode",
        ];

        indicators.forEach((id) => {
            const element = document.getElementById(id);
            if (element) {
                if (isFilterMode) {
                    element.textContent = "(Mode Filter - Rata-rata)";
                    element.className = "text-sm gauge-status-filter block";
                } else if (isOnline) {
                    element.textContent = "(Update Realtime)";
                    element.className = "text-sm gauge-status-realtime block";
                } else {
                    element.textContent = "(⚠️ Data Terakhir)";
                    element.className = "text-sm gauge-status-error block";
                }
            }
        });
    }

    // Event Handlers
    handleVisibilityChange() {
        if (document.hidden) {
            console.log("👁️ Page hidden, stopping polling");
            this.stopChartPolling();
            this.stopGaugePolling();
        } else {
            console.log("👁️ Page visible, resuming polling");
            this.startGaugePolling();
            if (!this.isFilterActive) {
                this.startChartPolling();
            }
        }
    }

    handleWindowResize() {
        setTimeout(() => {
            if (this.voltageChart) this.voltageChart.resize();
            if (this.currentChart) this.currentChart.resize();
            if (this.powerChart) this.powerChart.resize();
            if (this.voltageGaugeChart) this.voltageGaugeChart.resize();
            if (this.currentGaugeChart) this.currentGaugeChart.resize();
            if (this.powerGaugeChart) this.powerGaugeChart.resize();
            console.log("📐 Charts resized");
        }, 100);
    }

    // Cleanup
    cleanup() {
        this.stopChartPolling();
        this.stopGaugePolling();
        console.log("🧹 Cleanup completed");
    }

    // Destroy all charts
    destroy() {
        this.cleanup();

        [
            this.voltageChart,
            this.currentChart,
            this.powerChart,
            this.voltageGaugeChart,
            this.currentGaugeChart,
            this.powerGaugeChart,
        ].forEach((chart) => {
            if (chart) chart.destroy();
        });

        console.log("🗑️ Panel Monitor destroyed");
    }
}

// Export for global usage
export default PanelMonitor;
