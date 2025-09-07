import axios from "axios";

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || "http://localhost",
  timeout: 10000, // Increased for weather API calls
  headers: {
    "Content-Type": "application/json",
    Accept: "application/json",
    "X-API-Key": import.meta.env.VITE_WEATHER_API_KEY,
  },
});

// Add response interceptor for consistent error handling
api.interceptors.response.use(
  (response) => response,
  (error) => {
    console.error("API Error:", error.response?.data || error.message);
    return Promise.reject(error);
  }
);
