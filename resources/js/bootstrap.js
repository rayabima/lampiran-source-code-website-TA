import axios from "axios";
window.axios = axios;

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

// Add CSRF token if available
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
} else {
    console.error(
        "CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token"
    );
}

// Add request/response interceptors for better error handling
window.axios.interceptors.request.use(
    (config) => {
        // Add loading indicator if needed
        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

window.axios.interceptors.response.use(
    (response) => {
        return response;
    },
    (error) => {
        if (error.response) {
            // Server responded with error status
            const status = error.response.status;

            switch (status) {
                case 401:
                    console.error("Unauthorized access");
                    break;
                case 403:
                    console.error("Forbidden access");
                    break;
                case 404:
                    console.error("Resource not found");
                    break;
                case 422:
                    console.error("Validation error:", error.response.data);
                    break;
                case 500:
                    console.error("Internal server error");
                    break;
                default:
                    console.error(`HTTP error ${status}:`, error.response.data);
            }
        } else if (error.request) {
            // Request was made but no response received
            console.error("Network error:", error.request);
        } else {
            // Something else happened
            console.error("Request error:", error.message);
        }

        return Promise.reject(error);
    }
);
