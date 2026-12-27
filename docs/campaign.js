import { textOn } from "./brand.js";
import { parsePrice, formatAmount } from "./money.js";
export const sizes = [1350, 1080, 1920];
export const samples = [
  [
    "perfume-amber",
    "Dar Al Misk",
    "Ambre solaire",
    "A warm veil of cedar and orange blossom.|Un accord chaud de cèdre et de fleur d’oranger.|عبير دافئ من خشب الأرز وزهر البرتقال",
    "420",
    "#41212a",
    "Amber|Ambre|العنبر",
    "عنبر الشمس",
  ],
  [
    "cafe-latte",
    "Café Jardin",
    "Morning ritual",
    "Slow mornings, single origin coffee.|Des matins tout en douceur, un café pure origine.|صباح هادئ وقهوة من أصل واحد",
    "32",
    "#214538",
    "Latte|Café|القهوة",
    "قهوة الصباح",
    "Rituel du matin",
  ],
  [
    "fashion-bag-camel",
    "Atelier Zina",
    "The Medina bag",
    "Soft curves. A timeless silhouette.|Des lignes douces, une allure intemporelle.|خطوط ناعمة وتصميم لا يحدّه الزمن",
    "690",
    "#783b2a",
    "Medina|Médina|المدينة",
    "حقيبة المدينة",
    "Le sac Médina",
  ],
  [
    "tech-headphones",
    "Mawja Audio",
    "Studio No. 7",
    "A little more space for your music.|Toute la place pour votre musique.|مساحة أكبر لموسيقاك",
    "890",
    "#171821",
    "Studio 7|Studio 7|صوت",
    "استوديو ٧",
  ],
  [
    "cosmetics-care-set",
    "Nila Botanics",
    "Daily glow",
    "Three essentials for your morning routine.|Trois essentiels pour votre rituel du matin.|ثلاثة أساسيات لروتين الصباح",
    "230",
    "#565e40",
    "Botanics|Soins|العناية",
    "إشراقة كل يوم",
    "Éclat du jour",
  ],
  [
    "food-tagine",
    "Maison Safran",
    "At our table",
    "Seasonal flavors from the heart of Fès.|Saveurs de saison au cœur de Fès.|نكهات الموسم من قلب فاس",
    "95",
    "#833621",
    "Tajine|Tajine|طاجين",
    "على مائدتنا",
    "À notre table",
  ],
  [
    "fashion-model",
    "Studio Nour",
    "Golden hour",
    "Light layers for long summer days.|Des matières légères pour les jours d’été.|أقمشة خفيفة لأيام الصيف الطويلة",
    "490",
    "#334859",
    "Summer|Été|الصيف",
    "الساعة الذهبية",
    "Heure dorée",
  ],
  [
    "realestate-villa",
    "Riad Atlas",
    "Villa Azur",
    "A quiet retreat for the weekend.|Une parenthèse au calme le temps d’un week-end.|وجهة هادئة لعطلة نهاية الأسبوع",
    "2200",
    "#124e5e",
    "Villa|Villa|فيلا",
    "فيلا أزور",
  ],
];
export function cost(s, lang) {
  const n = parsePrice(s.price);
  return n > 0 && Number.isFinite(n)
    ? formatAmount(n, lang) + " " + s.currency
    : "";
}
// The fonts travel with the page, so an export looks the same on every computer.
const DISPLAY = '"Playfair Display", "El Messiri", Georgia, serif';
const SANS = "Inter, Tajawal, Arial, sans-serif";
export const fontsReady = () =>
  Promise.all(
    [`500 40px ${DISPLAY}`, `400 40px ${SANS}`, `600 40px ${SANS}`].flatMap(
      (font) => [
        document.fonts.load(font, "Aé"),
        document.fonts.load(font, "عربي"),
      ],
    ),
  ).catch(() => {});

export function render(
  canvas,
  photo,
  s,
  lang,
  { style = s.style, format = s.format, width = 1080 } = {},
) {
  const h = sizes[format],
    rtl = lang === "ar";
  canvas.width = width;
  canvas.height = Math.round((width * h) / 1080);
  const c = canvas.getContext("2d");
  c.scale(canvas.width / 1080, canvas.width / 1080);
  const bg = s.color,
    ink = textOn(bg),
    price = cost(s, lang),
    cream = "#fff8eb";
  function block(x, y, w, height, fill) {
    c.fillStyle = fill;
    c.fillRect(x, y, w, height);
  }
  function image(x, y, w, height) {
    const a = photo.naturalWidth,
      b = photo.naturalHeight,
      fit = Math.max(w / a, height / b),
      sw = w / fit,
      sh = height / fit;
    c.drawImage(
      photo,
      ((a - sw) * s.focus) / 100,
      ((b - sh) * s.focus) / 100,
      sw,
      sh,
      x,
      y,
      w,
      height,
    );
  }
  function type(
    text,
    x,
    y,
    maxWidth,
    maxSize,
    color,
    face = "sans",
    align = "left",
    tracking = 0,
  ) {
    if (!text) return;
    c.save();
    c.fillStyle = color;
    c.direction = /[\u0600-\u06ff]/.test(text) ? "rtl" : "ltr";
    c.textAlign = align;
    c.textBaseline = "middle";
    c.letterSpacing = (c.direction === "rtl" ? 0 : tracking) + "px";
    const setSize = (size) =>
      (c.font =
        face === "display"
          ? `500 ${size}px ${DISPLAY}`
          : `${face === "normal" ? 400 : 600} ${size}px ${SANS}`);
    const fit = (line, max, min) => {
      let size = max;
      setSize(size);
      while (size > min && c.measureText(line).width > maxWidth)
        setSize((size -= 2));
      return size;
    };
    let size = fit(text, maxSize, 24);
    // A long headline takes two even lines before it gets small.
    const parts = text.trim().split(/\s+/);
    if (face === "display" && size < maxSize * 0.6 && parts.length > 1) {
      let best = 1;
      let gap = Infinity;
      for (let k = 1; k < parts.length; k++) {
        const d = Math.abs(
          parts.slice(0, k).join(" ").length - parts.slice(k).join(" ").length,
        );
        if (d < gap) [best, gap] = [k, d];
      }
      const lines = [
        parts.slice(0, best).join(" "),
        parts.slice(best).join(" "),
      ];
      const two = Math.min(
        ...lines.map((line) => fit(line, Math.round(maxSize * 0.62), 24)),
      );
      if (two > size) {
        setSize(two);
        lines.forEach((line, i) =>
          c.fillText(line, x, y + ((i - 0.5) * 1.06 - 0.17) * two, maxWidth),
        );
        c.restore();
        return;
      }
    }
    setSize(size);
    c.fillText(text, x, y, maxWidth);
    c.restore();
  }
  function sun(x, y, r, color) {
    c.save();
    c.translate(x, y);
    c.strokeStyle = color;
    c.lineWidth = 3;
    for (let k = 0; k < 24; k++) {
      c.rotate(Math.PI / 12);
      c.beginPath();
      c.moveTo(r * 0.43, 0);
      c.lineTo(r, 0);
      c.stroke();
    }
    c.restore();
  }
  const mid = (str, y, w, size, col, face, tracking) =>
    type(str, 540, y, w, size, col, face, "center", tracking);
  const brand = s.brand.toUpperCase(),
    cta = s.cta.toUpperCase();
  if (style === 0) {
    block(0, 0, 1080, h, bg);
    const cut = h - Math.min(505, h * 0.39);
    image(0, 0, 1080, cut);
    const shadow = c.createLinearGradient(0, 0, 0, cut * 0.48);
    shadow.addColorStop(0, "rgba(19,10,5,.68)");
    shadow.addColorStop(1, "transparent");
    block(0, 0, 1080, cut * 0.48, shadow);
    sun(rtl ? 972 : 103, 95, 40, cream);
    type(
      brand,
      rtl ? 900 : 177,
      99,
      820,
      35,
      cream,
      "sans",
      rtl ? "right" : "left",
      8,
    );
    const height = h - cut;
    mid(s.title, cut + height * 0.25, 933, 124, ink, "display");
    mid(s.line, cut + height * 0.51, 925, 39, ink, "normal");
    block(80, cut + height * 0.674, 920, 2, ink + "52");
    type(
      price,
      rtl ? 1000 : 80,
      cut + height * 0.83,
      345,
      42,
      ink,
      "sans",
      rtl ? "right" : "left",
    );
    type(
      cta,
      rtl ? 80 : 1000,
      cut + height * 0.83,
      price ? 520 : 920,
      32,
      ink,
      "sans",
      rtl ? "left" : "right",
      4,
    );
  } else if (style === 1) {
    image(0, 0, 1080, h);
    let g = c.createLinearGradient(0, 0, 0, h);
    for (const [offset, col] of [
      [0, "#0e0919a8"],
      [0.3, "#0e091909"],
      [0.5, "#0e091936"],
      [1, "#080411ef"],
    ])
      g.addColorStop(offset, col);
    block(0, 0, 1080, h, g);
    const lead = (t, y, w, sz, col, face, sp) =>
      type(t, rtl ? 1000 : 80, y, w, sz, col, face, rtl ? "right" : "left", sp);
    lead(brand, 100, 740, 37, cream, "sans", 6);
    sun(rtl ? 114 : 965, 94, 54, cream);
    lead(s.title, h - 358, 924, 135, cream, "display");
    lead(s.line, h - 235, 920, 42, cream, "normal");
    block(rtl ? 444 : 80, h - 156, 556, 105, bg);
    type(cta, rtl ? 722 : 358, h - 101, 485, 31, ink, "sans", "center", 3);
    type(
      price,
      rtl ? 80 : 1000,
      h - 99,
      335,
      46,
      cream,
      "sans",
      rtl ? "left" : "right",
    );
  } else {
    block(0, 0, 1080, h, cream);
    const dark = "#272522";
    block(0, 0, 1080, 130, bg);
    mid(brand, 69, 910, 38, ink, "sans", 9);
    image(55, 185, 970, h - 579);
    mid(s.title, h - 281, 940, 117, dark, "display");
    mid(s.line, h - 176, 920, 37, dark, "normal");
    mid(
      [cta, price].filter(Boolean).join("    /    "),
      h - 80,
      940,
      37,
      dark,
      "sans",
      3,
    );
  }
}
