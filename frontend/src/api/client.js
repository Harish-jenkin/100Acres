import axios from 'axios';

// Dev: Vite proxies /api to Laravel (:8000). Prod: same-origin /api/v1.
// VITE_API_URL is the absolute host for /storage media links in dev only.
export const API_BASE = import.meta.env.VITE_API_BASE || '/api/v1';
export const API_URL = import.meta.env.VITE_API_URL || ''; // '' = same origin

const api = axios.create({
  baseURL: API_BASE,
  headers: { Accept: 'application/json' },
});

// Attach token
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// Global error normalization: { success:false, message, errors }
api.interceptors.response.use(
  (res) => res.data,
  (err) => {
    const data = err.response?.data;
    const error = {
      status: err.response?.status || 0,
      message: data?.message || 'Network error. Please try again.',
      errors: data?.errors || {},
    };
    if (error.status === 401) {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
    }
    return Promise.reject(error);
  }
);

export default api;
