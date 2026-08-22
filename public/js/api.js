function apiBase() {
  const path = window.location.pathname.replace(/\\/g, "/");
  const withSlash = path.indexOf("/public/");
  if (withSlash !== -1) {
    return `${path.slice(0, withSlash)}/api`;
  }
  if (path.endsWith("/public")) {
    return `${path.slice(0, -"/public".length)}/api`;
  }
  return "/unibite/api";
}

async function fetchJson(url, options = {}) {
  const isForm = typeof FormData !== "undefined" && options.body instanceof FormData;
  const headers = {
    Accept: "application/json",
    ...(options.headers || {}),
  };
  if (options.body && !isForm && !headers["Content-Type"]) {
    headers["Content-Type"] = "application/json";
  }

  let res;
  try {
    res = await fetch(url, {
      credentials: "same-origin",
      ...options,
      headers,
    });
  } catch (err) {
    const failed = new Error(
      "Δεν συνδέθηκε με τον server. Άνοιξε: http://localhost/unibite/public/"
    );
    failed.status = 0;
    failed.cause = err;
    throw failed;
  }

  const text = await res.text();
  let data = {};
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = {};
    }
  }
  if (!res.ok) {
    const err = new Error(data.error || `Σφάλμα ${res.status}`);
    err.status = res.status;
    err.payload = data;
    throw err;
  }
  return data;
}

const API_BASE = apiBase();

function withQuery(path, params) {
  const qs = new URLSearchParams();
  Object.entries(params || {}).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== "") {
      qs.set(key, String(value));
    }
  });
  const s = qs.toString();
  return s ? `${path}?${s}` : path;
}

const API = {
  login: (body) =>
    fetchJson(`${API_BASE}/auth/login.php`, {
      method: "POST",
      body: JSON.stringify(body),
    }),
  register: (body) =>
    fetchJson(`${API_BASE}/auth/register.php`, {
      method: "POST",
      body: JSON.stringify(body),
    }),
  logout: () => fetchJson(`${API_BASE}/auth/logout.php`, { method: "POST" }),
  me: () => fetchJson(`${API_BASE}/auth/me.php`),
  listings: (params) => fetchJson(withQuery(`${API_BASE}/listings.php`, params)),
  listing: (id) => fetchJson(`${API_BASE}/listings.php?id=${id}`),
  saveListing: (formData, id) =>
    fetchJson(
      id ? `${API_BASE}/listings.php?id=${id}` : `${API_BASE}/listings.php`,
      { method: "POST", body: formData }
    ),
  deleteListing: (id) =>
    fetchJson(`${API_BASE}/listings.php?id=${id}&action=delete`, {
      method: "POST",
    }),
  myRequests: () => fetchJson(`${API_BASE}/requests.php`),
  cookRequests: () => fetchJson(`${API_BASE}/requests.php?cook=1`),
  createRequest: (listingId) =>
    fetchJson(`${API_BASE}/requests.php`, {
      method: "POST",
      body: JSON.stringify({ listing_id: listingId }),
    }),
  actRequest: (id, action) =>
    fetchJson(`${API_BASE}/requests.php?id=${id}&action=${action}`, {
      method: "POST",
    }),
  rate: (requestId, stars) =>
    fetchJson(`${API_BASE}/ratings.php`, {
      method: "POST",
      body: JSON.stringify({ request_id: requestId, stars }),
    }),
  stats: () => fetchJson(`${API_BASE}/stats.php`),
};
