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
  let res;
  try {
    res = await fetch(url, {
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        ...(options.body
          ? { "Content-Type": "application/json" }
          : {}),
        ...(options.headers || {}),
      },
      ...options,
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
  logout: () =>
    fetchJson(`${API_BASE}/auth/logout.php`, { method: "POST" }),
  me: () => fetchJson(`${API_BASE}/auth/me.php`),
};
