// const API_BASE = 'http://127.0.0.1:8001/api';
const API_BASE = 'https://api-sgrh-backend.azurewebsites.net/api';
const TOKEN_KEY = 'sgrh_token';

function saveToken(token) {
  localStorage.setItem(TOKEN_KEY, token);
}

function getTokenFromStorage() {
  return localStorage.getItem(TOKEN_KEY);
}

function removeToken() {
  localStorage.removeItem(TOKEN_KEY);
}

function parseJwt(token) {
  try {
    const parts = token.split('.');
    if (parts.length < 2) return null;
    const b64 = parts[1].replace(/-/g, '+').replace(/_/g, '/');
    const padded = b64 + '='.repeat((4 - (b64.length % 4)) % 4);
    const json = decodeURIComponent(
      atob(padded)
        .split('')
        .map((c) => '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2))
        .join('')
    );
    return JSON.parse(json);
  } catch (e) {
    return null;
  }
}

function isTokenExpired(token) {
  const payload = parseJwt(token);
  if (!payload || !payload.exp) return true;
  const now = Math.floor(Date.now() / 1000);
  // treat token as expired if within 30 seconds of expiry
  return payload.exp <= now + 30;
}

async function login(email = 'integraciones_rrhh@cultura.gob.do', password = 'password') {
  const res = await fetch(`${API_BASE}/admin/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password }),
  });

  if (!res.ok) {
    const text = await res.text();
    throw new Error(`Login failed: ${res.status} ${text}`);
  }

  const data = await res.json();
  if (!data || !data.token) throw new Error('Login response did not include token');
  saveToken(data.token);
  return data.token;
}

async function fetchWithAuth(url, token) {
  return fetch(url, {
    headers: {
      Authorization: `Bearer ${token}`,
    },
  });
}

async function getDepartments() {
  let token = getTokenFromStorage();

  if (!token || isTokenExpired(token)) {
    token = await login();
  }

  let res = await fetchWithAuth(`${API_BASE}/admin/departments?per_page=80`, token);

  if (res.status === 401) {
    // token may be invalid/expired server-side — remove and retry once
    removeToken();
    token = await login();
    res = await fetchWithAuth(`${API_BASE}/admin/departments?per_page=80`, token);
    if (res.status === 401) {
      const txt = await res.text();
      throw new Error(`Unauthorized after re-login: ${res.status} ${txt}`);
    }
  }

  if (!res.ok) {
    const txt = await res.text();
    throw new Error(`Failed to fetch departments: ${res.status} ${txt}`);
  }

  return await res.json();
}

async function getDepartmentById(id) {
  let token = getTokenFromStorage();

  if (!token || isTokenExpired(token)) {
    token = await login();
  }

  let res = await fetchWithAuth(`${API_BASE}/admin/departments/${id}`, token);

  if (res.status === 401) {
    // token may be invalid/expired server-side — remove and retry once
    removeToken();
    token = await login();
    res = await fetchWithAuth(`${API_BASE}/admin/departments/${id}`, token);
    if (res.status === 401) {
      const txt = await res.text();
      throw new Error(`Unauthorized after re-login: ${res.status} ${txt}`);
    }
  }

  if (!res.ok) {
    const txt = await res.text();
    throw new Error(`Failed to fetch department: ${res.status} ${txt}`);
  }

  return await res.json();
}

export default {
  login,
  getDepartments,
  getDepartmentById,
};
