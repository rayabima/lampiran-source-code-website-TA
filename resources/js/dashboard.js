const thresholds = window.thresholds || {
    tegangan: {},
    arus: {},
    suhu: {},
    cahaya: {},
    angin: {},
};

let lastWarnings = {};
let toastQueue = [];
let isToastShowing = false;
let lastValidData = null; // Store last valid data
let dataFetchAttempts = 0;
let maxFailedAttempts = 3;
let isInitialLoad = true;

// Simplified localStorage wrapper with fallback
const storage = {
    getItem: function (key) {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            // Fallback to memory storage for environments without localStorage
            return (
                (window._memoryStorage && window._memoryStorage[key]) || null
            );
        }
    },
    setItem: function (key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (e) {
            // Fallback to memory storage
            if (!window._memoryStorage) window._memoryStorage = {};
            window._memoryStorage[key] = value;
        }
    },
};

// Load last valid data from storage immediately
function loadStoredData() {
    try {
        const stored = storage.getItem("lastValidSolarData");
        if (stored) {
            lastValidData = JSON.parse(stored);
            console.log("Loaded stored data:", lastValidData);
            return true;
        }
    } catch (e) {
        console.warn("Failed to load stored data:", e);
    }
    return false;
}

// Save data to storage
function saveDataToStorage(data) {
    try {
        storage.setItem("lastValidSolarData", JSON.stringify(data));
        storage.setItem("lastDataTimestamp", Date.now().toString());
    } catch (e) {
        console.warn("Failed to save data to storage:", e);
    }
}

function showToast(message, type = "danger") {
    toastQueue.push({ message, type });
    if (!isToastShowing) {
        displayNextToast();
    }
}

function displayNextToast() {
    if (toastQueue.length === 0) {
        isToastShowing = false;
        return;
    }

    isToastShowing = true;
    const { message, type } = toastQueue.shift();

    const toast = document.getElementById("flowbite-toast");
    const toastMsg = document.getElementById("toast-message");

    toastMsg.textContent = message;

    toast.className = `fixed top-4 right-4 z-50 w-full max-w-sm p-4 text-white rounded-lg shadow ${
        type === "danger"
            ? "bg-red-600"
            : type === "warning"
            ? "bg-yellow-500"
            : "bg-green-600"
    }`;

    toast.classList.remove("hidden");

    setTimeout(() => {
        toast.classList.add("hidden");
        setTimeout(displayNextToast, 300);
    }, 4000);
}

// Function untuk mapping parameter ID ke threshold key
function getThresholdKey(id, type) {
    // Mapping berdasarkan ID dan type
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

    // Cari panel card berdasarkan href yang mengandung id panel
    let panelCard = null;

    // Coba selector yang lebih spesifik berdasarkan struktur blade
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
            } else {
                console.log(`❌ Selector failed: ${selector}`);
            }
        } catch (e) {
            console.log(`❌ Selector error: ${selector} - ${e.message}`);
        }
    }

    // Jika masih tidak ditemukan, cari berdasarkan teks "Panel X"
    if (!panelCard) {
        console.log(`🔍 Searching by text content: Panel ${panelNum}`);
        const allLinks = document.querySelectorAll("a");
        for (let link of allLinks) {
            const panelText = link.querySelector("h3");
            if (
                panelText &&
                panelText.textContent.trim() === `Panel ${panelNum}`
            ) {
                panelCard = link;
                console.log(
                    `✅ Found panel card by text content: Panel ${panelNum}`
                );
                break;
            }
        }
    }

    if (!panelCard) {
        console.error(`❌ Panel card not found for panel ${panelNum}`);
        return;
    }

    console.log(`✅ Panel card found for Panel ${panelNum}`);

    // Cari progress bars dalam panel yang ditemukan
    const progressBars = panelCard.querySelectorAll(".bg-gradient-to-r");
    console.log(
        `Found ${progressBars.length} progress bars in Panel ${panelNum}`
    );

    let targetProgressBar = null;
    let progress = 0;

    if (type === "tegangan") {
        // Progress bar pertama (blue gradient) untuk tegangan
        targetProgressBar = panelCard.querySelector(
            ".bg-gradient-to-r.from-blue-500.to-blue-600"
        );
        const maxVoltage = 150; // Maksimum untuk display
        progress = Math.min(100, Math.max(0, (value / maxVoltage) * 100));
        console.log(`Tegangan - Progress: ${progress}%`);
    } else if (type === "arus") {
        // Progress bar kedua (red gradient) untuk arus
        targetProgressBar = panelCard.querySelector(
            ".bg-gradient-to-r.from-red-500.to-red-600"
        );
        const maxCurrent = 100; // Maksimum untuk display
        progress = Math.min(100, Math.max(0, (value / maxCurrent) * 100));
        console.log(`Arus - Progress: ${progress}%`);
    } else if (type === "daya") {
        // Progress bar ketiga (green gradient) untuk daya
        targetProgressBar = panelCard.querySelector(
            ".bg-gradient-to-r.from-green-500.to-green-600"
        );
        const maxPower = 15000; // Maksimum untuk display (15000W sesuai blade)
        progress = Math.min(100, Math.max(0, (value / maxPower) * 100));
        console.log(`Daya - Progress: ${progress}%`);
    }

    if (targetProgressBar) {
        console.log(`✅ Progress bar found for ${type} in Panel ${panelNum}`);
        console.log(`Before update - width: ${targetProgressBar.style.width}`);

        // Update width dengan animasi
        targetProgressBar.style.width = progress + "%";
        targetProgressBar.style.transition = "width 0.5s ease-in-out";

        console.log(`After update - width: ${targetProgressBar.style.width}`);
        console.log(
            `✅ Updated ${type} progress bar for panel ${panelNum}: ${progress}% (${value})`
        );
    } else {
        console.error(
            `❌ Progress bar not found for ${type} in panel ${panelNum}`
        );
    }

    console.log(`=== END UPDATE PROGRESS BAR ===\n`);
}

function calculatePower(voltage, current) {
    // Hitung daya dengan rumus P = V * I
    if (voltage && current && !isNaN(voltage) && !isNaN(current)) {
        return (parseFloat(voltage) * parseFloat(current)).toFixed(2);
    }
    return 0;
}

function updateStatus(id, value, type, isLastData = false) {
    const el = document.getElementById(id);
    if (!el) {
        console.warn(`Element with id ${id} not found`);
        return;
    }

    // Update nilai tanpa indikator (tampil normal)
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

    // Update warna berdasarkan status
    el.classList.remove("text-green-500", "text-yellow-500", "text-red-500");

    // Dapatkan threshold key yang sesuai
    const thresholdKey = getThresholdKey(id, type);
    const limit = thresholds[thresholdKey];

    console.log(`Checking threshold for ${id} (${type}):`, {
        thresholdKey,
        limit,
        value,
        availableThresholds: Object.keys(thresholds),
    });

    let status = "baik";

    // Pastikan limit ada dan memiliki properti min/max
    if (limit && typeof limit === "object") {
        if (limit.min !== undefined && value < limit.min) {
            status = "bahaya";
        } else if (limit.max !== undefined && value > limit.max) {
            status = "bahaya";
        } else {
            status = "baik";
        }
    } else {
        console.warn(`No threshold found for ${id} with key ${thresholdKey}`);
        // Default ke status baik jika threshold tidak ditemukan
        status = "baik";
    }

    // Apply color based on status
    if (status === "baik") el.classList.add("text-green-500");
    else el.classList.add("text-red-500");

    // Handle notifications hanya untuk data baru (bukan data lama)
    if (!isLastData && lastWarnings[id] !== status) {
        if (status === "bahaya") {
            showToast(`${id.toUpperCase()} Melewati Batas!`, "danger");
        }
        lastWarnings[id] = status;
    }

    // Update progress bar untuk panel solar
    if (type === "tegangan" || type === "arus" || type === "daya") {
        // Extract panel number dengan regex yang lebih robust
        const match = id.match(/(\d+)$/);
        if (match) {
            const panelNum = match[1];
            // Delay sedikit untuk memastikan DOM sudah ter-update
            setTimeout(() => {
                updateProgressBar(panelNum, type, value);
            }, 50); // Reduced delay from 100ms to 50ms
        } else {
            console.warn(`Could not extract panel number from id: ${id}`);
        }
    }
}

// Fungsi khusus untuk update panel dengan perhitungan daya
function updatePanelData(panelNum, voltage, current, isLastData = false) {
    // Update tegangan dan arus
    updateStatus(`tegangan${panelNum}`, voltage, "tegangan", isLastData);
    updateStatus(`arus${panelNum}`, current, "arus", isLastData);

    // Hitung dan update daya
    const power = calculatePower(voltage, current);
    updateStatus(`daya${panelNum}`, power, "daya", isLastData);

    console.log(
        `Panel ${panelNum} - V: ${voltage}V, I: ${current}A, P: ${power}W`
    );
}

// Fungsi untuk memperbarui UI dengan data terakhir
function displayLastValidData() {
    if (!lastValidData) {
        console.log("No last valid data available");
        return;
    }

    console.log("Displaying last valid data:", lastValidData);

    // Update setiap panel dengan data terakhir
    updatePanelData(1, lastValidData.voltage1, lastValidData.current1, true);
    updatePanelData(2, lastValidData.voltage2, lastValidData.current2, true);
    updatePanelData(3, lastValidData.voltage3, lastValidData.current3, true);

    // Update parameter lingkungan dengan data terakhir
    updateStatus("suhu", lastValidData.temperature, "suhu", true);
    updateStatus("cahaya", lastValidData.light_intensity, "cahaya", true);
    updateStatus("angin", lastValidData.wind_speed, "angin", true);

    // Update status koneksi
    updateConnectionStatus(false);
}

function updateConnectionStatus(isConnected) {
    const statusIndicator = document.querySelector(".status-online");
    const statusText = document.querySelector(".status-online + div span");

    if (statusIndicator && statusText) {
        if (isConnected) {
            statusIndicator.classList.remove("bg-red-500", "bg-yellow-500");
            statusIndicator.classList.add("bg-green-500");
            statusText.textContent = "Online";
            statusText.parentElement.classList.remove(
                "bg-red-100",
                "text-red-800",
                "bg-yellow-100",
                "text-yellow-800"
            );
            statusText.parentElement.classList.add(
                "bg-green-100",
                "text-green-800"
            );
        } else if (lastValidData) {
            statusIndicator.classList.remove("bg-green-500", "bg-red-500");
            statusIndicator.classList.add("bg-yellow-500");
            statusText.textContent = "Last Data";
            statusText.parentElement.classList.remove(
                "bg-green-100",
                "text-green-800",
                "bg-red-100",
                "text-red-800"
            );
            statusText.parentElement.classList.add(
                "bg-yellow-100",
                "text-yellow-800"
            );
        } else {
            statusIndicator.classList.remove("bg-green-500", "bg-yellow-500");
            statusIndicator.classList.add("bg-red-500");
            statusText.textContent = "Offline";
            statusText.parentElement.classList.remove(
                "bg-green-100",
                "text-green-800",
                "bg-yellow-100",
                "text-yellow-800"
            );
            statusText.parentElement.classList.add(
                "bg-red-100",
                "text-red-800"
            );
        }
    }
}

// Optimized fetch with immediate fallback to stored data
async function fetchData() {
    if (Object.keys(lastWarnings).length === 0) {
        lastWarnings = {};
    }

    try {
        // Set a shorter timeout for faster response
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 5000); // 5 seconds timeout

        const response = await fetch("/api/solar-readings/latest", {
            signal: controller.signal,
        });

        clearTimeout(timeoutId);

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();

        // Validasi data
        if (!data || typeof data !== "object") {
            throw new Error("Invalid data format received");
        }

        // Cek apakah data memiliki properti yang diperlukan
        const requiredFields = [
            "voltage1",
            "current1",
            "voltage2",
            "current2",
            "voltage3",
            "current3",
            "temperature",
            "light_intensity",
            "wind_speed",
        ];
        const missingFields = requiredFields.filter(
            (field) => data[field] === undefined || data[field] === null
        );

        if (missingFields.length > 0) {
            console.warn("Missing fields in data:", missingFields);
            // Jika ada field yang hilang, gunakan data terakhir untuk field tersebut
            if (lastValidData) {
                missingFields.forEach((field) => {
                    if (lastValidData[field] !== undefined) {
                        data[field] = lastValidData[field];
                        console.log(
                            `Using last valid data for ${field}: ${data[field]}`
                        );
                    }
                });
            }
        }

        // Simpan sebagai data valid terakhir
        lastValidData = { ...data };
        saveDataToStorage(lastValidData);
        dataFetchAttempts = 0; // Reset counter jika berhasil

        // Update setiap panel dengan data baru
        updatePanelData(1, data.voltage1, data.current1, false);
        updatePanelData(2, data.voltage2, data.current2, false);
        updatePanelData(3, data.voltage3, data.current3, false);

        // Update parameter lingkungan
        updateStatus("suhu", data.temperature, "suhu", false);
        updateStatus("cahaya", data.light_intensity, "cahaya", false);
        updateStatus("angin", data.wind_speed, "angin", false);

        console.log("Data updated successfully", data);

        // Update last update time
        const lastUpdateEl = document.getElementById("lastUpdate");
        if (lastUpdateEl) {
            lastUpdateEl.textContent = new Date().toLocaleTimeString("id-ID");
            lastUpdateEl.style.color = ""; // Reset color
        }

        // Update connection status
        updateConnectionStatus(true);

        // Mark initial load as complete
        if (isInitialLoad) {
            isInitialLoad = false;
            console.log("Initial load completed with fresh data");
        }
    } catch (error) {
        console.error("Gagal fetch data monitoring:", error);
        dataFetchAttempts++;

        if (dataFetchAttempts <= maxFailedAttempts && lastValidData) {
            console.log(
                `Fetch failed (attempt ${dataFetchAttempts}/${maxFailedAttempts}), using last valid data`
            );
            displayLastValidData();

            // Update last update time dengan indikasi error
            const lastUpdateEl = document.getElementById("lastUpdate");
            if (lastUpdateEl) {
                const storedTimestamp = storage.getItem("lastDataTimestamp");
                const lastDataTime = storedTimestamp
                    ? new Date(parseInt(storedTimestamp)).toLocaleTimeString(
                          "id-ID"
                      )
                    : "Unknown";
                lastUpdateEl.textContent = `${lastDataTime} (cached)`;
                lastUpdateEl.style.color = "#f59e0b"; // Warning color
            }
        } else if (dataFetchAttempts > maxFailedAttempts) {
            console.error(`Max failed attempts (${maxFailedAttempts}) reached`);
            updateConnectionStatus(false);

            // Update last update time dengan indikasi error
            const lastUpdateEl = document.getElementById("lastUpdate");
            if (lastUpdateEl) {
                lastUpdateEl.textContent = `Connection failed`;
                lastUpdateEl.style.color = "#ef4444"; // Error color
            }
        } else {
            console.log("No last valid data available and fetch failed");
            updateConnectionStatus(false);
        }
    }
}

// Immediate data initialization
function initializeData() {
    console.log("Initializing dashboard data...");

    // Load stored data immediately if available
    if (loadStoredData()) {
        console.log("Displaying stored data immediately");
        displayLastValidData();

        // Update last update time to show when the cached data was stored
        const lastUpdateEl = document.getElementById("lastUpdate");
        if (lastUpdateEl) {
            const storedTimestamp = storage.getItem("lastDataTimestamp");
            if (storedTimestamp) {
                const lastDataTime = new Date(
                    parseInt(storedTimestamp)
                ).toLocaleTimeString("id-ID");
                lastUpdateEl.textContent = `${lastDataTime}`;
            }
        }
    }

    // Then attempt to fetch fresh data
    fetchData();
}

// Initialize
document.addEventListener("DOMContentLoaded", function () {
    console.log("Dashboard.js loaded with optimized data loading and storage");
    console.log("Available thresholds:", thresholds);

    // Initialize data immediately - no delay
    initializeData();
});

// Reduced interval for more frequent updates (1 minute instead of 15)
setInterval(fetchData, 60000);
