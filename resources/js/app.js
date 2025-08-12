// Main application entry point
import "./bootstrap.js";
import Alpine from "alpinejs";

// Global utilities
window.Utils = {
    // Format number with Indonesian locale
    formatNumber(number, decimals = 2) {
        return new Intl.NumberFormat("id-ID", {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(Number(number) || 0);
    },

    // Format date with Indonesian locale
    formatDate(date, options = {}) {
        const defaultOptions = {
            year: "numeric",
            month: "long",
            day: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        };

        return new Intl.DateTimeFormat("id-ID", {
            ...defaultOptions,
            ...options,
        }).format(new Date(date));
    },

    // Show toast notification
    showToast(message, type = "info", duration = 3000) {
        // Create toast element
        const toast = document.createElement("div");
        toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300 transform translate-x-full`;

        // Set colors based on type
        const colors = {
            success: "bg-green-500 text-white",
            error: "bg-red-500 text-white",
            warning: "bg-yellow-500 text-black",
            info: "bg-blue-500 text-white",
        };

        toast.className += ` ${colors[type] || colors.info}`;
        toast.textContent = message;

        document.body.appendChild(toast);

        // Animate in
        setTimeout(() => {
            toast.classList.remove("translate-x-full");
        }, 100);

        // Auto hide
        setTimeout(() => {
            toast.classList.add("translate-x-full");
            setTimeout(() => {
                if (document.body.contains(toast)) {
                    document.body.removeChild(toast);
                }
            }, 300);
        }, duration);
    },

    // Copy text to clipboard
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            this.showToast("Berhasil disalin ke clipboard!", "success");
            return true;
        } catch (err) {
            console.error("Failed to copy: ", err);
            this.showToast("Gagal menyalin ke clipboard", "error");
            return false;
        }
    },

    // Debounce function
    debounce(func, wait, immediate) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                timeout = null;
                if (!immediate) func(...args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func(...args);
        };
    },

    // Throttle function
    throttle(func, limit) {
        let inThrottle;
        return function () {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => (inThrottle = false), limit);
            }
        };
    },

    // Loading state helper
    setLoading(element, loading = true) {
        if (loading) {
            element.disabled = true;
            element.dataset.originalText = element.textContent;
            element.textContent = "Memuat...";
            element.classList.add("opacity-75", "cursor-not-allowed");
        } else {
            element.disabled = false;
            element.textContent =
                element.dataset.originalText || element.textContent;
            element.classList.remove("opacity-75", "cursor-not-allowed");
        }
    },
};

// Enhanced fetch wrapper with error handling
window.fetchAPI = async function (url, options = {}) {
    const defaultOptions = {
        headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-TOKEN": document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content"),
        },
    };

    try {
        const response = await fetch(url, { ...defaultOptions, ...options });

        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            throw new Error(
                errorData.message || `HTTP error! status: ${response.status}`
            );
        }

        const data = await response.json();
        return data;
    } catch (error) {
        console.error("Fetch error:", error);
        if (window.Utils) {
            window.Utils.showToast(
                error.message || "Terjadi kesalahan jaringan",
                "error"
            );
        }
        throw error;
    }
};

// Global error handler
window.addEventListener("error", function (e) {
    console.error("Global error:", e.error);
    if (window.Utils) {
        window.Utils.showToast("Terjadi kesalahan yang tidak terduga", "error");
    }
});

// Initialize Alpine.js for reactive components
window.Alpine = Alpine;

// Page-specific module loading
const initializePageModules = () => {
    const path = window.location.pathname;

    // Dashboard module
    if (path.includes("/dashboard")) {
        import("./dashboard.js").then((module) => {
            console.log("📊 Dashboard module loaded");
        });
    }

    // Parameter monitor module
    if (path.includes("/parameter")) {
        import("./parameter-monitor.js").then((module) => {
            console.log("📈 Parameter monitor module loaded");
        });
    }

    // Panel monitor module
    if (path.includes("/panel/")) {
        import("./panel-monitor.js")
            .then((module) => {
                console.log("⚡ Panel monitor module loaded");

                // Initialize panel monitor if config is available
                if (window.panelConfig && module.default) {
                    const panelMonitor = new module.default();
                    panelMonitor.init(window.panelConfig);

                    // Make it globally accessible for debugging
                    window.panelMonitor = panelMonitor;
                }
            })
            .catch((error) => {
                console.error("❌ Failed to load panel monitor module:", error);
            });
    }

    // Add other page-specific modules as needed
    // if (path.includes('/reports')) {
    //     import('./reports.js').then((module) => {
    //         console.log('📋 Reports module loaded');
    //     });
    // }
};

// Initialize common functionality
document.addEventListener("DOMContentLoaded", function () {
    console.log("🚀 App initialized");

    // Initialize page-specific modules
    initializePageModules();

    // Add loading states to forms
    const forms = document.querySelectorAll("form");
    forms.forEach((form) => {
        form.addEventListener("submit", function (e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                window.Utils.setLoading(submitBtn, true);

                // Re-enable after 10 seconds as fallback
                setTimeout(() => {
                    window.Utils.setLoading(submitBtn, false);
                }, 10000);
            }
        });
    });

    // Add click effects to buttons
    const buttons = document.querySelectorAll(
        "button:not(.no-ripple), .btn:not(.no-ripple)"
    );
    buttons.forEach((button) => {
        button.addEventListener("click", function (e) {
            // Create ripple effect
            const ripple = document.createElement("span");
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;

            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.6);
                pointer-events: none;
                left: ${x}px;
                top: ${y}px;
                width: ${size}px;
                height: ${size}px;
                animation: ripple 0.6s ease-out;
                z-index: 0;
            `;

            // Ensure button has relative position
            const computedStyle = window.getComputedStyle(this);
            if (computedStyle.position === "static") {
                this.style.position = "relative";
            }
            this.style.overflow = "hidden";

            this.appendChild(ripple);

            setTimeout(() => {
                if (ripple.parentNode) {
                    ripple.remove();
                }
            }, 600);
        });
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll(".alert:not(.alert-permanent)");
    alerts.forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = "opacity 0.5s ease-out";
            alert.style.opacity = "0";
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 500);
        }, 5000);
    });

    // Initialize Alpine.js
    Alpine.start();
});

// Add CSS animations
const style = document.createElement("style");
style.textContent = `
    @keyframes ripple {
        0% {
            transform: scale(0);
            opacity: 1;
        }
        100% {
            transform: scale(1);
            opacity: 0;
        }
    }
    
    .fade-in {
        animation: fadeIn 0.3s ease-in;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .slide-up {
        animation: slideUp 0.3s ease-out;
    }
    
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
`;
document.head.appendChild(style);

// Export for module usage
export { Alpine };
