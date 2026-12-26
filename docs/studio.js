import { samples, render, sizes, cost } from "./campaign.js";
import { parsePrice } from "./money.js";
import { normalizeHex } from "./brand.js";
const $ = (id) => document.getElementById(id);
const words = {
  lock: "Keep brand across products|Conserver la marque et la couleur|الاحتفاظ بالعلامة واللون",
  studio: "Studio|Studio|الاستوديو",
  drafts: "Drafts|Brouillons|المسودات",
  save: "Save draft|Enregistrer|حفظ",
  export: "Export PNG|Exporter PNG|تصدير PNG",
  kicker: "Workspace|Espace de travail|مساحة العمل",
  catalog: "Products|Produits|المنتجات",
  upload: "Add a photo|Ajouter une photo|إضافة صورة",
  sample: "Sample collection|Collection démo|مجموعة تجريبية",
  device: "Local preview|Aperçu local|معاينة محلية",
  properties: "Campaign|Campagne|الحملة",
  custom: "Customize|Personnaliser|تخصيص",
  design: "Design|Visuel|التصميم",
  copy: "Caption|Légende|المنشور",
  brand: "Brand|Marque|العلامة التجارية",
  headline: "Headline|Titre|العنوان",
  line: "Supporting text|Accroche|نص إضافي",
  price: "Price|Prix|الثمن",
  currency: "Currency|Devise|العملة",
  cta: "Call to action|Appel à l’action|دعوة للعمل",
  palette: "Brand color|Couleur de marque|لون العلامة",
  crop: "Photo focus|Cadrage|تأطير الصورة",
  reset: "Restore sample|Rétablir le modèle|استعادة النموذج",
  tone: "Writing style|Style de rédaction|أسلوب الكتابة",
  caption: "Post text|Texte du post|نص المنشور",
  clipboard: "Copy caption|Copier la légende|نسخ النص",
  regen: "Rebuild from design|Recréer à partir du visuel|تحديث من التصميم",
  note: "Captions use local writing templates. Rebuild after editing your design to replace custom text.|Les légendes suivent des modèles locaux. Recréer la légende remplace le texte personnalisé.|يستخدم النص قوالب محلية. التحديث يستبدل النص المخصص.",
  local:
    "Only saved in this browser. Clearing site data removes drafts.|Enregistrement dans ce navigateur uniquement. Effacer les données du site supprime les brouillons.|تُحفظ هنا فقط وتُحذف عند مسح بيانات المتصفح.",
  empty:
    "Save a draft to revisit it here.|Enregistrez une création pour la retrouver ici.|احفظ تصميماً للعودة إليه هنا.",
  open: "Open|Ouvrir|فتح",
  remove: "Delete|Supprimer|حذف",
  confirmed: "Delete this draft?|Supprimer ce brouillon ?|حذف هذه المسودة؟",
  saved: "Draft saved locally|Brouillon enregistré|تم الحفظ",
  failed:
    "Storage unavailable or full. Export a PNG instead.|Stockage indisponible ou saturé. Exportez le PNG.|التخزين غير متاح. صدّر الصورة.",
  bad: "Choose a JPEG, PNG or WebP under 10 MB.|Choisissez une image JPEG, PNG ou WebP de moins de 10 Mo.|اختر صورة أصغر من 10 ميغابايت.",
  portrait: "Portrait|Portrait|عمودي",
  square: "Square|Carré|مربع",
  story: "Story|Story|قصة",
  studio1: "Maison|Maison|كلاسيكي",
  studio2: "Cover|Affiche|غلاف",
  studio3: "Gallery|Galerie|معرض",
  simple: "Direct|Direct|مباشر",
  soft: "Editorial|Éditorial|تحريري",
  bold: "Launch|Lancement|إطلاق",
  default: "Discover now|Découvrir|اكتشف الآن",
  undo: "Undo|Annuler|تراجع",
  redo: "Redo|Rétablir|إعادة",
  copied: "Caption copied|Légende copiée|تم النسخ",
  error:
    "Enter a positive price or leave it blank.|Indiquez un prix positif ou laissez le champ vide.|أدخل ثمناً موجباً أو اتركه فارغاً.",
  loading:
    "Image unavailable. Pick another photo.|Image indisponible. Choisissez une autre photo.|الصورة غير متاحة.",
  select: "Select a custom color|Choisir une couleur|اختيار لون",
  close: "Close|Fermer|إغلاق",
};
const langs = ["en", "fr", "ar"],
  fieldIds = [
    "brand",
    "title",
    "line",
    "price",
    "currency",
    "cta",
    "focus",
    "tone",
  ];
const symbols = {
  undo: "M9 5L4 10l5 5M4 10h10a6 6 0 0 1 0 12",
  redo: "M15 5l5 5-5 5m5-5H10a6 6 0 0 0 0 12",
  plus: "M12 4v16M4 12h16",
  down: "M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5",
  bookmark: "M6 4h12v17l-6-4-6 4z",
};
for (const el of document.querySelectorAll("[data-icon]"))
  el.innerHTML =
    '<svg aria-hidden="true" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="' +
    symbols[el.dataset.icon] +
    '"/></svg>';
let lang = new URLSearchParams(location.search).get("lang");
if (!langs.includes(lang)) lang = "en";
const tr = (s) => s.split("|")[langs.indexOf(lang)] || s.split("|")[0],
  t = (id) => tr(words[id]);
function product(i) {
  const [file, brand, en, lines, price, color, , ar, fr] = samples[i];
  return {
    i,
    brand,
    title: lang === "ar" ? ar : lang === "fr" && fr ? fr : en,
    line: tr(lines),
    price,
    color,
    currency: "MAD",
    cta: t("default"),
    style: 0,
    format: 0,
    focus: 50,
    tone: "simple",
    caption: null,
    src: "images/" + file + ".webp",
  };
}
let state = product(0),
  past = [],
  future = [],
  current = null,
  ready = false,
  timer,
  db,
  customDraft;
function toast(str) {
  $("msg").textContent = str;
  $("msg").hidden = false;
  clearTimeout(timer);
  timer = setTimeout(() => ($("msg").hidden = true), 3500);
}
function button(parent, text, click) {
  const b = document.createElement("button");
  b.textContent = text;
  b.onclick = click;
  $(parent).append(b);
  return b;
}
function pressed(btn, on) {
  btn.classList.toggle("chosen", on);
  btn.setAttribute("aria-pressed", String(on));
}
function stash() {
  past.push({ ...state });
  if (past.length > 32) past.shift();
  future = [];
}
function update(values) {
  stash();
  Object.assign(state, values);
  sync();
}
function step(a, b) {
  if (!a.length) return;
  b.push({ ...state });
  state = a.pop();
  sync();
}
$("undo").onclick = () => step(past, future);
$("redo").onclick = () => step(future, past);
function localize() {
  document.documentElement.lang = lang;
  document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
  $("lang").value = lang;
  document
    .querySelectorAll("[data-i]")
    .forEach((el) => (el.textContent = t(el.dataset.i)));
  for (let key of ["save", "export", "undo", "redo", "upload", "close"]) {
    $(key).setAttribute("aria-label", t(key));
    $(key).title = t(key);
  }
  for (let key of ["samples", "formats", "styles", "tone"])
    $(key).replaceChildren();
  samples.forEach((p, i) => {
    const label = tr(p[6]),
      b = button("samples", "", () => {
        const kit = $("lock").checked
          ? {
              brand: state.brand,
              color: state.color,
              cta: state.cta,
              currency: state.currency,
            }
          : {};
        update({
          ...product(i),
          ...kit,
          format: state.format,
          style: state.style,
        });
      });
    b.title = label;
    let img = new Image();
    img.alt = "";
    img.src = "images/" + p[0] + ".webp";
    const sp = document.createElement("span");
    sp.textContent = label;
    b.setAttribute("aria-label", label);
    b.append(img, sp);
  });
  ["portrait", "square", "story"].forEach((x, i) =>
    button("formats", t(x), () => update({ format: i })),
  );
  ["studio1", "studio2", "studio3"].forEach((x, i) => {
    const b = button("styles", t(x), () => update({ style: i }));
    b.prepend(document.createElement("canvas"));
  });
  ["simple", "soft", "bold"].forEach((x) => $("tone").add(new Option(t(x), x)));
}
$("lang").onchange = () => {
  const prev = product(state.i);
  lang = $("lang").value;
  const next = product(state.i);
  for (const key of ["line", "title", "cta"])
    if (state[key] === prev[key]) state[key] = next[key];
  localize();
  sync();
};
function suggest() {
  const s = state,
    detail = [s.title, cost(s, lang)].filter(Boolean).join(" · ");
  const intro =
    s.tone === "soft"
      ? tr("A closer look at|À la découverte de|نظرة عن قرب على") +
        " " +
        s.brand
      : s.tone === "bold"
        ? tr("Just in|Nouveauté|جديد") + " — " + s.brand
        : s.brand;
  return [intro, detail, s.line, s.cta].filter(Boolean).join("\n\n");
}
function paint() {
  $("redo").disabled = !future.length;
  $("undo").disabled = !past.length;
  if (state.caption === null) $("caption").value = suggest();
  const valid = !state.price.trim() || parsePrice(state.price) > 0;
  $("price").setAttribute("aria-invalid", String(!valid));
  $("price").setCustomValidity(valid ? "" : t("error"));
  $("save").disabled = $("export").disabled = !ready;
  if (!ready) return;
  render($("art"), current, state, lang);
  [...$("styles").children].forEach((b, i) =>
    render(b.firstChild, current, state, lang, i, true),
  );
}
function sync() {
  for (let key of fieldIds) $(key).value = state[key];
  $("caption").value = state.caption ?? suggest();
  $("resolution").textContent = "1080 × " + sizes[state.format] + " px";
  for (const [parent, key] of [
    ["samples", "i"],
    ["formats", "format"],
    ["styles", "style"],
  ])
    [...$(parent).children].forEach((b, i) =>
      pressed(
        b,
        state[key] === i && (key !== "i" || !state.src.startsWith("data:")),
      ),
    );
  const colors = [
    ...new Set([
      samples[state.i][5],
      "#191826",
      "#724738",
      "#135953",
      "#384579",
      "#ae455c",
      "#eae2cf",
    ]),
  ].slice(0, 6);
  $("colors").replaceChildren();
  for (const color of colors) {
    let b = button("colors", "", () => update({ color }));
    b.style.background = color;
    b.setAttribute("aria-label", color);
    pressed(b, state.color === color);
  }
  let custom = document.createElement("input");
  custom.type = "color";
  custom.value = state.color;
  custom.setAttribute("aria-label", t("select"));
  custom.onchange = () => update({ color: custom.value });
  $("colors").append(custom);
  if (current?.dataset.url !== state.src) {
    ready = false;
    const img = new Image();
    current = img;
    img.dataset.url = state.src;
    img.onload = () => {
      if (current === img) {
        ready = true;
        paint();
      }
    };
    img.onerror = () => {
      if (current === img) toast(t("loading"));
    };
    img.src = state.src;
  }
  paint();
}
for (const k of [...fieldIds, "caption"]) {
  $(k).onfocus = () => {
    customDraft = { ...state };
  };
  $(k).oninput = () => {
    if (customDraft) {
      stash();
      customDraft = null;
    }
    state[k] = $(k).value;
    if (k === "tone") state.caption = null;
    paint();
  };
}
$("reset").onclick = () => update(product(state.i));
for (let key of ["design", "copy"])
  $(key).onclick = () => {
    const isCopy = key === "copy";
    $("design").classList.toggle("active", !isCopy);
    $("copy").classList.toggle("active", isCopy);
    $("fields").hidden = isCopy;
    $("captions").hidden = !isCopy;
  };
$("regen").onclick = () => update({ caption: null });
$("clipboard").onclick = async () => {
  try {
    await navigator.clipboard.writeText($("caption").value);
    toast(t("copied"));
  } catch {
    $("caption").select();
    document.execCommand("copy");
  }
};
$("upload").onclick = () => $("file").click();
$("file").onchange = async (e) => {
  const f = e.target.files[0];
  if (!f) return;
  e.target.value = "";
  try {
    if (
      !["image/jpeg", "image/png", "image/webp"].includes(f.type) ||
      f.size > 10000000
    )
      throw Error();
    let im = await createImageBitmap(f);
    const scale = Math.min(1, 2000 / Math.max(im.width, im.height)),
      c = document.createElement("canvas");
    c.width = im.width * scale;
    c.height = im.height * scale;
    const ctx = c.getContext("2d");
    ctx.fillStyle = "#fff";
    ctx.fillRect(0, 0, c.width, c.height);
    ctx.drawImage(im, 0, 0, c.width, c.height);
    im.close();
    update({ src: c.toDataURL("image/jpeg", 0.9), focus: 50 });
  } catch {
    toast(t("bad"));
  }
};
function valid() {
  if (!$("price").checkValidity()) {
    $("design").click();
    $("price").reportValidity();
    return false;
  }
  return ready;
}
$("export").onclick = () => {
  if (!valid()) return;
  const a = document.createElement("a");
  a.download = "CreatorFlow-" + sizes[state.format] + ".png";
  a.href = $("art").toDataURL("image/png");
  a.click();
};
function drafts(action) {
  return new Promise((ok, fail) => {
    if (!db) return fail();
    const tx = db.transaction("designs", "readwrite");
    const req = action(tx.objectStore("designs"));
    tx.oncomplete = () => ok(req.result);
    tx.onabort = tx.onerror = fail;
  });
}
async function count() {
  try {
    $("count").textContent = await drafts((s) => s.count());
  } catch {
    $("count").textContent = "–";
  }
}
try {
  let conn = indexedDB.open("creatorflow-studio-v1", 1);
  conn.onupgradeneeded = () =>
    conn.result.createObjectStore("designs", {
      autoIncrement: true,
      keyPath: "id",
    });
  conn.onsuccess = () => {
    db = conn.result;
    count();
  };
  conn.onerror = () => toast(t("failed"));
} catch {
  toast(t("failed"));
}
$("save").onclick = async () => {
  if (!valid()) return;
  try {
    const item = {
      lang,
      state: { ...state },
      preview: $("styles").children[state.style].firstChild.toDataURL(
        "image/jpeg",
        0.7,
      ),
    };
    await drafts((s) => s.add(item));
    await count();
    toast(t("saved"));
  } catch {
    toast(t("failed"));
  }
};
$("library").onclick = async () => {
  try {
    const items = await drafts((s) => s.getAll());
    $("shelf").replaceChildren();
    if (!items.length) $("shelf").textContent = t("empty");
    for (const item of items.reverse()) {
      const wrap = document.createElement("div");
      wrap.id = "draft" + item.id;
      wrap.className = "draft";
      $("shelf").append(wrap);
      let img = new Image();
      img.src = item.preview;
      img.alt = "";
      const b = document.createElement("b");
      b.textContent = item.state.title || item.state.brand || "—";
      wrap.append(img, b);
      button(wrap.id, t("open"), () => {
        if (!normalizeHex(item.state.color)) return;
        lang = item.lang;
        localize();
        update(item.state);
        $("drawer").close();
      });
      button(wrap.id, t("remove"), async () => {
        if (confirm(t("confirmed"))) {
          await drafts((s) => s.delete(item.id));
          count();
          $("drawer").close();
          $("library").click();
        }
      });
    }
    $("drawer").showModal();
  } catch {
    toast(t("failed"));
  }
};
$("close").onclick = () => $("drawer").close();
$("edit").onclick = () => {
  $("design").click();
  $("art").scrollIntoView({ block: "center" });
};
localize();
sync();
