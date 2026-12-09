// Radarr – Ajouter la sélection (Manifest V3, Brave / Chromium)

const MENU_ADD = "radarr-add";
const MENU_SEARCH = "radarr-search";

chrome.runtime.onInstalled.addListener(async () => {
  await chrome.contextMenus.removeAll();
  chrome.contextMenus.create({
    id: MENU_ADD,
    title: "Ajouter « %s » à Radarr",
    contexts: ["selection"],
  });
  chrome.contextMenus.create({
    id: MENU_SEARCH,
    title: "Rechercher « %s » dans Radarr",
    contexts: ["selection"],
  });
  const { radarrUrl, apiKey } = await chrome.storage.sync.get(["radarrUrl", "apiKey"]);
  if (!radarrUrl || !apiKey) chrome.runtime.openOptionsPage();
});

chrome.contextMenus.onClicked.addListener(async (info) => {
  const term = (info.selectionText || "").trim().replace(/\s+/g, " ");
  if (!term) return;
  try {
    const cfg = await getConfig();
    if (info.menuItemId === MENU_SEARCH) {
      await chrome.tabs.create({ url: `${cfg.baseUrl}/add/new?term=${encodeURIComponent(term)}` });
    } else if (info.menuItemId === MENU_ADD) {
      await addMovie(cfg, term);
    }
  } catch (err) {
    notify("Radarr – erreur", err.message || String(err));
  }
});

// ---------------------------------------------------------------- config

async function getConfig() {
  const s = await chrome.storage.sync.get([
    "radarrUrl", "apiKey", "rootFolderPath", "qualityProfileId", "monitored", "searchOnAdd", "minimumAvailability",
  ]);
  if (!s.radarrUrl || !s.apiKey) {
    chrome.runtime.openOptionsPage();
    throw new Error("Configure d'abord l'URL et la clé API de Radarr.");
  }
  return {
    baseUrl: s.radarrUrl.replace(/\/+$/, ""),
    apiKey: s.apiKey,
    rootFolderPath: s.rootFolderPath || "",
    qualityProfileId: s.qualityProfileId ? Number(s.qualityProfileId) : null,
    monitored: s.monitored !== false,
    searchOnAdd: s.searchOnAdd !== false,
    minimumAvailability: s.minimumAvailability || "released",
  };
}

async function api(cfg, path, options = {}) {
  let res;
  try {
    res = await fetch(`${cfg.baseUrl}/api/v3${path}`, {
      ...options,
      headers: { "X-Api-Key": cfg.apiKey, "Content-Type": "application/json", ...(options.headers || {}) },
    });
  } catch (e) {
    throw new Error(`Radarr injoignable (${cfg.baseUrl}). Vérifie l'URL, le réseau et l'autorisation d'accès accordée à l'extension.`);
  }
  if (res.status === 401) throw new Error("Clé API refusée par Radarr (401).");
  if (!res.ok) {
    let detail = "";
    try {
      const body = await res.json();
      detail = Array.isArray(body) ? body.map((b) => b.errorMessage).filter(Boolean).join(" ; ") : body.message || "";
    } catch { /* corps non JSON */ }
    throw new Error(`Radarr a répondu ${res.status}${detail ? " : " + detail : ""}`);
  }
  return res.json();
}

// ------------------------------------------------------------------ ajout

async function addMovie(cfg, term) {
  const results = await api(cfg, `/movie/lookup?term=${encodeURIComponent(term)}`);
  if (!Array.isArray(results) || results.length === 0) {
    notify("Radarr", `Aucun film trouvé pour « ${term} ».`);
    return;
  }
  const movie = results[0];
  const label = `${movie.title}${movie.year ? " (" + movie.year + ")" : ""}`;

  if (movie.id) {
    notify("Radarr", `${label} est déjà dans ta bibliothèque.`);
    return;
  }

  const [profiles, folders] = await Promise.all([api(cfg, "/qualityprofile"), api(cfg, "/rootfolder")]);
  const profile = profiles.find((p) => p.id === cfg.qualityProfileId) || profiles[0];
  const folder = folders.find((f) => f.path === cfg.rootFolderPath) || folders[0];
  if (!profile) throw new Error("Aucun profil de qualité défini dans Radarr.");
  if (!folder) throw new Error("Aucun dossier racine défini dans Radarr.");

  await api(cfg, "/movie", {
    method: "POST",
    body: JSON.stringify({
      title: movie.title,
      tmdbId: movie.tmdbId,
      year: movie.year,
      titleSlug: movie.titleSlug,
      images: movie.images,
      qualityProfileId: profile.id,
      rootFolderPath: folder.path,
      monitored: cfg.monitored,
      minimumAvailability: cfg.minimumAvailability,
      addOptions: { searchForMovie: cfg.searchOnAdd },
    }),
  });
  notify("Radarr – film ajouté", label);
}

function notify(title, message) {
  chrome.notifications.create({
    type: "basic",
    iconUrl: chrome.runtime.getURL("icons/icon128.png"),
    title,
    message,
  });
}
