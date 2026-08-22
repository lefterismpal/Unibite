document.querySelectorAll("form").forEach((form) => {
  form.addEventListener("submit", (e) => {
    e.preventDefault();
  });
});

function showError(message, root = document) {
  const el = root.querySelector("[data-error]");
  if (!el) {
    return;
  }
  el.hidden = !message;
  el.textContent = message || "";
}

function showOk(message, root = document) {
  const el = root.querySelector("[data-ok]");
  if (!el) {
    return;
  }
  el.hidden = !message;
  el.textContent = message || "";
}

function homeFor(user) {
  return user.role === "admin" ? "admin.html" : "feed.html";
}

function roleLabel(role) {
  return role === "admin" ? "Διαχειριστής" : "Φοιτητής";
}

function applyUser(user) {
  document.querySelectorAll("[data-credits]").forEach((el) => {
    el.textContent = String(user.credits);
  });
  document.querySelectorAll("[data-user-name]").forEach((el) => {
    el.textContent = user.name || "";
  });
  document.querySelectorAll("[data-user-role]").forEach((el) => {
    el.textContent = roleLabel(user.role);
  });
  document.querySelectorAll("[data-user-initial]").forEach((el) => {
    const name = String(user.name || "?").trim();
    el.textContent = name.charAt(0).toUpperCase();
  });
  document.querySelectorAll("[data-whoami]").forEach((el) => {
    el.hidden = false;
    el.title = user.email || "";
  });
  document.querySelectorAll("[data-admin-only]").forEach((el) => {
    el.hidden = user.role !== "admin";
  });
}

function setBusy(form, busy) {
  form.querySelectorAll("button[type='submit']").forEach((btn) => {
    btn.disabled = busy;
  });
}

function wireLogout() {
  document.querySelectorAll("[data-logout]").forEach((btn) => {
    btn.addEventListener("click", async (e) => {
      e.preventDefault();
      try {
        await API.logout();
      } finally {
        window.location.href = "index.html";
      }
    });
  });
}

async function refreshUser() {
  const user = await API.me();
  applyUser(user);
  return user;
}

async function requireSession() {
  try {
    const user = await API.me();
    applyUser(user);
    if (
      window.location.pathname.endsWith("admin.html") &&
      user.role !== "admin"
    ) {
      window.location.href = "feed.html";
      return user;
    }
    return user;
  } catch (err) {
    if (err.status === 401 || err.status === 0) {
      window.location.href = "index.html";
    }
    throw err;
  }
}

function emptyState(text) {
  const p = document.createElement("p");
  p.className = "hint";
  p.textContent = text;
  return p;
}

function formatWhen(value) {
  if (!value) {
    return "";
  }
  const d = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(d.getTime())) {
    return value;
  }
  return d.toLocaleString("el-GR", {
    day: "2-digit",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function statusLabel(status) {
  return (
    {
      active: "Ενεργή",
      inactive: "Εξαντλημένη",
      deleted: "Ληγμένη / διεγραμμένη",
      pending: "Σε αναμονή",
      approved: "Αποδεκτό",
      rejected: "Απορρίφθηκε",
      picked_up: "Παραλήφθηκε",
      no_show: "Δεν παραλήφθηκε",
    }[status] || status
  );
}

if (window.location.protocol === "file:") {
  showError(
    "Μην ανοίγεις το αρχείο απευθείας. Πήγαινε στο http://localhost/unibite/public/"
  );
}

const loginForm = document.getElementById("login-form");
const registerForm = document.getElementById("register-form");

if (loginForm || registerForm) {
  API.me()
    .then((user) => {
      window.location.href = homeFor(user);
    })
    .catch(() => {});
}

if (loginForm) {
  const demos = [
    ["Admin", "admin@unibite.local", "admin"],
    ["Νίκος (μάγειρας)", "cook@unibite.local", "cook"],
    ["Μαρία", "student@unibite.local", "a"],
    ["Γιώργος", "giorgos@unibite.local", "b"],
    ["Ελένη", "eleni@unibite.local", "c"],
    ["Κώστας", "kostas@unibite.local", "d"],
    ["Αλεξάνδρα", "alexandra@unibite.local", "e"],
    ["Πέτρος", "petros@unibite.local", "f"],
    ["Σοφία", "sofia@unibite.local", "g"],
    ["Δημήτρης", "dimitris@unibite.local", "h"],
    ["Άννα", "anna@unibite.local", "i"],
  ];
  const demoBox = document.getElementById("demo-accounts");
  if (demoBox) {
    demos.forEach(([label, email, tone]) => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = `demo-chip demo-chip-${tone}`;
      btn.textContent = label;
      btn.addEventListener("click", () => {
        demoBox.querySelectorAll(".demo-chip").forEach((el) => {
          el.classList.remove("is-picked");
        });
        btn.classList.add("is-picked");
        loginForm.querySelector('[name="email"]').value = email;
        loginForm.querySelector('[name="password"]').value = "password";
        loginForm.querySelector('[name="email"]').focus();
      });
      demoBox.appendChild(btn);
    });
  }

  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    showError("");
    const data = new FormData(loginForm);
    setBusy(loginForm, true);
    try {
      const user = await API.login({
        email: String(data.get("email") || "").trim(),
        password: String(data.get("password") || ""),
      });
      window.location.replace(homeFor(user));
    } catch (err) {
      showError(err.message || "Αποτυχία σύνδεσης");
    } finally {
      setBusy(loginForm, false);
    }
  });
}

if (registerForm) {
  registerForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    showError("");
    const data = new FormData(registerForm);
    setBusy(registerForm, true);
    try {
      const user = await API.register({
        name: String(data.get("name") || "").trim(),
        email: String(data.get("email") || "").trim(),
        password: String(data.get("password") || ""),
      });
      window.location.replace(homeFor(user));
    } catch (err) {
      showError(err.message || "Αποτυχία εγγραφής");
    } finally {
      setBusy(registerForm, false);
    }
  });
}

if (!loginForm && !registerForm) {
  requireSession().then((user) => {
    wireLogout();
    const page = document.body.dataset.page;
    if (page === "feed" && typeof initFeed === "function") {
      initFeed(user);
    }
    if (page === "cook" && typeof initCook === "function") {
      initCook(user);
    }
    if (page === "requests" && typeof initMyRequests === "function") {
      initMyRequests(user);
    }
    if (page === "admin" && typeof initAdmin === "function") {
      initAdmin(user);
    }
  });
}
