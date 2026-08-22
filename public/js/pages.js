const CAMPUS = { lat: 38.2885, lng: 21.7865 };

function initMap(el, options) {
  if (typeof L === "undefined") {
    el.textContent = "Ο χάρτης δεν φόρτωσε (Leaflet).";
    return null;
  }
  const map = L.map(el).setView(
    [options.lat ?? CAMPUS.lat, options.lng ?? CAMPUS.lng],
    options.zoom ?? 12
  );
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap",
    maxZoom: 19,
  }).addTo(map);
  return map;
}

function listingPhoto(item) {
  if (!item.photo_url) {
    return null;
  }
  const img = document.createElement("img");
  img.src = item.photo_url;
  img.alt = item.title;
  img.className = "listing-photo";
  return img;
}

function enhanceFilterSelect(select) {
  if (!select || select.dataset.enhanced) {
    return;
  }
  select.dataset.enhanced = "1";
  const wrap = document.createElement("div");
  wrap.className = "nice-select";
  select.parentNode.insertBefore(wrap, select);
  wrap.appendChild(select);
  select.classList.add("nice-select-native");
  select.tabIndex = -1;

  const toggle = document.createElement("button");
  toggle.type = "button";
  toggle.className = "nice-select-toggle";
  toggle.setAttribute("aria-haspopup", "listbox");
  toggle.setAttribute("aria-expanded", "false");
  const valueEl = document.createElement("span");
  valueEl.className = "nice-select-value";
  const chevron = document.createElement("span");
  chevron.className = "nice-select-chevron";
  chevron.setAttribute("aria-hidden", "true");
  chevron.innerHTML =
    '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M6 9l6 6 6-6"/></svg>';
  toggle.append(valueEl, chevron);

  const menu = document.createElement("ul");
  menu.className = "nice-select-menu";
  menu.setAttribute("role", "listbox");
  menu.hidden = true;

  function selectedOption() {
    return select.options[select.selectedIndex];
  }

  function closeMenu() {
    wrap.classList.remove("is-open");
    menu.hidden = true;
    toggle.setAttribute("aria-expanded", "false");
  }

  function sync() {
    const opt = selectedOption();
    valueEl.textContent = opt ? opt.textContent : "";
    [...menu.children].forEach((li) => {
      const on = li.dataset.value === select.value;
      li.classList.toggle("is-selected", on);
      li.setAttribute("aria-selected", on ? "true" : "false");
    });
  }

  [...select.options].forEach((opt) => {
    const li = document.createElement("li");
    li.setAttribute("role", "option");
    li.dataset.value = opt.value;
    const title = document.createElement("strong");
    title.textContent = opt.textContent;
    li.appendChild(title);
    if (opt.dataset.hint) {
      const hint = document.createElement("small");
      hint.textContent = opt.dataset.hint;
      li.appendChild(hint);
    }
    li.addEventListener("click", (e) => {
      e.stopPropagation();
      select.value = opt.value;
      select.dispatchEvent(new Event("change", { bubbles: true }));
      sync();
      closeMenu();
    });
    menu.appendChild(li);
  });

  toggle.addEventListener("click", (e) => {
    e.preventDefault();
    e.stopPropagation();
    const open = wrap.classList.contains("is-open");
    document.querySelectorAll(".nice-select.is-open").forEach((el) => {
      el.classList.remove("is-open");
      const m = el.querySelector(".nice-select-menu");
      const t = el.querySelector(".nice-select-toggle");
      if (m) {
        m.hidden = true;
      }
      if (t) {
        t.setAttribute("aria-expanded", "false");
      }
    });
    if (!open) {
      wrap.classList.add("is-open");
      menu.hidden = false;
      toggle.setAttribute("aria-expanded", "true");
    }
  });

  document.addEventListener("click", closeMenu);
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeMenu();
    }
  });

  wrap.append(toggle, menu);
  sync();
}

async function initFeed(user) {
  const cards = document.getElementById("listing-cards");
  const mapEl = document.getElementById("map");
  const err = document.querySelector("[data-error]");
  const origin = { lat: null, lng: null };
  let map;
  let originMarker;
  let radiusCircle;
  let listingLayer;

  mapEl.classList.remove("map-placeholder");
  mapEl.innerHTML = "";
  map = initMap(mapEl, CAMPUS);
  if (map) {
    listingLayer = L.layerGroup().addTo(map);
    map.on("click", (e) => {
      origin.lat = e.latlng.lat;
      origin.lng = e.latlng.lng;
      setOriginMarker(e.latlng);
      fitToSearch();
      loadListings();
    });
  }

  function setOriginMarker(latlng) {
    if (!map) {
      return;
    }
    if (originMarker) {
      originMarker.setLatLng(latlng);
    } else {
      originMarker = L.circleMarker(latlng, {
        radius: 8,
        color: "#0f766e",
        fillColor: "#0f766e",
        fillOpacity: 1,
      })
        .addTo(map)
        .bindPopup("Εδώ ψάχνεις");
    }
    syncRadiusCircle();
  }

  function syncRadiusCircle() {
    if (!map || !origin.lat) {
      if (radiusCircle) {
        map.removeLayer(radiusCircle);
        radiusCircle = null;
      }
      return;
    }
    const km = Number(document.getElementById("radius-km")?.value || 0);
    if (!km) {
      if (radiusCircle) {
        map.removeLayer(radiusCircle);
        radiusCircle = null;
      }
      return;
    }
    const meters = km * 1000;
    if (radiusCircle) {
      radiusCircle.setLatLng([origin.lat, origin.lng]);
      radiusCircle.setRadius(meters);
    } else {
      radiusCircle = L.circle([origin.lat, origin.lng], {
        radius: meters,
        color: "#0f766e",
        fillColor: "#0f766e",
        fillOpacity: 0.08,
        weight: 2,
      }).addTo(map);
    }
  }

  function fitToSearch() {
    if (!map || !origin.lat) {
      return;
    }
    if (radiusCircle) {
      map.fitBounds(radiusCircle.getBounds(), { padding: [28, 28], maxZoom: 15 });
    } else {
      map.setView([origin.lat, origin.lng], 14);
    }
  }

  function updateFilterStatus(count) {
    const el = document.getElementById("filter-status");
    const text = document.getElementById("filter-status-text");
    const box = document.getElementById("filters-box");
    const locateBtn = document.getElementById("use-my-location");
    const locateLabel = document.querySelector("[data-locate-label]");
    if (!el || !text) {
      return;
    }
    const radius = document.getElementById("radius-km")?.value;
    const limit = document.getElementById("result-limit")?.value || "20";
    const shown =
      typeof count === "number" ? ` Εμφανίζονται ${count}.` : "";
    if (!origin.lat) {
      el.classList.add("is-idle");
      box?.classList.remove("is-live");
      locateBtn?.classList.remove("is-on");
      if (locateLabel) {
        locateLabel.textContent = "Είμαι εδώ";
      }
      text.textContent =
        "Χωρίς σημείο ακόμη — φαίνονται οι πιο πρόσφατες αγγελίες. Η ακτίνα θα μετρήσει μετά το «Είμαι εδώ» ή κλικ στον χάρτη.";
      return;
    }
    el.classList.remove("is-idle");
    box?.classList.add("is-live");
    locateBtn?.classList.add("is-on");
    if (locateLabel) {
      locateLabel.textContent = "Θέση ενεργή";
    }
    if (radius) {
      text.textContent = `Ψάχνεις εντός ${radius} χλμ από το σημείο σου, μέχρι ${limit} αγγελίες.${shown}`;
    } else {
      text.textContent = `Από το σημείο σου, πρώτα οι πιο κοντινές · μέχρι ${limit} αγγελίες.${shown}`;
    }
  }

  function listingIcon(status) {
    const color = status === "inactive" ? "#a8a29e" : "#0f766e";
    return L.divIcon({
      className: "pin-icon",
      html: `<span class="pin" style="background:${color}"></span>`,
      iconSize: [18, 18],
      iconAnchor: [9, 9],
    });
  }

  function renderCards(items) {
    cards.innerHTML = "";
    if (!items.length) {
      cards.appendChild(emptyState("Δεν υπάρχουν αγγελίες για αυτά τα φίλτρα."));
      return;
    }
    items.forEach((item) => {
      const article = document.createElement("article");
      article.className = "listing-card" + (item.status === "inactive" ? " sold-out" : "");

      const photo = listingPhoto(item);
      if (photo) {
        article.appendChild(photo);
      }

      const h = document.createElement("h3");
      h.textContent = item.title;
      article.appendChild(h);

      const meta = document.createElement("p");
      meta.className = "hint";
      const bits = [
        item.cook_name,
        `${item.portions_available}/${item.portions_total} μερίδες`,
        statusLabel(item.status),
      ];
      if (item.distance_km != null) {
        bits.push(`${item.distance_km} χλμ`);
      }
      meta.textContent = bits.join(" · ");
      article.appendChild(meta);

      if (item.notes) {
        const notes = document.createElement("p");
        notes.textContent = item.notes;
        article.appendChild(notes);
      }

      const pickup = document.createElement("p");
      pickup.textContent = `${item.pickup_text} · ${formatWhen(item.pickup_time)}`;
      article.appendChild(pickup);

      if (item.allergens && item.allergens.length) {
        const tags = document.createElement("p");
        tags.className = "tags";
        item.allergens.forEach((code) => {
          tags.appendChild(allergenChip(code));
        });
        article.appendChild(tags);
      }

      const btn = document.createElement("button");
      btn.type = "button";
      const mine = item.my_request;
      if (mine === "pending") {
        article.classList.add("is-requested");
        btn.className = "btn-requested";
        btn.textContent = "Ο μάγειρας το βλέπει τώρα";
        btn.disabled = true;
      } else if (mine === "approved") {
        article.classList.add("is-accepted");
        btn.className = "btn-accepted";
        btn.textContent = "Έγινε αποδοχή — δες Αιτήματά μου";
        btn.disabled = true;
      } else {
        btn.textContent =
          item.status === "inactive" ? "Εξαντλημένη" : "Θέλω μερίδα";
        btn.disabled =
          item.status !== "active" ||
          user.role !== "student" ||
          item.cook_id === user.id;
        btn.addEventListener("click", async () => {
          showError("");
          btn.disabled = true;
          try {
            await API.createRequest(item.id);
            await refreshUser();
            article.classList.add("is-requested");
            btn.className = "btn-requested";
            btn.textContent = "Ο μάγειρας το βλέπει τώρα";
            showOk(
              "Το σύστημα ενημερώθηκε. Ο μάγειρας βλέπει τώρα το αίτημά σου και μπορεί να το αποδεχτεί ή να το απορρίψει."
            );
            await loadListings();
          } catch (e) {
            showError(e.message);
            btn.disabled = false;
          }
        });
      }
      article.appendChild(btn);
      cards.appendChild(article);
    });
  }

  function renderMarkers(items) {
    if (!listingLayer) {
      return;
    }
    listingLayer.clearLayers();
    const bounds = [];
    items.forEach((item) => {
      const marker = L.marker([item.lat, item.lng], {
        icon: listingIcon(item.status),
        opacity: item.status === "inactive" ? 0.6 : 1,
      }).bindPopup(
        `<strong>${item.title}</strong><br>${item.pickup_text}<br>${item.portions_available} μερίδες`
      );
      listingLayer.addLayer(marker);
      bounds.push([item.lat, item.lng]);
    });
    if (bounds.length && !origin.lat) {
      map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
    }
  }

  async function loadListings() {
    if (err) {
      err.hidden = true;
    }
    try {
      const radius = document.getElementById("radius-km")?.value;
      const limit = document.getElementById("result-limit")?.value;
      const items = await API.listings({
        lat: origin.lat,
        lng: origin.lng,
        radius_km: origin.lat ? radius : "",
        limit,
      });
      renderCards(items);
      renderMarkers(items);
      syncRadiusCircle();
      updateFilterStatus(items.length);
      if (map) {
        setTimeout(() => map.invalidateSize(), 50);
      }
    } catch (e) {
      showError(e.message);
    }
  }

  document.getElementById("use-my-location")?.addEventListener("click", () => {
    if (!navigator.geolocation) {
      showError("Ο browser δεν υποστηρίζει γεωτοποθεσία.");
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        origin.lat = pos.coords.latitude;
        origin.lng = pos.coords.longitude;
        if (map) {
          setOriginMarker(L.latLng(origin.lat, origin.lng));
          fitToSearch();
        }
        loadListings();
      },
      () => showError("Δεν ήταν δυνατή η ανάγνωση τοποθεσίας.")
    );
  });

  enhanceFilterSelect(document.getElementById("radius-km"));
  enhanceFilterSelect(document.getElementById("result-limit"));

  document.getElementById("radius-km")?.addEventListener("change", () => {
    syncRadiusCircle();
    fitToSearch();
    loadListings();
  });
  document.getElementById("result-limit")?.addEventListener("change", loadListings);

  await loadListings();
  setInterval(loadListings, 12000);
}

async function initCook(user) {
  const form = document.getElementById("listing-form");
  const list = document.getElementById("my-listings");
  const box = document.getElementById("allergen-box");
  const preview = document.getElementById("photo-preview");
  const latInput = form.querySelector('[name="lat"]');
  const lngInput = form.querySelector('[name="lng"]');
  const pickerEl = document.getElementById("picker-map");
  let editId = null;
  let marker;
  const start = {
    lat: Number(latInput.value) || CAMPUS.lat,
    lng: Number(lngInput.value) || CAMPUS.lng,
  };
  const pickupInput = form.querySelector('[name="pickup_time"]');
  let pickupPicker = null;
  if (pickupInput && typeof flatpickr === "function") {
    pickupPicker = flatpickr(pickupInput, {
      enableTime: true,
      time_24hr: true,
      dateFormat: "Y-m-d H:i",
      altInput: true,
      altFormat: "j F Y · H:i",
      locale:
        flatpickr.l10ns && flatpickr.l10ns.gr ? flatpickr.l10ns.gr : undefined,
      minDate: "today",
      minuteIncrement: 5,
      disableMobile: true,
      defaultHour: 13,
      defaultMinute: 0,
    });
  }

  function setPickupTime(value) {
    if (pickupPicker) {
      if (value) {
        pickupPicker.setDate(value, false);
      } else {
        pickupPicker.clear();
      }
      return;
    }
    if (pickupInput) {
      pickupInput.value = value || "";
    }
  }

  box.innerHTML = "";
  ALLERGENS.forEach((a) => {
    const lab = document.createElement("label");
    lab.className = "check allergen-chip";
    const cb = document.createElement("input");
    cb.type = "checkbox";
    cb.name = "allergens[]";
    cb.value = a.code;
    lab.appendChild(cb);
    const icon = document.createElement("span");
    icon.className = "allergen-icon";
    icon.setAttribute("aria-hidden", "true");
    icon.textContent = a.icon;
    lab.appendChild(icon);
    lab.appendChild(document.createTextNode(a.label));
    box.appendChild(lab);
  });

  pickerEl.classList.remove("map-placeholder");
  pickerEl.innerHTML = "";
  const map = initMap(pickerEl, start);
  if (map) {
    marker = L.marker([start.lat, start.lng], { draggable: true }).addTo(map);
    const sync = (latlng) => {
      latInput.value = latlng.lat.toFixed(7);
      lngInput.value = latlng.lng.toFixed(7);
    };
    sync(marker.getLatLng());
    marker.on("dragend", () => sync(marker.getLatLng()));
    map.on("click", (e) => {
      marker.setLatLng(e.latlng);
      sync(e.latlng);
    });
    setTimeout(() => map.invalidateSize(), 80);
  }

  form.querySelector('[name="photo"]')?.addEventListener("change", (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) {
      preview.hidden = true;
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      preview.src = reader.result;
      preview.hidden = false;
    };
    reader.readAsDataURL(file);
  });

  function resetForm() {
    editId = null;
    form.reset();
    form.querySelector("h2").textContent = "Νέα αγγελία";
    const submit = form.querySelector('button[type="submit"]');
    if (submit) {
      submit.textContent = "Δημοσίευση αγγελίας";
    }
    preview.hidden = true;
    setPickupTime("");
    if (marker) {
      marker.setLatLng([CAMPUS.lat, CAMPUS.lng]);
      latInput.value = CAMPUS.lat.toFixed(7);
      lngInput.value = CAMPUS.lng.toFixed(7);
    }
  }

  document.getElementById("cancel-edit")?.addEventListener("click", resetForm);

  async function loadMine() {
    const items = await API.listings({ mine: 1 });
    list.innerHTML = "";
    if (!items.length) {
      list.appendChild(emptyState("Δεν έχεις αγγελίες ακόμη."));
      return;
    }
    items.forEach((item) => {
      const card = document.createElement("article");
      card.className = "listing-card" + (item.status === "inactive" ? " sold-out" : "");
      const photo = listingPhoto(item);
      if (photo) {
        card.appendChild(photo);
      }
      const h = document.createElement("h3");
      h.textContent = item.title;
      card.appendChild(h);
      const p = document.createElement("p");
      p.className = "hint";
      p.textContent = `${statusLabel(item.status)} · ${item.portions_available}/${item.portions_total} · ${item.pickup_text}`;
      card.appendChild(p);
      if (item.allergens && item.allergens.length) {
        const tags = document.createElement("p");
        tags.className = "tags";
        item.allergens.forEach((code) => {
          tags.appendChild(allergenChip(code));
        });
        card.appendChild(tags);
      }
      if (item.status !== "deleted") {
        const edit = document.createElement("button");
        edit.type = "button";
        edit.className = "btn-secondary";
        edit.textContent = "Επεξεργασία";
        edit.addEventListener("click", () => fillForm(item));
        card.appendChild(edit);
        const del = document.createElement("button");
        del.type = "button";
        del.className = "btn-danger";
        del.textContent = "Διαγραφή";
        del.addEventListener("click", async () => {
          if (!confirm("Να κρυφτεί η αγγελία από το feed;")) {
            return;
          }
          try {
            await API.deleteListing(item.id);
            await loadMine();
          } catch (e) {
            showError(e.message);
          }
        });
        card.appendChild(del);
      }
      list.appendChild(card);
    });
  }

  function fillForm(item) {
    editId = item.id;
    form.querySelector("h2").textContent = "Επεξεργασία αγγελίας";
    const submit = form.querySelector('button[type="submit"]');
    if (submit) {
      submit.textContent = "Αποθήκευση αλλαγών";
    }
    form.querySelector('[name="title"]').value = item.title;
    form.querySelector('[name="notes"]').value = item.notes || "";
    form.querySelector('[name="pickup_text"]').value = item.pickup_text;
    form.querySelector('[name="portions_total"]').value = item.portions_total;
    setPickupTime(item.pickup_time);
    latInput.value = item.lat;
    lngInput.value = item.lng;
    if (marker) {
      marker.setLatLng([item.lat, item.lng]);
      map.setView([item.lat, item.lng], 15);
    }
    box.querySelectorAll("input[type=checkbox]").forEach((cb) => {
      cb.checked = (item.allergens || []).includes(cb.value);
    });
    if (item.photo_url) {
      preview.src = item.photo_url;
      preview.hidden = false;
    } else {
      preview.removeAttribute("src");
      preview.hidden = true;
    }
    form.scrollIntoView({ behavior: "smooth" });
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    showError("");
    showOk("");
    setBusy(form, true);
    try {
      await API.saveListing(new FormData(form), editId);
      showOk(editId ? "Η αγγελία ενημερώθηκε." : "Η αγγελία δημοσιεύτηκε.");
      resetForm();
      await loadMine();
    } catch (err) {
      showError(err.message);
    } finally {
      setBusy(form, false);
    }
  });

  await loadMine();
  await loadCookRequests();
  setInterval(loadCookRequests, 12000);
}

async function loadCookRequests() {
  const root = document.getElementById("cook-requests");
  if (!root) {
    return;
  }
  try {
    const items = await API.cookRequests();
    root.innerHTML = "";
    if (!items.length) {
      root.appendChild(emptyState("Δεν υπάρχουν αιτήματα ακόμη."));
      return;
    }
    items.forEach((req) => {
      const card = document.createElement("article");
      card.className = "card";
      const h = document.createElement("h3");
      h.textContent = `${req.listing_title} — ${req.consumer_name}`;
      card.appendChild(h);
      const p = document.createElement("p");
      p.className = "hint";
      p.textContent = `${statusLabel(req.status)} · ${formatWhen(req.created_at)}`;
      card.appendChild(p);
      const actions = document.createElement("div");
      actions.className = "btn-row";
      const addAct = (label, action, cls) => {
        const b = document.createElement("button");
        b.type = "button";
        b.textContent = label;
        if (cls) {
          b.className = cls;
        }
        b.addEventListener("click", async () => {
          try {
            await API.actRequest(req.id, action);
            await refreshUser();
            await loadCookRequests();
          } catch (e) {
            showError(e.message);
          }
        });
        actions.appendChild(b);
      };
      if (req.status === "pending") {
        addAct("Αποδοχή", "approve");
        addAct("Απόρριψη", "reject", "btn-danger");
      }
      if (req.status === "approved") {
        addAct("Παραλήφθη", "pickup");
        addAct("Δεν παραλήφθηκε", "no_show", "btn-danger");
      }
      if (actions.childNodes.length) {
        card.appendChild(actions);
      }
      root.appendChild(card);
    });
  } catch (e) {
    showError(e.message);
  }
}

function parseSqlDate(value) {
  if (!value) {
    return null;
  }
  const d = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(d.getTime()) ? null : d;
}

function formatCountdown(ms) {
  const totalSec = Math.max(0, Math.floor(ms / 1000));
  const h = Math.floor(totalSec / 3600);
  const m = Math.floor((totalSec % 3600) / 60);
  const s = totalSec % 60;
  const pad = (n) => String(n).padStart(2, "0");
  return `${pad(h)}:${pad(m)}:${pad(s)}`;
}

function paintCountdown(cd) {
  const end = parseSqlDate(cd.dataset.deadline);
  if (!end) {
    cd.classList.remove("is-urgent", "is-expired");
    cd.textContent = "Βαθμολόγησε εντός 48 ωρών από την παραλαβή.";
    return;
  }
  const left = end.getTime() - Date.now();
  cd.classList.toggle("is-urgent", left > 0 && left < 6 * 3600 * 1000);
  cd.classList.toggle("is-expired", left <= 0);
  if (left <= 0) {
    cd.textContent = "Η προθεσμία 48 ωρών έληξε — θα αφαιρεθεί 1 πόντος.";
  } else {
    cd.innerHTML = "";
    cd.append("Υπόλοιπο 48ώρου: ");
    const time = document.createElement("time");
    time.className = "countdown-time";
    time.dateTime = cd.dataset.deadline;
    time.textContent = formatCountdown(left);
    cd.appendChild(time);
  }
}

function createStarRating(selected, interactive, onPick) {
  const wrap = document.createElement("div");
  wrap.className = "star-rating" + (interactive ? " is-interactive" : "");
  wrap.setAttribute("role", interactive ? "radiogroup" : "img");
  wrap.setAttribute("aria-label", "Βαθμολογία 1 έως 5 αστέρια");
  let hover = 0;

  function paint() {
    [...wrap.children].forEach((btn, i) => {
      const n = i + 1;
      const on = hover ? n <= hover : n <= selected;
      btn.classList.toggle("is-on", on);
      btn.setAttribute("aria-checked", interactive && n === selected ? "true" : "false");
    });
  }

  for (let s = 1; s <= 5; s += 1) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "star-btn";
    btn.dataset.star = String(s);
    btn.textContent = "★";
    btn.setAttribute("aria-label", `${s} αστέρ${s === 1 ? "ι" : "ια"}`);
    if (interactive) {
      btn.setAttribute("role", "radio");
      btn.addEventListener("mouseenter", () => {
        hover = s;
        paint();
      });
      btn.addEventListener("click", () => {
        selected = s;
        hover = 0;
        paint();
        onPick(s);
      });
    } else {
      btn.tabIndex = -1;
    }
    wrap.appendChild(btn);
  }
  if (interactive) {
    wrap.addEventListener("mouseleave", () => {
      hover = 0;
      paint();
    });
  }
  paint();
  return wrap;
}

async function initMyRequests() {
  const root = document.getElementById("my-requests");
  async function load() {
    const items = await API.myRequests();
    root.innerHTML = "";
    if (!items.length) {
      root.appendChild(emptyState("Δεν έχεις αιτήματα ακόμη."));
      return;
    }
    items.forEach((req) => {
      const card = document.createElement("article");
      card.className = "card";
      const h = document.createElement("h3");
      h.textContent = req.listing_title;
      card.appendChild(h);
      const p = document.createElement("p");
      p.className = "hint";
      p.textContent = `${req.cook_name} · ${statusLabel(req.status)}`;
      card.appendChild(p);
      if (req.can_rate) {
        const cd = document.createElement("p");
        cd.className = "countdown";
        cd.dataset.deadline = req.rate_deadline || "";
        paintCountdown(cd);
        card.appendChild(cd);
        const stars = createStarRating(0, true, async (s) => {
          try {
            await API.rate(req.id, s);
            await refreshUser();
            await load();
          } catch (e) {
            showError(e.message);
          }
        });
        card.appendChild(stars);
        const hint = document.createElement("p");
        hint.className = "hint";
        hint.textContent = "Πάτησε αστέρια για βαθμολογία 1–5.";
        card.appendChild(hint);
      } else if (req.stars) {
        card.appendChild(createStarRating(req.stars, false));
        const r = document.createElement("p");
        r.className = "hint";
        r.textContent = `Η βαθμολογία σου: ${req.stars}/5`;
        card.appendChild(r);
      }
      root.appendChild(card);
    });
  }
  await load();
  setInterval(() => {
    root.querySelectorAll(".countdown[data-deadline]").forEach(paintCountdown);
  }, 1000);
}

function chartPalette() {
  return {
    teal: "#0f766e",
    tealFill: "rgba(15, 118, 110, 0.18)",
    gold: "#f59e0b",
    red: "#b91c1c",
    blue: "#2563eb",
    purple: "#7c3aed",
    muted: "#a8a29e",
    ink: "#1c1917",
  };
}

function clipLabel(text, max) {
  const s = String(text || "");
  return s.length > max ? `${s.slice(0, max - 1)}…` : s;
}

function renderAdminChart(canvas, config) {
  if (!canvas || typeof Chart === "undefined") {
    return null;
  }
  Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
  Chart.defaults.color = "#57534e";
  return new Chart(canvas, config);
}

async function initAdmin() {
  const data = await API.stats();
  document.querySelector("[data-stat-picked]").textContent = String(
    data.picked_last_month
  );
  const board = document.getElementById("leaderboard");
  board.innerHTML = "";
  if (!data.top_donors.length) {
    board.appendChild(emptyState("Δεν υπάρχουν παραλαβές ακόμη."));
  } else {
    const ol = document.createElement("ol");
    data.top_donors.forEach((d, i) => {
      const li = document.createElement("li");
      li.textContent = `${d.name} — ${d.portions} μερίδες`;
      if (i === 0) {
        li.className = "top-donor";
      }
      ol.appendChild(li);
    });
    board.appendChild(ol);
  }
  const meals = document.getElementById("top-meals");
  meals.innerHTML = "";
  if (!data.top_meals.length) {
    meals.appendChild(emptyState("Δεν υπάρχουν αξιολογήσεις ακόμη."));
  } else {
    const ol = document.createElement("ol");
    data.top_meals.forEach((m) => {
      const li = document.createElement("li");
      li.textContent = `${m.title} — ${m.avg_stars}/5 (${m.ratings_count})`;
      ol.appendChild(li);
    });
    meals.appendChild(ol);
  }

  const colors = chartPalette();
  const daily = data.picked_by_day || [];
  renderAdminChart(document.getElementById("chart-daily"), {
    type: "line",
    data: {
      labels: daily.map((row) => {
        const d = new Date(`${row.date}T00:00:00`);
        return d.toLocaleDateString("el-GR", { day: "numeric", month: "short" });
      }),
      datasets: [
        {
          label: "Παραλαβές",
          data: daily.map((row) => row.count),
          borderColor: colors.teal,
          backgroundColor: colors.tealFill,
          fill: true,
          tension: 0.3,
          pointRadius: 2,
          pointHoverRadius: 5,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } },
      },
    },
  });

  const statuses = (data.status_counts || []).filter((row) => row.count > 0);
  const statusColors = {
    pending: colors.gold,
    approved: colors.blue,
    picked_up: colors.teal,
    rejected: colors.muted,
    no_show: colors.red,
  };
  renderAdminChart(document.getElementById("chart-status"), {
    type: "doughnut",
    data: {
      labels: statuses.map((row) => statusLabel(row.status)),
      datasets: [
        {
          data: statuses.map((row) => row.count),
          backgroundColor: statuses.map((row) => statusColors[row.status] || colors.purple),
          borderWidth: 0,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: "bottom" } },
    },
  });

  const stars = data.ratings_by_stars || [];
  renderAdminChart(document.getElementById("chart-stars"), {
    type: "bar",
    data: {
      labels: stars.map((row) => "★".repeat(row.stars)),
      datasets: [
        {
          label: "Αξιολογήσεις",
          data: stars.map((row) => row.count),
          backgroundColor: [
            colors.red,
            colors.gold,
            colors.muted,
            colors.teal,
            colors.teal,
          ],
          borderRadius: 6,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } },
      },
    },
  });

  const donors = data.top_donors || [];
  renderAdminChart(document.getElementById("chart-donors"), {
    type: "bar",
    data: {
      labels: donors.map((d) => clipLabel(d.name, 18)),
      datasets: [
        {
          label: "Μερίδες",
          data: donors.map((d) => d.portions),
          backgroundColor: colors.teal,
          borderRadius: 6,
        },
      ],
    },
    options: {
      indexAxis: "y",
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0 } },
      },
    },
  });

  const topMeals = data.top_meals || [];
  renderAdminChart(document.getElementById("chart-meals"), {
    type: "bar",
    data: {
      labels: topMeals.map((m) => clipLabel(m.title, 18)),
      datasets: [
        {
          label: "Μέσος όρος",
          data: topMeals.map((m) => m.avg_stars),
          backgroundColor: colors.gold,
          borderRadius: 6,
        },
      ],
    },
    options: {
      indexAxis: "y",
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { beginAtZero: true, max: 5, ticks: { stepSize: 1 } },
      },
    },
  });
}
