// frontend/src/config/api.js

const BASE_URL = import.meta.env.VITE_API_BASE_URL || "http://192.168.50.14:5000";
const BASE_LEADS = import.meta.env.VITE_API_LEADS || "http://192.168.10.149:5000";

export const API_ROUTES = {
  // ========== BLOGS ==========
  BLOGS: `${BASE_URL}/api/blogs`,
  BLOG: (id) => `${BASE_URL}/api/blogs/${id}`,

  // ========== LEADS ==========
  LEADS: `${BASE_LEADS}/api/leads`,
  LEAD: (id) => `${BASE_LEADS}/api/leads/${id}`,
  LEADS_COUNT: `${BASE_LEADS}/api/leads/count`,
  LEADS_STREAM: `${BASE_LEADS}/api/leads/stream`,
  LEAD_READ: (id) => `${BASE_LEADS}/api/leads/${id}/read`,

  // ========== ZIP ==========
  ZIP: (zip) => `${BASE_URL}/api/zip/${zip}`,
  ZIP_SEARCH: `${BASE_URL}/api/zip/search`,

  // ========== AUTH ==========
  LOGIN: `${BASE_URL}/api/login`,
  REGISTER: `${BASE_URL}/api/register`,
  ME: `${BASE_URL}/api/me`,
  LOGOUT: `${BASE_URL}/api/logout`,
};

export default API_ROUTES;