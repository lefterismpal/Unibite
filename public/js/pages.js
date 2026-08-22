const CAMPUS = { lat: 37.978, lng: 23.783 };

function initMap(el, options) {
  if (typeof L === "undefined") {
    el.textContent = "Ο χάρτης δεν φόρτωσε (Leaflet).";
    return null;
  }
  const map = L.map(el).setView(
    [options.lat ?? CAMPUS.lat, options.lng ?? CAMPUS.lng],
    options.zoom ?? 14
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

async function initFeed(user) {
  const cards = document.getElementById("listing-cards");
  const mapEl = document.getElementById("map");
  const err = document.querySelector("[data-error]");
  const origin = { lat: null, lng: null };
  let map;
  let originMarker;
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
        .bindPopup("Σημείο αναφοράς");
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
          const tag = document.createElement("span");
          tag.className = "tag";
          tag.textContent = allergenLabel(code);
          tags.appendChild(tag);
        });
        article.appendChild(tags);
      }

      const btn = document.createElement("button");
      btn.type = "button";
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
          showOk("Το αίτημα στάλθηκε στον μάγειρα.");
          await loadListings();
        } catch (e) {
          showError(e.message);
          btn.disabled = false;
        }
      });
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
          map.setView([origin.lat, origin.lng], 14);
          setOriginMarker(L.latLng(origin.lat, origin.lng));
        }
        loadListings();
      },
      () => showError("Δεν ήταν δυνατή η ανάγνωση τοποθεσίας.")
    );
  });

  document.getElementById("radius-km")?.addEventListener("change", loadListings);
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

  box.innerHTML = "";
  ALLERGENS.forEach((a) => {
    const lab = document.createElement("label");
    lab.className = "check";
    const cb = document.createElement("input");
    cb.type = "checkbox";
    cb.name = "allergens[]";
    cb.value = a.code;
    lab.appendChild(cb);
    lab.appendChild(document.createTextNode(" " + a.label));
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
    preview.hidden = true;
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
    form.querySelector('[name="title"]').value = item.title;
    form.querySelector('[name="notes"]').value = item.notes || "";
    form.querySelector('[name="pickup_text"]').value = item.pickup_text;
    form.querySelector('[name="portions_total"]').value = item.portions_total;
    const dt = String(item.pickup_time).replace(" ", "T").slice(0, 16);
    form.querySelector('[name="pickup_time"]').value = dt;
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
        const row = document.createElement("div");
        row.className = "btn-row";
        for (let s = 1; s <= 5; s += 1) {
          const b = document.createElement("button");
          b.type = "button";
          b.className = "btn-secondary";
          b.textContent = `${s}★`;
          b.addEventListener("click", async () => {
            try {
              await API.rate(req.id, s);
              await refreshUser();
              await load();
            } catch (e) {
              showError(e.message);
            }
          });
          row.appendChild(b);
        }
        const hint = document.createElement("p");
        hint.className = "hint";
        hint.textContent = "Βαθμολόγησε εντός 48 ωρών, αλλιώς χάνεις 1 πόντο.";
        card.appendChild(hint);
        card.appendChild(row);
      } else if (req.stars) {
        const r = document.createElement("p");
        r.textContent = `Η βαθμολογία σου: ${req.stars}/5`;
        card.appendChild(r);
      }
      root.appendChild(card);
    });
  }
  await load();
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
}
