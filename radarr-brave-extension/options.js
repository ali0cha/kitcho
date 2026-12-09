const $ = (id) => document.getElementById(id);
const status = (msg, ok = true) => { $("status").textContent = msg; $("status").className = ok ? "ok" : "err"; };

const normUrl = () => $("radarrUrl").value.trim().replace(/\/+$/, "");

async function ensurePermission(url) {
  const origin = new URL(url).origin + "/*";
  if (await chrome.permissions.contains({ origins: [origin] })) return true;
  return chrome.permissions.request({ origins: [origin] }); // doit être appelé depuis un clic
}

function fill(select, items, value) {
  const first = select.options[0];
  select.replaceChildren(first);
  for (const [val, label] of items) select.add(new Option(label, val));
  select.value = value || "";
}

async function loadLists(saved = {}) {
  const base = normUrl(), key = $("apiKey").value.trim();
  if (!base || !key) return status("Renseigne l'URL et la clé API.", false);
  try {
    if (!(await ensurePermission(base))) return status("Accès à ce serveur refusé.", false);
    const get = async (p) => {
      const r = await fetch(`${base}/api/v3${p}`, { headers: { "X-Api-Key": key } });
      if (r.status === 401) throw new Error("Clé API refusée (401).");
      if (!r.ok) throw new Error(`Réponse ${r.status}`);
      return r.json();
    };
    const [folders, profiles] = await Promise.all([get("/rootfolder"), get("/qualityprofile")]);
    fill($("rootFolderPath"), folders.map((f) => [f.path, f.path]), saved.rootFolderPath);
    fill($("qualityProfileId"), profiles.map((p) => [String(p.id), p.name]), saved.qualityProfileId && String(saved.qualityProfileId));
    status("Connexion OK.");
  } catch (e) {
    status(`Échec : ${e.message}`, false);
  }
}

async function restore() {
  const s = await chrome.storage.sync.get(null);
  $("radarrUrl").value = s.radarrUrl || "";
  $("apiKey").value = s.apiKey || "";
  $("minimumAvailability").value = s.minimumAvailability || "released";
  $("monitored").checked = s.monitored !== false;
  $("searchOnAdd").checked = s.searchOnAdd !== false;
  if (s.radarrUrl && s.apiKey && (await chrome.permissions.contains({ origins: [new URL(s.radarrUrl).origin + "/*"] }))) {
    loadLists(s);
  }
}

$("load").addEventListener("click", () => loadLists({
  rootFolderPath: $("rootFolderPath").value, qualityProfileId: $("qualityProfileId").value,
}));

$("save").addEventListener("click", async () => {
  const radarrUrl = normUrl();
  try { new URL(radarrUrl); } catch { return status("URL invalide.", false); }
  if (!(await ensurePermission(radarrUrl))) return status("Accès à ce serveur refusé.", false);
  await chrome.storage.sync.set({
    radarrUrl,
    apiKey: $("apiKey").value.trim(),
    rootFolderPath: $("rootFolderPath").value,
    qualityProfileId: $("qualityProfileId").value,
    minimumAvailability: $("minimumAvailability").value,
    monitored: $("monitored").checked,
    searchOnAdd: $("searchOnAdd").checked,
  });
  status("Enregistré.");
});

restore();
