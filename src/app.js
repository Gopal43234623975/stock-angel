import {
  ABOUT,
  AMOUNTS,
  DURATIONS,
  FAQS,
  MEMBERS,
  PRIVACY,
  REF_CODE,
  REF_LINK,
  SECTORS,
  STOCKS,
  TERMS,
  stockBySymbol,
} from "./data.js";

const AUTH = new Set(["/login", "/register", "/forgot"]);

const state = {
  authed: false,
  sounds: true,
  notifs: true,
  agree: true,
  otpSent: false,
  show: {},
  q: "",
  sector: "all",
  tradeTab: "running",
  walletTab: "all",
  withdrawTab: "bank",
  faq: -1,
  copied: false,
  sheet: null,
  buySymbol: null,
  buyAmount: 0,
  buyDur: null,
  chartTab: "candles",
  chartPaused: false,
  chartZoom: 1,
  lastTrade: null,
  profitTrade: null,
  toast: "",
  adminMenu: false,
  adminView: "dashboard",
  ticketTopic: "",
  balance: 151900,
  invested: 0,
  returns: 657800,
  stocksHeld: 10,
  profile: { name: "romjan", phone: "8001101361", email: "" },
  payout: { holder: "", bank: "", account: "", confirm: "", ifsc: "", upi: "" },
  fields: {},
  running: [
    {
      symbol: "AXISBANK",
      duration: "1 hour",
      rate: 0.2,
      amount: 500,
      receive: 600,
      profit: 100,
      left: "59m 55s",
      progress: 0.08,
      returnsOn: "29 Dec 2026 at 03:35 PM",
    },
  ],
  completed: [
    {
      symbol: "RELIANCE",
      duration: "1 hour",
      rate: 0.2,
      amount: 100000,
      receive: 120000,
      profit: 20000,
      credited: "Yesterday, 05:41 PM",
    },
    {
      symbol: "BHARTIARTL",
      duration: "1 hour",
      rate: 0.2,
      amount: 90000,
      receive: 108000,
      profit: 18000,
      credited: "Yesterday, 04:10 PM",
    },
  ],
  wallet: [
    { type: "withdrawal", title: "Withdrawal to UCO Bank *...", meta: "Withdrawal · 18 Dec 2026 at 10:10 PM", amount: -80000 },
    { type: "claim", title: "Settlement: RELIANCE (...", meta: "Trade Claim · 18 Dec 2026 at 05:41 PM", amount: 120000 },
    { type: "purchase", title: "Purchase: RELIANCE (1h)", meta: "Trade Purchase · 18 Dec 2026 at 05:40 PM", amount: -100000 },
    { type: "deposit", title: "UPI deposit", meta: "Deposit · 16 Dec 2026 at 11:34 AM", amount: 100 },
  ],
  deposits: [
    { amount: 100, date: "16 Dec, 12:23 PM", id: "sa_1797404006139_648366", status: "Rejected" },
    { amount: 500, date: "16 Dec, 12:22 PM", id: "sa_1797403957478_455146", status: "Rejected" },
    { amount: 100, date: "16 Dec, 11:34 AM", id: "20000930042075", status: "Approved" },
    { amount: 500, date: "16 Dec, 11:33 AM", id: "sa_1797401014551_304858", status: "Rejected" },
    { amount: 500, date: "05 Dec, 05:56 PM", id: "sa_1796473560861_451142", status: "Rejected" },
  ],
  withdrawals: [
    { method: "bank", title: "Withdrawal to UCO Bank ****20...", date: "18 Dec 2026 at 10:10 PM", amount: 80000, status: "Successful" },
    { method: "bank", title: "Withdrawal to UCO Bank ****20...", date: "17 Dec 2026 at 10:00 PM", amount: 91000, status: "Successful" },
    { method: "bank", title: "Withdrawal to UCO Bank ****20...", date: "16 Dec 2026 at 09:12 PM", amount: 99000, status: "Successful" },
    { method: "upi", title: "Withdrawal to UPI · ro***@hdfcbank", date: "23 Nov 2026 at 01:55 PM", amount: 5000, status: "Successful" },
  ],
  tickets: [
    { id: "#b0159736", topic: "Deposit problem", status: "Replied", date: "10 Nov 2026 at 4:53 PM" },
  ],
};

const app = document.getElementById("app");
let toastTimer = 0;
let closeTimer = 0;
let closeLeft = 9;

function esc(value) {
  return String(value ?? "").replace(/[&<>"']/g, (ch) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  }[ch]));
}

function inr(n, sign = false) {
  const num = Number(n) || 0;
  const body = Math.abs(num).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const prefix = num < 0 ? "-" : sign && num > 0 ? "+" : "";
  return `${prefix}₹${body}`;
}

function pct(n) {
  return `${n > 0 ? "+" : ""}${Number(n).toFixed(2)}%`;
}

function field(name, fallback = "") {
  return state.fields[name] ?? fallback;
}

function logo(size = 34) {
  return `<svg class="logo" width="${size}" height="${size}" viewBox="0 0 48 48" aria-hidden="true">
    <path d="M24 3 L45 42 H3 Z" fill="#3d6bff"/>
    <path d="M24 15 L37 40 H11 Z" fill="#8eafff"/>
    <path d="M24 25 L32 40 H16 Z" fill="#fff"/>
  </svg>`;
}

const PATHS = {
  home: '<path d="M4 11 12 4l8 7v9a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1z"/>',
  chart: '<path d="M4 19V5M4 19h16"/><path d="m7 14 4-4 3 3 5-6"/>',
  swap: '<path d="M7 7h11l-3-3M17 17H6l3 3"/>',
  wallet: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M16 12h5v4h-5a2 2 0 0 1 0-4z"/>',
  user: '<circle cx="12" cy="8" r="3.2"/><path d="M5 19c1.4-3.2 3.8-5 7-5s5.6 1.8 7 5"/>',
  download: '<path d="M12 4v10m0 0 4-4m-4 4-4-4M5 19h14"/>',
  bell: '<path d="M6 16h12l-1.2-2.2V10a4.8 4.8 0 0 0-9.6 0v3.8z"/><path d="M10 16a2 2 0 0 0 4 0"/>',
  gear: '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M4.8 7.2l1.6 1.6M17.6 15.2l1.6 1.6M3.5 12h2.2M18.3 12h2.2M4.8 16.8l1.6-1.6M17.6 8.8l1.6-1.6"/>',
  left: '<path d="M15 5 8 12l7 7"/>',
  eye: '<path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.4"/>',
  phone: '<rect x="8" y="3" width="8" height="18" rx="2"/>',
  lock: '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V8a4 4 0 0 1 8 0v2"/>',
  key: '<circle cx="8" cy="12" r="3"/><path d="M11 12h9l-2 2m0-4 2 2"/>',
  bank: '<path d="M4 10h16M6 10v8M10 10v8M14 10v8M18 10v8M3 18h18M12 4 4 8h16z"/>',
  wifi: '<path d="M5 10a10 10 0 0 1 14 0M8 13a6 6 0 0 1 8 0"/><circle cx="12" cy="17" r="1"/>',
  house: '<path d="M4 11 12 4l8 7v9H4z"/>',
  flame: '<path d="M12 3c2 3 1 5 1 5s3-1 4 2a5 5 0 1 1-10 1c0-3 3-4 5-8z"/>',
  cpu: '<rect x="7" y="7" width="10" height="10" rx="1"/><path d="M9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4"/>',
  building: '<path d="M5 20V6l7-3 7 3v14H5z"/><path d="M9 10h1M14 10h1M9 14h1M14 14h1"/>',
  car: '<path d="M4 14h16l-1.5-5H5.5z"/><circle cx="7.5" cy="16.5" r="1.4"/><circle cx="16.5" cy="16.5" r="1.4"/>',
  heart: '<path d="M12 19s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9z"/>',
  search: '<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>',
  shield: '<path d="M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6z"/>',
  chev: '<path d="m9 6 6 6-6 6"/>',
  camera: '<path d="M4 8h3l2-2h6l2 2h3v11H4z"/><circle cx="12" cy="13" r="3"/>',
  gift: '<rect x="4" y="10" width="16" height="10" rx="1"/><path d="M12 10v10M4 14h16M12 10c0-3-4-4-4-1.5S12 10 12 10zm0 0c0-3 4-4 4-1.5S12 10 12 10z"/>',
  help: '<circle cx="12" cy="12" r="8"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.4 2.3c-.7.4-1.4.9-1.4 1.7M12 17h.01"/>',
  headset: '<path d="M5 13v-1a7 7 0 0 1 14 0v1"/><rect x="3" y="12" width="4" height="6" rx="1"/><rect x="17" y="12" width="4" height="6" rx="1"/>',
  file: '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>',
  info: '<circle cx="12" cy="12" r="8"/><path d="M12 11v5M12 8h.01"/>',
  copy: '<rect x="8" y="8" width="11" height="11" rx="2"/><path d="M5 15V5h10"/>',
  share: '<circle cx="6" cy="12" r="2"/><circle cx="17" cy="6" r="2"/><circle cx="17" cy="18" r="2"/><path d="m8 11 7-4M8 13l7 4"/>',
  trophy: '<path d="M8 4h8v4a4 4 0 0 1-8 0z"/><path d="M8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M10 14h4v3H10zM8 20h8"/>',
  cart: '<circle cx="9" cy="19" r="1.3"/><circle cx="17" cy="19" r="1.3"/><path d="M4 5h2l2 10h10l2-7H7"/>',
  up: '<path d="M12 19V6m0 0-5 5m5-5 5 5"/>',
  clock: '<circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  menu: '<path d="M5 7h14M5 12h14M5 17h14"/>',
  users: '<circle cx="9" cy="8" r="3"/><path d="M3.5 19c.8-3 2.8-4.5 5.5-4.5S13.7 16 14.5 19"/><circle cx="17" cy="9" r="2.2"/><path d="M16 14.6c2 .4 3.4 1.6 4 4.4"/>',
  rupee: '<path d="M7 6h10M7 10h10M8 6c4 0 6 2 6 4s-2 4-6 4l7 6"/>',
  logout: '<path d="M10 5H6v14h4M10 12h10m0 0-3-3m3 3-3 3"/>',
  sound: '<path d="M4 10v4h3l4 3V7L7 10H4z"/><path d="M16 9a4 4 0 0 1 0 6"/>',
  check: '<path d="m5 12 5 5 9-10"/>',
  candle: '<path d="M7 4v16M7 8h0M7 8v6M12 3v18M12 7v8M17 6v12M17 10v5"/>',
  line: '<path d="m4 16 5-6 4 3 7-8"/>',
  pin: '<path d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10z"/><circle cx="12" cy="11" r="2"/>',
  send: '<path d="m4 12 16-7-6 16-2-6z"/>',
};

function icon(name) {
  return `<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${PATHS[name] || ""}</svg>`;
}

function mark(stock) {
  return `<span class="mark"><img src="./src/logos/${esc(stock.symbol)}.png" alt="${esc(stock.name)}" /></span>`;
}

function spark(series, up, id) {
  const w = 160;
  const h = 42;
  const min = Math.min(...series);
  const max = Math.max(...series);
  const pts = series.map((v, i) => {
    const x = (i / (series.length - 1)) * w;
    const y = h - ((v - min) / (max - min || 1)) * (h - 8) - 4;
    return [x, y];
  });
  const line = pts.map((p) => p.join(",")).join(" ");
  const area = `M ${pts.map((p) => p.join(",")).join(" L ")} L ${w},${h} L 0,${h} Z`;
  const color = up ? "#22c55e" : "#ef4444";
  return `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="none">
    <defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${color}" stop-opacity=".28"/><stop offset="1" stop-color="${color}" stop-opacity="0"/></linearGradient></defs>
    <path d="${area}" fill="url(#${id})"/>
    <polyline points="${line}" fill="none" stroke="${color}" stroke-width="2"/>
  </svg>`;
}

function viewSeries(stock) {
  const all = stock.series;
  const keep = state.chartZoom === 3 ? 8 : state.chartZoom === 2 ? 12 : all.length;
  return all.slice(-keep);
}

function chartSvg(stock) {
  const series = viewSeries(stock);
  const w = 340;
  const h = 190;
  const candles = series.slice(1).map((c, i) => {
    const o = series[i];
    const span = Math.abs(c - o);
    return { o, c, h: Math.max(o, c) + span * 0.35 + stock.price * 0.001, l: Math.min(o, c) - span * 0.35 - stock.price * 0.001 };
  });
  const min = Math.min(...candles.map((c) => c.l), ...series);
  const max = Math.max(...candles.map((c) => c.h), ...series);
  const y = (v) => 12 + (1 - (v - min) / (max - min || 1)) * (h - 28);
  const labels = [0, 1, 2, 3, 4].map((i) => {
    const v = max - ((max - min) * i) / 4;
    return `<text x="${w - 4}" y="${y(v) + 3}" text-anchor="end" fill="#94a3b8" font-size="9">${v.toFixed(2)}</text>`;
  }).join("");
  const grid = [0, 1, 2, 3, 4].map((i) => {
    const yy = 12 + ((h - 28) * i) / 4;
    return `<line x1="0" y1="${yy}" x2="${w - 46}" y2="${yy}" stroke="#eef2f7"/>`;
  }).join("");
  if (state.chartTab === "line") {
    const pts = series.map((v, i) => {
      const x = (i / (series.length - 1)) * (w - 52);
      return `${x},${y(v)}`;
    }).join(" ");
    return `<svg class="chart-svg" viewBox="0 0 ${w} ${h}">${grid}${labels}<polyline points="${pts}" fill="none" stroke="#3d6bff" stroke-width="2.2"/></svg>`;
  }
  const slot = (w - 56) / candles.length;
  const bars = candles.map((c, i) => {
    const x = i * slot + slot / 2;
    const up = c.c >= c.o;
    const color = up ? "#16a34a" : "#ef4444";
    const top = y(Math.max(c.o, c.c));
    const bot = y(Math.min(c.o, c.c));
    const body = Math.max(3, bot - top);
    return `<line x1="${x}" y1="${y(c.h)}" x2="${x}" y2="${y(c.l)}" stroke="${color}" stroke-width="1.4"/>
      <rect x="${x - 4}" y="${top}" width="8" height="${body}" rx="1" fill="${color}"/>`;
  }).join("");
  return `<svg class="chart-svg" viewBox="0 0 ${w} ${h}">${grid}${labels}${bars}</svg>`;
}

function ohlc(stock) {
  const s = viewSeries(stock);
  return `O ${s[0].toFixed(2)} · H ${Math.max(...s).toFixed(2)} · L ${Math.min(...s).toFixed(2)} · C ${s[s.length - 1].toFixed(2)}`;
}

function watermark() {
  return `<svg class="watermark" viewBox="0 0 160 70">
    <g fill="none" stroke-width="2">
      <path d="M12 40v18M12 28v8" stroke="#86efac"/><rect x="8" y="36" width="8" height="12" fill="#86efac"/>
      <path d="M32 22v30" stroke="#86efac"/><rect x="28" y="30" width="8" height="16" fill="#86efac"/>
      <path d="M52 34v22" stroke="#fca5a5"/><rect x="48" y="40" width="8" height="10" fill="#fca5a5"/>
      <path d="M72 18v34" stroke="#86efac"/><rect x="68" y="26" width="8" height="18" fill="#86efac"/>
      <path d="M92 30v24" stroke="#86efac"/><rect x="88" y="36" width="8" height="12" fill="#86efac"/>
      <path d="M112 16v28" stroke="#fca5a5"/><rect x="108" y="22" width="8" height="14" fill="#fca5a5"/>
    </g>
  </svg>`;
}

function parseRoute() {
  const raw = (location.hash || "#/login").replace(/^#/, "");
  const [pathPart, query = ""] = raw.split("?");
  const path = pathPart.startsWith("/") ? pathPart : `/${pathPart}`;
  return { path, params: Object.fromEntries(new URLSearchParams(query)) };
}

function go(path) {
  const next = path.startsWith("#") ? path : `#${path}`;
  if (location.hash === next) render();
  else location.hash = next;
}

function toast(message) {
  state.toast = message;
  clearTimeout(toastTimer);
  const existing = document.querySelector(".toast");
  if (existing) existing.remove();
  const el = document.createElement("div");
  el.className = "toast";
  el.textContent = message;
  document.body.appendChild(el);
  toastTimer = setTimeout(() => el.remove(), 2200);
}

function topbar(opts = {}) {
  const actions = opts.actions === false ? "" : `<div class="icon-row">
    <button class="icon-btn" data-go="/download" aria-label="Download">${icon("download")}</button>
    <button class="icon-btn" data-go="/notifications" aria-label="Notifications">${icon("bell")}<span class="badge">3</span></button>
    <button class="icon-btn" data-go="/settings" aria-label="Settings">${icon("gear")}</button>
  </div>`;
  if (opts.variant === "inline") {
    return `<div class="head"><div class="head-row">
      <div class="brand">${logo(32)}<div><h1 style="margin:0;font-size:28px;letter-spacing:-.04em">${esc(opts.title)}</h1>${opts.sub ? `<p class="note">${esc(opts.sub)}</p>` : ""}</div></div>
    </div></div>`;
  }
  return `<div class="head">
    <div class="head-row">
      <button class="brand" data-go="/home">${logo(32)}<span>Stock Angel</span></button>
      ${actions}
    </div>
    ${opts.back ? `<div class="subhead"><button class="back" data-go="${opts.back}" aria-label="Back">${icon("left")}</button>${opts.title ? `<h1>${esc(opts.title)}</h1>` : ""}</div>` : ""}
  </div>`;
}

function nav(path) {
  const groups = {
    home: ["/home"],
    stocks: ["/stocks"],
    trades: ["/trades"],
    wallet: ["/wallet", "/deposit", "/withdraw"],
    profile: ["/profile", "/details", "/password", "/payout", "/refer", "/download", "/kyc", "/help", "/support", "/ticket", "/thread", "/terms", "/privacy", "/about"],
  };
  const active = Object.keys(groups).find((key) => groups[key].includes(path)) || "";
  const items = [
    ["home", "/home", "Home", "home"],
    ["stocks", "/stocks", "Stocks", "chart"],
    ["trades", "/trades", "Trades", "swap"],
    ["wallet", "/wallet", "Wallet", "wallet"],
    ["profile", "/profile", "Profile", "user"],
  ];
  return `<nav class="nav">${items.map(([id, href, label, ic]) => `<button class="${active === id ? "on" : ""}" data-go="${href}">${icon(ic)}<span>${label}</span></button>`).join("")}</nav>`;
}

function inputRow(name, placeholder, ic, type = "text", extra = "") {
  const shown = state.show[name];
  const inputType = type === "password" ? (shown ? "text" : "password") : type;
  return `<div class="input">
    <span class="lead">${icon(ic)}</span>
    <input data-bind="${name}" type="${inputType}" placeholder="${esc(placeholder)}" value="${esc(field(name))}" ${extra} />
    ${type === "password" ? `<button class="eye" data-act="toggle-pass" data-field="${name}" aria-label="Show password">${icon("eye")}</button>` : ""}
  </div>`;
}

function stockCard(stock) {
  const up = stock.change >= 0;
  return `<article class="scard">
    <div class="scard-top">${mark(stock)}<span class="pill ${up ? "up" : "down"}">${pct(stock.change)}</span></div>
    <div class="scard-body">
      <h3>${esc(stock.name)}</h3>
      <p class="sym">${esc(stock.symbol)}</p>
      <div class="price">${inr(stock.price)}</div>
    </div>
    <div class="spark">${spark(stock.series, up, `sp-${stock.symbol}`)}</div>
    <div class="scard-actions">
      <button data-act="view" data-symbol="${stock.symbol}">View ›</button>
      <button class="buy" data-act="buy" data-symbol="${stock.symbol}">Buy</button>
    </div>
  </article>`;
}

function filteredStocks() {
  const q = state.q.trim().toLowerCase();
  return STOCKS.filter((s) => {
    const sectorOk = state.sector === "all" || s.sector === state.sector;
    const textOk = !q || [s.name, s.symbol, s.sector].some((v) => v.toLowerCase().includes(q));
    return sectorOk && textOk;
  });
}

function tradeCard(trade, kind) {
  const stock = stockBySymbol(trade.symbol);
  const running = kind === "running";
  return `<article class="trade" ${running ? "" : `data-act="profit" data-symbol="${trade.symbol}" data-amount="${trade.amount}"`}>
    <div class="trade-head">
      ${mark(stock)}
      <div>
        <h3>${esc(stock.name)}</h3>
        <p>${esc(stock.symbol)} · ${esc(trade.duration)} · +${Math.round(trade.rate * 100)}%</p>
      </div>
      <span class="pill ${running ? "up" : "up"}">${running ? "Running" : "Completed"}</span>
    </div>
    <div class="flow">
      <div><span>Invested</span><b>${inr(trade.amount)}</b></div>
      <div class="flow-mid"><i></i><em>→</em></div>
      <div class="right"><span>${running ? "You receive" : "Received"}</span><b class="green">${inr(trade.receive)}</b></div>
    </div>
    ${running
      ? `<div class="trade-foot"><span>${icon("clock")} Time left</span><b class="green" style="color:var(--blue)">${esc(trade.left)}</b></div>
         <div class="bar"><i style="width:${Math.round(trade.progress * 100)}%"></i></div>
         <div class="trade-foot"><span>${icon("clock")} Returns on<br><b>${esc(trade.returnsOn)}</b></span><span class="pill up">+${inr(trade.profit)}</span></div>`
      : `<div class="trade-foot"><span class="green">${icon("check")} Successfully received</span><span>in 1 hour</span></div>
         <div class="bar done"><i></i></div>
         <div class="trade-foot"><span>Credited on<br><b>${esc(trade.credited)}</b></span><span class="pill up">+${inr(trade.profit)}</span></div>`}
  </article>`;
}

function legalList(items) {
  return `<ol class="legal">${items.map((item, i) => `<li><b>${i + 1}.</b>${esc(item)}</li>`).join("")}</ol>`;
}

function pageLogin() {
  return `<div class="frame"><div class="auth">
    <div class="auth-logo">${logo(64)}</div>
    <h1>Stock <em>Angel</em></h1>
    <p class="lead-copy">Please login to continue.</p>
    <label>Mobile Number</label>
    ${inputRow("loginMobile", "Mobile Number", "phone", "tel")}
    <label>Password</label>
    ${inputRow("loginPass", "Password", "lock", "password")}
    <div style="text-align:right;margin-top:10px"><button class="linkish" data-go="/forgot">Forgot password?</button></div>
    <button class="btn" style="margin-top:16px" data-act="login">Login ›</button>
    <hr class="rule" />
    <p class="foot-note">Don't have an account? <button class="linkish" data-go="/register">Register</button></p>
    <button class="privacy-line" data-go="/privacy">${icon("shield")} Privacy & Security</button>
  </div></div>`;
}

function pageRegister() {
  return `<div class="frame"><div class="auth">
    <div class="reg-head">
      <div class="brand-stack">${logo(36)}<span>Stock<br><em>Angel</em></span></div>
      <h1>Register</h1>
    </div>
    <label>Full Name</label>
    ${inputRow("regName", "Full Name", "user")}
    <label>Mobile Number</label>
    ${inputRow("regMobile", "Mobile Number", "phone", "tel")}
    <label>OTP</label>
    <div class="input">
      <span class="lead">${icon("key")}</span>
      <input data-bind="regOtp" inputmode="numeric" placeholder="6-digit OTP" value="${esc(field("regOtp"))}" />
      <button class="otp-btn" data-act="send-otp">${state.otpSent ? "Sent" : "Send OTP"}</button>
    </div>
    <div class="split">
      <div><label>Create Password</label>${inputRow("regPass", "Create", "lock", "password")}</div>
      <div><label>Confirm Password</label>${inputRow("regPass2", "Confirm", "lock", "password")}</div>
    </div>
    <label class="agree"><input type="checkbox" data-act="toggle-agree" ${state.agree ? "checked" : ""} /> I agree to <button class="linkish" data-go="/terms">Terms & Conditions</button></label>
    <button class="btn" data-act="register">Register ›</button>
    <hr class="rule" />
    <p class="foot-note">Already have an account? <button class="linkish" data-go="/login">Login</button></p>
    <button class="privacy-line" data-go="/privacy">${icon("shield")} Privacy & Security</button>
  </div></div>`;
}

function pageForgot() {
  return `<div class="frame"><div class="auth">
    <div class="auth-logo">${logo(56)}</div>
    <h1>Forgot password</h1>
    <p class="lead-copy">Reset with your mobile number.</p>
    <label>Mobile Number</label>
    ${inputRow("forgotMobile", "Mobile Number", "phone", "tel")}
    <label>New Password</label>
    ${inputRow("forgotPass", "New Password", "lock", "password")}
    <button class="btn" style="margin-top:16px" data-act="reset-pass">Reset password</button>
    <p class="foot-note"><button class="linkish" data-go="/login">Back to Login</button></p>
  </div></div>`;
}

const BANNERS = [
  { src: "./src/banners/banner-1.jpg", alt: "Angel Stocks. Invest in Indian stocks and earn steady returns", href: "/stocks" },
  { src: "./src/banners/banner-2.jpg", alt: "Instant UPI deposit. Add money in seconds", href: "/deposit" },
  { src: "./src/banners/banner-3.jpg", alt: "Easy withdraw straight to your bank account", href: "/withdraw" },
  { src: "./src/banners/banner-4.jpg", alt: "Refer and earn. Invite friends and get rewarded", href: "/refer" },
];

function pageHome() {
  const trending = ["HDFCBANK", "LT", "MARUTI", "AXISBANK", "SBIN"].map(stockBySymbol);
  return `${topbar()}
    <main class="page with-nav">
      <section class="banner-slider" id="banner-slider" aria-label="Promotions">
        ${BANNERS.map((banner, i) => `<button class="banner-slide ${i === 0 ? "on" : ""}" data-go="${banner.href}" data-banner="${i}"><img src="${banner.src}" alt="${esc(banner.alt)}" /></button>`).join("")}
        <div class="banner-dots">${BANNERS.map((_, i) => `<button class="${i === 0 ? "on" : ""}" data-act="banner-dot" data-i="${i}" aria-label="Banner ${i + 1}"></button>`).join("")}</div>
      </section>
      <section class="balance">
        ${watermark()}
        <div class="label">Total Balance</div>
        <div class="big">${inr(state.balance)}</div>
        <div class="grid2">
          <div class="mini"><span>Available</span><b>${inr(state.balance)}</b></div>
          <div class="mini"><span>Total Investment</span><b>${inr(state.invested)}</b></div>
          <div class="mini"><span>Returns</span><b class="green">+${inr(state.returns)}</b></div>
          <div class="mini"><span>Stocks</span><b>${state.stocksHeld}</b></div>
        </div>
      </section>
      <h2 class="section-title">Explore Sectors</h2>
      <div class="sectors">
        ${SECTORS.map((s) => `<button class="sector" data-act="open-sector" data-id="${esc(s.id)}"><span class="ico">${icon(s.icon === "home" ? "house" : s.icon)}</span><b>${esc(s.name)}</b><small>↗ ${pct(s.change)}</small></button>`).join("")}
      </div>
      <h2 class="section-title">Trending Stocks</h2>
      ${trending.map((s) => `<button class="trend" data-act="view" data-symbol="${s.symbol}">
        ${mark(s)}
        <div><h3>${esc(s.name)}</h3><p class="sym">${esc(s.symbol)}</p></div>
        <div style="width:72px">${spark(s.series, s.change >= 0, `tr-${s.symbol}`)}</div>
        <div class="right"><b>${inr(s.price)}</b><span class="pill ${s.change >= 0 ? "up" : "down"}">${pct(s.change)}</span></div>
      </button>`).join("")}
    </main>${nav("/home")}`;
}

function pageStocks() {
  const list = filteredStocks();
  const chips = [["all", "All Stocks"], ...SECTORS.map((s) => [s.id, s.id === "Information Technology" ? "Information Technology" : s.name === "IT" ? "Information Technology" : s.name])];
  const unique = [];
  chips.forEach((c) => { if (!unique.some((u) => u[0] === c[0])) unique.push(c); });
  return `${topbar()}
    <main class="page with-nav">
      <label class="search">${icon("search")}<input id="stock-search" data-bind="q" placeholder="Search company, symbol or sector" value="${esc(state.q)}" /></label>
      <div class="chips">${unique.map(([id, label]) => `<button class="chip ${state.sector === id ? "on" : ""}" data-act="sector" data-id="${esc(id)}">${esc(label)}</button>`).join("")}</div>
      <div class="count" id="result-count">${list.length} results</div>
      <div class="grid" id="stock-grid">${list.map(stockCard).join("")}</div>
    </main>${nav("/stocks")}`;
}

function pageTrades() {
  const list = state.tradeTab === "running" ? state.running : state.completed;
  return `${topbar()}
    <main class="page with-nav">
      <h1 class="page-title">Trades</h1>
      <p class="page-sub">Your stock history</p>
      <div class="seg">
        <button class="${state.tradeTab === "running" ? "on" : ""}" data-act="trade-tab" data-tab="running">${icon("clock")} Running <span class="count-pill">${state.running.length}</span></button>
        <button class="${state.tradeTab === "completed" ? "on" : ""}" data-act="trade-tab" data-tab="completed">${icon("check")} Completed <span class="count-pill">${state.completed.length}</span></button>
      </div>
      ${list.length ? list.map((t) => tradeCard(t, state.tradeTab)).join("") : `<div class="empty"><div class="orb">${icon("swap")}</div><h3>No trades yet. Explore the market to start.</h3><button class="btn small" data-go="/stocks">Explore market</button></div>`}
    </main>${nav("/trades")}`;
}

function histIcon(type) {
  if (type === "withdrawal") return `<span class="ico" style="background:#fdecec;color:#ef4444">${icon("up")}</span>`;
  if (type === "claim") return `<span class="ico" style="background:#e8f8ee;color:#16a34a">${icon("trophy")}</span>`;
  if (type === "purchase") return `<span class="ico" style="background:#eaf0ff;color:#3d6bff">${icon("cart")}</span>`;
  return `<span class="ico" style="background:#eaf0ff;color:#3d6bff">${icon("download")}</span>`;
}

function pageWallet() {
  const rows = state.wallet.filter((row) => state.walletTab === "all" || row.type === state.walletTab);
  const tabs = [["all", "All"], ["deposit", "Deposits"], ["withdrawal", "Withdrawals"], ["purchase", "Purchases"], ["claim", "Claims"]];
  return `${topbar()}
    <main class="page with-nav">
      <h1 class="page-title">Wallet</h1>
      <section class="balance">
        ${watermark()}
        <div class="label">Total Balance</div>
        <div class="big">${inr(state.balance)}</div>
        <div class="wallet-actions">
          <button class="btn" data-go="/deposit">${icon("plus")} Add Funds</button>
          <button class="btn ghost" data-go="/withdraw">${icon("up")} Withdraw</button>
        </div>
      </section>
      <h2 class="section-title">History</h2>
      <div class="chips">${tabs.map(([id, label]) => `<button class="chip ${state.walletTab === id ? "on" : ""}" data-act="wallet-tab" data-tab="${id}">${label}</button>`).join("")}</div>
      ${rows.map((row) => `<div class="hist">${histIcon(row.type)}<div><h3>${esc(row.title)}</h3><p>${esc(row.meta)}</p></div><div class="amt ${row.amount < 0 ? "" : "green"}">${inr(row.amount, true)}</div></div>`).join("") || `<p class="muted">No history in this filter.</p>`}
    </main>${nav("/wallet")}`;
}

function pageDeposit() {
  const amount = Number(field("depositAmount", "0")) || 0;
  return `${topbar({ back: "/wallet", title: "Deposit" })}
    <main class="page with-nav">
      <div class="upi-head"><div><h2 style="margin:8px 0 2px">Pay via UPI</h2><p class="note">Add funds to your wallet</p></div><div class="upi-mark">UPI ▶</div></div>
      <label>Enter amount</label>
      <div class="amount-box"><b>₹</b><input data-bind="depositAmount" inputmode="decimal" value="${esc(field("depositAmount", "0"))}" /></div>
      <div class="quick">${AMOUNTS.map((n) => `<button class="${amount === n ? "on" : ""}" data-act="set-amount" data-target="depositAmount" data-value="${n}">₹${n.toLocaleString("en-IN")}</button>`).join("")}</div>
      <button class="btn ${amount > 0 ? "" : "soft"}" data-act="pay">UPI ▶ Pay via UPI ↗</button>
      <p class="hint">${icon("shield")} Your wallet is credited once payment is confirmed.</p>
      <h2 class="section-title">Deposit History</h2>
      ${state.deposits.map((d) => `<div class="dep"><div><h3>${inr(d.amount)}</h3><p>${esc(d.date)}</p><p>Order ID: ${esc(d.id)}</p></div><span class="status ${d.status === "Approved" ? "ok" : d.status === "Pending" ? "wait" : "bad"}">${esc(d.status)}</span></div>`).join("")}
    </main>${nav("/deposit")}`;
}

function pageWithdraw() {
  const bank = state.withdrawTab === "bank";
  const history = state.withdrawals.filter((w) => w.method === state.withdrawTab);
  return `${topbar({ variant: "inline", title: "Withdraw", sub: bank ? "Add your bank details to withdraw money." : "Enter your UPI ID to withdraw money." })}
    <main class="page with-nav">
      <div class="tabs2">
        <button class="${bank ? "on" : ""}" data-act="withdraw-tab" data-tab="bank">${icon("bank")} Bank Card</button>
        <button class="${!bank ? "on" : ""}" data-act="withdraw-tab" data-tab="upi">${icon("phone")} UPI ID</button>
      </div>
      <label>Enter amount</label>
      <div class="input"><span>₹</span><input data-bind="withdrawAmount" inputmode="decimal" value="${esc(field("withdrawAmount", "0"))}" /></div>
      <p class="note">Minimum ₹400 · Available ${inr(state.balance)}</p>
      ${bank ? `
        <label>Account holder name</label><div class="input"><input data-bind="wdHolder" value="${esc(field("wdHolder"))}" /></div>
        <label>Bank name</label><div class="input"><input data-bind="wdBank" value="${esc(field("wdBank"))}" /></div>
        <div class="split">
          <div><label>Account number</label><div class="input"><input data-bind="wdAccount" value="${esc(field("wdAccount"))}" /></div></div>
          <div><label>Confirm number</label><div class="input"><input data-bind="wdConfirm" value="${esc(field("wdConfirm"))}" /></div></div>
        </div>
        <label>IFSC code</label><div class="input"><input data-bind="wdIfsc" placeholder="HDFC0001234" value="${esc(field("wdIfsc"))}" /></div>
      ` : `<label>UPI ID</label><div class="input"><input data-bind="wdUpi" placeholder="name@okaxis" value="${esc(field("wdUpi"))}" /></div>`}
      <button class="btn" style="margin-top:16px" data-act="do-withdraw">Withdraw</button>
      <p class="foot-note"><button class="linkish" data-go="/wallet">← Back</button></p>
      <h2 class="section-title">Withdrawal History</h2>
      ${history.map((w) => `<div class="dep"><div><h3>${esc(w.title)}</h3><p>${esc(w.date)}</p></div><div style="text-align:right"><b>${inr(w.amount)}</b><div><span class="status ok">${esc(w.status)}</span></div></div></div>`).join("")}
    </main>${nav("/withdraw")}`;
}

function menuItem(href, ic, title, sub, extra = "") {
  return `<button data-go="${href}"><span class="ico">${icon(ic)}</span><span><h3>${title}</h3>${sub ? `<p>${sub}</p>` : ""}</span>${extra || `<span class="chev">${icon("chev")}</span>`}</button>`;
}

function pageProfile() {
  return `${topbar()}
    <main class="page with-nav">
      <div class="profile-hero">
        <div class="avatar">${icon("user")}<span class="cam">${icon("camera")}</span></div>
        <div><h2>${esc(state.profile.name)}</h2><p>+91 ${esc(state.profile.phone)}</p></div>
        <button class="edit-round" data-go="/details" aria-label="Edit profile">${icon("key")}</button>
      </div>
      <div class="menu">
        ${menuItem("/details", "user", "Profile", "Name, email & password")}
        ${menuItem("/payout", "wallet", "Payout Method", "Bank details & UPI ID for withdrawals")}
        ${menuItem("/refer", "gift", "Refer & Earn", "Get ₹200 when a friends make their first d...")}
        ${menuItem("/download", "download", "Download App", "Get the Stock Angel Android app")}
        <button data-act="toggle-sound"><span class="ico">${icon("sound")}</span><span><h3>Click Sounds</h3><p>${state.sounds ? "On" : "Off"}</p></span><span class="switch ${state.sounds ? "on" : ""}"><i></i></span></button>
      </div>
      <div class="group-label">HELP & INFO</div>
      <div class="menu">
        ${menuItem("/help", "help", "Help Center & FAQ", "")}
        ${menuItem("/support", "headset", "Support", "")}
        ${menuItem("/terms", "file", "Terms & Conditions", "")}
        ${menuItem("/privacy", "shield", "Privacy Policy", "")}
        ${menuItem("/about", "info", "About Us", "")}
      </div>
      <button class="logout" data-act="logout">${icon("logout")} Log Out</button>
    </main>${nav("/profile")}`;
}

function pageDetails() {
  return `${topbar({ back: "/profile", title: "Personal Details", actions: false })}
    <main class="page with-nav">
      <div class="center" style="margin:8px 0 14px"><div class="avatar" style="margin:0 auto">${icon("user")}<span class="cam">${icon("camera")}</span></div></div>
      <div class="card">
        <label>Full name</label><div class="input"><input data-bind="profileName" value="${esc(field("profileName", state.profile.name))}" /></div>
        <label>Mobile number</label><div class="input locked"><input value="${esc(state.profile.phone)}" disabled /><span>${icon("lock")}</span></div>
        <label>Email <span class="muted">(optional)</span></label><div class="input"><input data-bind="profileEmail" placeholder="you@example.com" value="${esc(field("profileEmail", state.profile.email))}" /></div>
        <button class="btn" style="margin-top:14px" data-act="save-profile">Save Changes</button>
      </div>
      <div class="menu" style="margin-top:12px">
        ${menuItem("/password", "key", "Change Password", "")}
        ${menuItem("/kyc", "shield", "KYC Verification", "", `<span class="green" style="margin-left:auto;font-weight:700">Verified</span><span class="chev">${icon("chev")}</span>`)}
      </div>
    </main>${nav("/details")}`;
}

function pagePassword() {
  return `${topbar({ back: "/details", title: "Change Password" })}
    <main class="page with-nav">
      <div class="center"><div class="big-icon">${icon("key")}</div><h2>Create a new password</h2><p class="muted">Enter your new password twice. Use 8–72 characters.</p></div>
      <div class="card">
        <label>New Password</label>${inputRow("newPass", "", "lock", "password")}
        <label>Confirm New Password</label>${inputRow("newPass2", "", "lock", "password")}
        <button class="btn" style="margin-top:14px" data-act="save-password">Save Changes</button>
      </div>
    </main>${nav("/password")}`;
}

function pagePayout() {
  return `${topbar({ back: "/profile", title: "Payment Methods" })}
    <main class="page with-nav">
      <p class="page-sub">Saved details fill in automatically when you withdraw.</p>
      <div class="card">
        <h3 style="margin-top:0">${icon("bank")} Bank details</h3>
        <label>Account holder name</label><div class="input"><input data-bind="payHolder" value="${esc(field("payHolder", state.payout.holder))}" /></div>
        <label>Bank name</label><div class="input"><input data-bind="payBank" value="${esc(field("payBank", state.payout.bank))}" /></div>
        <label>Account number</label><div class="input"><input data-bind="payAccount" value="${esc(field("payAccount", state.payout.account))}" /></div>
        <label>Confirm account number</label><div class="input"><input data-bind="payConfirm" value="${esc(field("payConfirm", state.payout.confirm))}" /></div>
        <label>IFSC code</label><div class="input"><input data-bind="payIfsc" placeholder="HDFC0001234" value="${esc(field("payIfsc", state.payout.ifsc))}" /></div>
      </div>
      <div class="card" style="margin-top:12px">
        <h3 style="margin-top:0">${icon("phone")} UPI ID</h3>
        <label>UPI ID</label><div class="input"><input data-bind="payUpi" placeholder="name@okaxis" value="${esc(field("payUpi", state.payout.upi))}" /></div>
      </div>
      <button class="btn" style="margin-top:14px" data-act="save-payout">Save Details</button>
    </main>${nav("/payout")}`;
}

function pageRefer() {
  return `${topbar({ back: "/profile", title: "Refer & Earn" })}
    <main class="page with-nav">
      <div class="card ref-card">
        <div class="orb">${icon("users")}</div>
        <h2>Invite your friends to earn money</h2>
        <p class="muted">Your invite code</p>
        <div class="ref-code">${REF_CODE}</div>
        <div class="ref-link">${REF_LINK}</div>
        <div class="ref-actions">
          <button class="btn ghost" data-act="copy-ref">${icon("copy")} ${state.copied ? "Copied" : "Copy Link"}</button>
          <button class="btn" data-act="share-ref">${icon("share")} Share</button>
        </div>
      </div>
      <h2 class="section-title">Your Members (604)</h2>
      <div class="member-head"><span>Name</span><span>Total Commission</span></div>
      ${MEMBERS.map((name) => `<div class="member"><b>${esc(name)}</b><span style="color:var(--blue);font-weight:700">₹0.00</span></div>`).join("")}
    </main>${nav("/refer")}`;
}

function pageHelp() {
  return `${topbar()}
    <main class="page with-nav">
      <h1 class="page-title">Help Center & FAQ</h1>
      <p class="page-sub">${icon("help")} Common Questions</p>
      <div class="faq-card">
        ${FAQS.map((item, i) => `<button class="faq-q" data-act="faq" data-i="${i}"><span>${esc(item[0])}</span>${icon("chev")}</button>${state.faq === i ? `<div class="faq-a">${esc(item[1])}</div>` : ""}`).join("")}
      </div>
      <button class="btn ghost" style="margin-top:14px" data-go="/profile">← Back</button>
    </main>${nav("/help")}`;
}

function pageSupport() {
  const topics = [
    ["Deposit problem", "download"],
    ["Withdraw problem", "up"],
    ["Investment problem", "chart"],
    ["Stock problem", "chart"],
    ["Account problem", "user"],
    ["Other", "help"],
  ];
  return `${topbar({ back: "/profile", title: "Support" })}
    <main class="page with-nav">
      <h2 class="section-title">Raise a Ticket</h2>
      <div class="support-grid">
        ${topics.map(([label, ic]) => `<button data-go="/ticket?topic=${encodeURIComponent(label)}"><span class="ico">${icon(ic)}</span><span>${label}</span><span class="chev">${icon("chev")}</span></button>`).join("")}
      </div>
      <button class="telegram" data-act="telegram">${icon("send")} Telegram support</button>
      <h2 class="section-title">My Tickets</h2>
      ${state.tickets.map((t) => `<button class="hist" data-go="/thread" style="width:100%;border:0;text-align:left"><div><h3>${esc(t.topic)} <span class="pill up">${esc(t.status)}</span></h3><p>${esc(t.topic)}</p><p>${esc(t.id)} · ${esc(t.date)}</p></div><span class="chev">${icon("chev")}</span></button>`).join("")}
    </main>${nav("/support")}`;
}

function pageTicket(params) {
  const topic = params.topic || "Other";
  return `${topbar({ back: "/support", title: topic })}
    <main class="page with-nav">
      <div class="card">
        <label>Describe the problem</label>
        <div class="input"><textarea data-bind="ticketMsg" placeholder="Write what happened">${esc(field("ticketMsg"))}</textarea></div>
        <button class="btn" style="margin-top:14px" data-act="submit-ticket" data-topic="${esc(topic)}">Submit ticket</button>
      </div>
    </main>${nav("/ticket")}`;
}

function pageThread() {
  return `${topbar({ back: "/support", title: "Deposit problem" })}
    <main class="page with-nav">
      <div class="thread"><small>#b0159736 · 10 Nov 2026 at 4:53 PM</small><p>My deposit is not showing in the wallet.</p></div>
      <div class="thread reply"><small>Support · Replied</small><p>Please share the UTR. We are checking this deposit.</p></div>
    </main>${nav("/thread")}`;
}

function pageSimple(title, body) {
  return `${topbar()}<main class="page with-nav"><h1 class="page-title">${title}</h1>${body}</main>${nav(parseRoute().path)}`;
}

function pageKyc() {
  return `${topbar({ back: "/details", title: "KYC Verification" })}
    <main class="page with-nav">
      <div class="card center"><div class="big-icon">${icon("shield")}</div><h2>Verified</h2><p class="muted">Your identity is verified. Withdrawals can be processed to your own bank or UPI.</p></div>
      <div class="card" style="margin-top:12px">
        <label>PAN</label><div class="input locked"><input value="ABCDE1234F" disabled /></div>
        <label>Aadhaar</label><div class="input locked"><input value="XXXX XXXX 4521" disabled /></div>
      </div>
    </main>${nav("/kyc")}`;
}

function pageDownload() {
  return `${topbar({ back: "/profile", title: "Download App" })}
    <main class="page with-nav">
      <div class="card center">
        <div class="big-icon">${icon("download")}</div>
        <h2>Stock Angel for Android</h2>
        <p class="muted">Get the Stock Angel Android app</p>
        <button class="btn" data-act="fake-download">Download APK</button>
      </div>
    </main>${nav("/download")}`;
}

function pageNotifications() {
  const items = [
    ["Profit credited", "RELIANCE profit of ₹20,000.00 was added to your wallet."],
    ["Withdrawal successful", "₹80,000.00 was sent to UCO Bank."],
    ["Deposit rejected", "Your deposit of ₹500.00 was rejected."],
  ];
  return `${topbar({ back: "/home", title: "Notifications" })}
    <main class="page with-nav">
      ${items.map(([t, d]) => `<div class="card" style="margin-bottom:8px"><h3 style="margin:0">${t}</h3><p class="note">${d}</p></div>`).join("")}
    </main>${nav("/notifications")}`;
}

function pageSettings() {
  return `${topbar({ back: "/home", title: "Settings" })}
    <main class="page with-nav">
      <div class="menu">
        <button data-act="toggle-sound"><span class="ico">${icon("sound")}</span><span><h3>Click Sounds</h3><p>${state.sounds ? "On" : "Off"}</p></span><span class="switch ${state.sounds ? "on" : ""}"><i></i></span></button>
        <button data-act="toggle-notifs"><span class="ico">${icon("bell")}</span><span><h3>Notifications</h3><p>${state.notifs ? "On" : "Off"}</p></span><span class="switch ${state.notifs ? "on" : ""}"><i></i></span></button>
        ${menuItem("/privacy", "shield", "Privacy & Security", "")}
        ${menuItem("/about", "info", "About Us", "")}
        ${menuItem("/admin", "gear", "Admin Panel", "")}
      </div>
      <button class="logout" data-act="logout">${icon("logout")} Log Out</button>
    </main>${nav("/settings")}`;
}

function pageAdmin() {
  const views = {
    dashboard: `<h1 class="page-title">Dashboard</h1><p class="page-sub">Today is counted in India time</p>
      <div class="admin-grid">
        <button class="stat" data-act="admin" data-view="users"><span class="ico">${icon("users")}</span><span>Total registered</span><b>6234</b></button>
        <button class="stat" data-act="admin" data-view="users"><span class="ico">${icon("user")}</span><span>Registered today</span><b>207</b></button>
        <button class="stat" data-act="admin" data-view="deposits"><span class="ico">${icon("wallet")}</span><span>Deposits today</span><b>₹35,188.00</b><small>57 deposits</small></button>
        <button class="stat" data-act="admin" data-view="deposits"><span class="ico">${icon("rupee")}</span><span>Total deposits</span><b>₹5,21,510.00</b><small>138 users deposited</small></button>
        <button class="stat" data-act="admin" data-view="withdrawals"><span class="ico">${icon("up")}</span><span>Withdrawal requests</span><b>154</b><small>₹22,30,355.00 pending</small></button>
        <button class="stat" data-act="admin" data-view="kyc"><span class="ico">${icon("shield")}</span><span>KYC pending</span><b>0</b></button>
        <button class="stat" data-act="admin" data-view="trades"><span class="ico">${icon("clock")}</span><span>Running trades</span><b>433</b></button>
        <button class="stat" data-act="admin" data-view="funds"><span class="ico">${icon("plus")}</span><span>Add funds</span><b style="font-size:20px">By number</b></button>
      </div>`,
    users: listAdmin("Users", [["romjan", "8001101361"], ["Anup Nishad", "98xxxxxx21"], ["Pawan", "97xxxxxx08"]]),
    deposits: listAdmin("Deposits", [["₹500.00", "Approved"], ["₹100.00", "Rejected"], ["₹2,000.00", "Pending"]]),
    withdrawals: listAdmin("Withdrawals", [["₹80,000.00", "UCO Bank"], ["₹5,000.00", "UPI"], ["₹12,000.00", "Pending"]]),
    kyc: listAdmin("KYC", [["romjan", "Verified"], ["Pending queue", "0"]]),
    trades: listAdmin("Trades", [["AXISBANK", "Running"], ["RELIANCE", "Completed"], ["BHARTIARTL", "Completed"]]),
    funds: `<h1 class="page-title">Add funds</h1><div class="card"><label>Mobile number</label><div class="input"><input data-bind="fundMobile" placeholder="Mobile number" value="${esc(field("fundMobile"))}" /></div><label>Amount</label><div class="input"><input data-bind="fundAmount" placeholder="0" value="${esc(field("fundAmount"))}" /></div><button class="btn" style="margin-top:14px" data-act="admin-fund">Add funds</button></div>`,
  };
  return `<div class="head"><div class="head-row">
      <div class="brand">${logo(32)}<div><b>Stock Angel</b><small>Admin Panel</small></div></div>
      <button class="icon-btn" data-act="admin-menu" aria-label="Menu">${icon("menu")}</button>
    </div></div>
    <main class="page">${views[state.adminView] || views.dashboard}</main>
    ${state.adminMenu ? `<div class="admin-menu">
      ${["dashboard", "users", "deposits", "withdrawals", "kyc", "trades", "funds"].map((v) => `<button data-act="admin" data-view="${v}">${v[0].toUpperCase() + v.slice(1)}</button>`).join("")}
      <button data-go="/home">Back to app</button>
    </div>` : ""}`;
}

function listAdmin(title, rows) {
  return `<h1 class="page-title">${title}</h1><div class="card">${rows.map(([a, b]) => `<div class="table-row"><b>${esc(a)}</b><span>${esc(b)}</span></div>`).join("")}</div>`;
}

function sheetView() {
  const stock = stockBySymbol(state.buySymbol);
  if (!stock) return "";
  return `<div class="overlay">
    <div class="backdrop" data-act="close-sheet"></div>
    <div class="sheet">
      <div class="sheet-head">
        <button class="back" data-act="close-sheet">${icon("left")}</button>
        ${mark(stock)}
        <div><h2>${esc(stock.name)}</h2><p>${esc(stock.symbol)} · ${esc(stock.sector)}</p></div>
      </div>
      <div class="price-row"><div><div class="muted">Price</div><div class="big">${inr(stock.price)}</div></div><span class="pill ${stock.change >= 0 ? "up" : "down"}">${pct(stock.change)}</span></div>
      <div class="chart-card">
        <div class="chart-tools">
          <button class="${state.chartTab === "candles" ? "on" : ""}" data-act="chart-tab" data-tab="candles">${icon("candle")} Candles</button>
          <button class="${state.chartTab === "line" ? "on" : ""}" data-act="chart-tab" data-tab="line">${icon("line")} Chart</button>
          <button class="spacer" data-act="pause-chart">${state.chartPaused ? "Resume chart" : "Pause chart"}</button>
        </div>
        <div class="ohlc">${ohlc(stock)}</div>
        <div class="zoom">
          <button data-act="zoom" data-dir="in">+</button>
          <button data-act="zoom" data-dir="out">−</button>
          <button data-act="zoom" data-dir="reset">↺</button>
        </div>
        ${chartSvg(stock)}
        <div class="trade-foot"><span>Earlier samples</span><span>Latest</span></div>
      </div>
      <div class="about-box">
        <h3>About ${esc(stock.name)}</h3>
        <p>${esc(stock.about)}</p>
        <div class="info-line"><span>${icon("users")} Owner / Promoter group</span><b>${esc(stock.promoter)}</b></div>
        <div class="info-line"><span>${icon("pin")} Registered office location</span><b>${esc(stock.office)}</b></div>
      </div>
      <div class="sticky-buy"><button class="btn" data-act="buy" data-symbol="${stock.symbol}">Buy Stock</button></div>
    </div>
  </div>`;
}

function sheetBuy() {
  const stock = stockBySymbol(state.buySymbol);
  if (!stock) return "";
  const amount = Number(state.buyAmount) || 0;
  const dur = DURATIONS.find((d) => d.id === state.buyDur);
  const profit = dur ? amount * dur.rate : 0;
  return `<div class="overlay">
    <div class="backdrop" data-act="close-sheet"></div>
    <div class="sheet">
      <div class="sheet-head">${mark(stock)}<div><h2>${esc(stock.name)}</h2><p>${esc(stock.symbol)} · ${esc(stock.sector)}</p></div></div>
      <div class="price-row"><span class="muted">Price</span><div><b>${inr(stock.price)}</b> <span class="pill up">${pct(stock.change)}</span></div></div>
      <div class="trade-foot" style="margin-top:14px"><b>Investment amount · Min ₹500</b><span>Balance ${inr(state.balance)}</span></div>
      <div class="amount-box"><b>₹</b><input data-bind="buyAmount" inputmode="decimal" value="${amount || ""}" placeholder="0" /></div>
      <div class="quick">${AMOUNTS.map((n) => `<button class="${amount === n ? "on" : ""}" data-act="set-amount" data-target="buyAmount" data-value="${n}">₹${n.toLocaleString("en-IN")}</button>`).join("")}</div>
      <h3>Duration</h3>
      <div class="durs">${DURATIONS.map((d) => `<button class="${state.buyDur === d.id ? "on" : ""}" data-act="set-dur" data-id="${d.id}">${d.label}<small>+${Math.round(d.rate * 100)}%</small></button>`).join("")}</div>
      ${dur ? `<div class="return-card">
        <div class="return-top"><b>Your return</b><span class="pill up">+${Math.round(dur.rate * 100)}%</span></div>
        <div class="hint" style="margin:8px 0 0">${icon("clock")} Return after ${dur.label}</div>
        <div class="return-mid"><div><span>You invest</span><b>${inr(amount)}</b></div><div>→</div><div class="right"><span>You receive</span><b class="green">${inr(amount + profit)}</b></div></div>
        <div class="return-bot"><span>Profit</span><b class="green">+${inr(profit)}</b></div>
      </div>` : ""}
      <button class="btn ${dur ? "" : "soft"}" data-act="confirm-buy">${dur ? "Confirm Purchase" : "Select a duration"}</button>
      <button class="btn ghost" style="margin-top:10px" data-act="close-sheet">Back</button>
    </div>
  </div>`;
}

function modalSuccess() {
  const trade = state.lastTrade;
  const stock = stockBySymbol(trade.symbol);
  return `<div class="overlay"><div class="backdrop" data-act="done-success"></div><div class="modal-wrap"><div class="modal">
    <div class="blob"></div>
    <div class="hero"><div class="emoji">🎉</div><div class="kicker-pill">INVESTMENT CONFIRMED</div><h2>Congratulations!</h2><b>Investment successful!</b><p class="muted">Your trade is now running</p></div>
    <div class="stock-line">${mark(stock)}<div><h3>${esc(stock.name)}</h3><p>${esc(stock.symbol)} · ${esc(trade.duration)}</p></div><span class="pill up">+${Math.round(trade.rate * 100)}%</span></div>
    <div class="invested-box"><span>Amount invested</span><b>${inr(trade.amount)}</b></div>
    <div class="pair"><div><span>Expected profit</span><b>${inr(trade.profit)}</b></div><div class="bluebox"><span>Receive after duration</span><b>${inr(trade.receive)}</b></div></div>
    <p class="claim-note">Claim your return from Trades after ${esc(trade.duration)}.</p>
    <button class="btn" data-act="done-success">Done</button>
  </div></div></div>`;
}

function modalProfit() {
  const trade = state.profitTrade;
  const stock = stockBySymbol(trade.symbol);
  return `<div class="overlay"><div class="backdrop" data-act="close-sheet"></div><div class="modal-wrap"><div class="modal">
    <div class="blob"></div>
    <div class="hero"><div class="emoji">🏆</div><div class="kicker-pill ok">PROFIT CLAIMED</div><h2 class="ok">Congratulations!</h2><p class="muted">Your profit has been added to your wallet</p></div>
    <div class="stock-line">${mark(stock)}<div><h3>${esc(stock.name)}</h3><p>${esc(stock.symbol)} · ${esc(trade.duration)}</p></div><span class="pill up">+${Math.round(trade.rate * 100)}%</span></div>
    <div class="profit-box"><span>Profit credited</span><b>+${inr(trade.profit)}</b></div>
    <div class="pair"><div><span>Invested</span><b>${inr(trade.amount)}</b></div><div class="bluebox"><span>Total received</span><b>${inr(trade.receive)}</b></div></div>
    <button class="btn" style="margin-top:12px" data-act="close-sheet">Done</button>
  </div></div>
  <div class="close-pill">${icon("clock")} Closing in <span id="close-count">${closeLeft}s</span><span class="mini-bar"><i id="close-bar"></i></span></div>
  </div>`;
}

function overlay() {
  if (state.sheet === "view") return sheetView();
  if (state.sheet === "buy") return sheetBuy();
  if (state.sheet === "success") return modalSuccess();
  if (state.sheet === "profit") return modalProfit();
  return "";
}

function renderPage(path, params) {
  const pages = {
    "/login": pageLogin,
    "/register": pageRegister,
    "/forgot": pageForgot,
    "/home": pageHome,
    "/stocks": pageStocks,
    "/trades": pageTrades,
    "/wallet": pageWallet,
    "/deposit": pageDeposit,
    "/withdraw": pageWithdraw,
    "/profile": pageProfile,
    "/details": pageDetails,
    "/password": pagePassword,
    "/payout": pagePayout,
    "/refer": pageRefer,
    "/help": pageHelp,
    "/support": pageSupport,
    "/thread": pageThread,
    "/kyc": pageKyc,
    "/download": pageDownload,
    "/notifications": pageNotifications,
    "/settings": pageSettings,
    "/terms": () => pageSimple("Terms & Conditions", legalList(TERMS)),
    "/privacy": () => pageSimple("Privacy Policy", legalList(PRIVACY)),
    "/about": () => pageSimple("About Stock Angel", legalList(ABOUT)),
  };
  if (path === "/ticket") return pageTicket(params);
  if (path === "/admin") return pageAdmin();
  return (pages[path] || pageHome)();
}

function render() {
  const { path, params } = parseRoute();
  if (!AUTH.has(path) && path !== "/privacy" && path !== "/terms" && !state.authed) {
    if (location.hash !== "#/login") location.hash = "#/login";
    app.innerHTML = pageLogin();
    document.body.classList.remove("lock");
    return;
  }
  const html = AUTH.has(path) ? renderPage(path, params) : `<div class="frame">${renderPage(path, params)}${overlay()}</div>`;
  app.innerHTML = html;
  document.body.classList.toggle("lock", Boolean(state.sheet) || state.adminMenu);
  if (state.sheet === "profit") armClose();
  syncBanner();
}

let bannerTimer = 0;
let bannerSwapTimer = 0;
let bannerIndex = 0;
let bannerBusy = false;

function syncBanner() {
  clearInterval(bannerTimer);
  clearTimeout(bannerSwapTimer);
  bannerBusy = false;
  if (!document.getElementById("banner-slider")) return;
  bannerIndex = 0;
  bannerTimer = setInterval(() => showBanner((bannerIndex + 1) % BANNERS.length), 4000);
}

function showBanner(nextIndex) {
  const slides = [...document.querySelectorAll(".banner-slide")];
  const dots = [...document.querySelectorAll(".banner-dots button")];
  if (!slides.length || bannerBusy || nextIndex === bannerIndex) return;
  bannerBusy = true;
  const current = slides[bannerIndex];
  const next = slides[nextIndex];
  slides.forEach((slide) => slide.classList.remove("exit"));
  next.classList.remove("park");
  next.classList.add("prep");
  requestAnimationFrame(() => {
    current.classList.remove("on", "park");
    current.classList.add("exit");
    next.classList.remove("prep");
    next.classList.add("on");
  });
  dots.forEach((dot, i) => dot.classList.toggle("on", i === nextIndex));
  bannerIndex = nextIndex;
  clearTimeout(bannerSwapTimer);
  bannerSwapTimer = setTimeout(() => {
    current.classList.remove("exit");
    current.classList.add("park");
    bannerBusy = false;
  }, 560);
}

function armClose() {
  clearInterval(closeTimer);
  closeLeft = 9;
  closeTimer = setInterval(() => {
    closeLeft -= 1;
    const count = document.getElementById("close-count");
    const bar = document.getElementById("close-bar");
    if (count) count.textContent = `${Math.max(closeLeft, 0)}s`;
    if (bar) bar.style.width = `${((9 - closeLeft) / 9) * 100}%`;
    if (closeLeft <= 0) {
      clearInterval(closeTimer);
      state.sheet = null;
      render();
    }
  }, 1000);
}

function openView(symbol) {
  state.buySymbol = symbol;
  state.sheet = "view";
  state.chartTab = "candles";
  state.chartPaused = false;
  state.chartZoom = 1;
  render();
}

function openBuy(symbol) {
  state.buySymbol = symbol;
  state.buyAmount = 0;
  state.buyDur = null;
  state.fields.buyAmount = "";
  state.sheet = "buy";
  render();
}

function confirmBuy() {
  const stock = stockBySymbol(state.buySymbol);
  const amount = Number(state.buyAmount) || 0;
  const dur = DURATIONS.find((d) => d.id === state.buyDur);
  if (!dur) return;
  if (amount < 500) return toast("Minimum investment is ₹500");
  if (amount > state.balance) return toast("Insufficient balance");
  const profit = Math.round(amount * dur.rate);
  const trade = {
    symbol: stock.symbol,
    duration: dur.name,
    rate: dur.rate,
    amount,
    profit,
    receive: amount + profit,
    left: dur.id === "1h" ? "59m 55s" : dur.label,
    progress: 0.05,
    returnsOn: "Today",
  };
  state.balance -= amount;
  state.invested += amount;
  state.running.unshift(trade);
  state.lastTrade = trade;
  state.tradeTab = "running";
  state.sheet = "success";
  state.wallet.unshift({ type: "purchase", title: `Purchase: ${stock.symbol} (${dur.label})`, meta: "Trade Purchase · Just now", amount: -amount });
  render();
}

app.addEventListener("input", (event) => {
  const el = event.target.closest("[data-bind]");
  if (!el) return;
  const key = el.dataset.bind;
  state.fields[key] = el.value;
  if (key === "q") {
    state.q = el.value;
    const list = filteredStocks();
    const grid = document.getElementById("stock-grid");
    const count = document.getElementById("result-count");
    if (grid) grid.innerHTML = list.map(stockCard).join("");
    if (count) count.textContent = `${list.length} results`;
  }
  if (key === "buyAmount") state.buyAmount = el.value;
  if (key === "depositAmount") {
    const amount = Number(el.value) || 0;
    document.querySelectorAll(".quick button").forEach((btn) => btn.classList.toggle("on", Number(btn.dataset.value) === amount));
  }
});

app.addEventListener("click", (event) => {
  const goEl = event.target.closest("[data-go]");
  if (goEl) {
    event.preventDefault();
    state.sheet = null;
    state.adminMenu = false;
    go(goEl.dataset.go);
    return;
  }
  const el = event.target.closest("[data-act]");
  if (!el) return;
  const act = el.dataset.act;
  if (act === "login" || act === "register") {
    state.authed = true;
    if (act === "register" && field("regName")) state.profile.name = field("regName");
    if (field("loginMobile") || field("regMobile")) state.profile.phone = field("loginMobile") || field("regMobile");
    go("/home");
  } else if (act === "logout") {
    state.authed = false;
    go("/login");
  } else if (act === "send-otp") {
    state.otpSent = true;
    toast("OTP sent");
    render();
  } else if (act === "toggle-pass") {
    state.show[el.dataset.field] = !state.show[el.dataset.field];
    render();
  } else if (act === "toggle-agree") {
    state.agree = el.checked;
  } else if (act === "reset-pass") {
    toast("Password updated");
    go("/login");
  } else if (act === "sector") {
    state.sector = el.dataset.id;
    render();
  } else if (act === "open-sector") {
    state.sector = el.dataset.id;
    go("/stocks");
  } else if (act === "view") openView(el.dataset.symbol);
  else if (act === "buy") openBuy(el.dataset.symbol);
  else if (act === "close-sheet") {
    clearInterval(closeTimer);
    state.sheet = null;
    render();
  } else if (act === "chart-tab") {
    state.chartTab = el.dataset.tab;
    render();
  } else if (act === "pause-chart") {
    state.chartPaused = !state.chartPaused;
    render();
  } else if (act === "zoom") {
    if (el.dataset.dir === "in") state.chartZoom = Math.min(3, state.chartZoom + 1);
    if (el.dataset.dir === "out") state.chartZoom = Math.max(1, state.chartZoom - 1);
    if (el.dataset.dir === "reset") state.chartZoom = 1;
    render();
  } else if (act === "set-amount") {
    state.fields[el.dataset.target] = el.dataset.value;
    if (el.dataset.target === "buyAmount") state.buyAmount = Number(el.dataset.value);
    render();
  } else if (act === "set-dur") {
    state.buyDur = el.dataset.id;
    render();
  } else if (act === "confirm-buy") confirmBuy();
  else if (act === "done-success") {
    state.sheet = null;
    go("/trades");
  } else if (act === "trade-tab") {
    state.tradeTab = el.dataset.tab;
    render();
  } else if (act === "profit") {
    const trade = state.completed.find((t) => t.symbol === el.dataset.symbol && String(t.amount) === el.dataset.amount) || state.completed[0];
    state.profitTrade = trade;
    state.sheet = "profit";
    render();
  } else if (act === "wallet-tab") {
    state.walletTab = el.dataset.tab;
    render();
  } else if (act === "withdraw-tab") {
    state.withdrawTab = el.dataset.tab;
    render();
  } else if (act === "pay") {
    const amount = Number(field("depositAmount", "0")) || 0;
    if (amount <= 0) return toast("Enter an amount");
    state.deposits.unshift({ amount, date: "Just now", id: `sa_${Date.now()}`, status: "Pending" });
    toast("Payment submitted");
    render();
  } else if (act === "do-withdraw") {
    const amount = Number(field("withdrawAmount", "0")) || 0;
    if (amount < 400) return toast("Minimum withdrawal is ₹400");
    if (amount > state.balance) return toast("Insufficient balance");
    state.balance -= amount;
    const title = state.withdrawTab === "bank" ? "Withdrawal to bank" : `Withdrawal to UPI · ${field("wdUpi") || "UPI"}`;
    state.withdrawals.unshift({ method: state.withdrawTab, title, date: "Just now", amount, status: "Successful" });
    state.wallet.unshift({ type: "withdrawal", title, meta: "Withdrawal · Just now", amount: -amount });
    toast("Withdrawal submitted");
    render();
  } else if (act === "toggle-sound") {
    state.sounds = !state.sounds;
    render();
  } else if (act === "toggle-notifs") {
    state.notifs = !state.notifs;
    render();
  } else if (act === "save-profile") {
    state.profile.name = field("profileName", state.profile.name);
    state.profile.email = field("profileEmail", state.profile.email);
    toast("Changes saved");
  } else if (act === "save-password") {
    if (field("newPass") !== field("newPass2")) return toast("Passwords do not match");
    toast("Password saved");
    go("/details");
  } else if (act === "save-payout") {
    state.payout = {
      holder: field("payHolder"),
      bank: field("payBank"),
      account: field("payAccount"),
      confirm: field("payConfirm"),
      ifsc: field("payIfsc"),
      upi: field("payUpi"),
    };
    toast("Details saved");
  } else if (act === "faq") {
    const i = Number(el.dataset.i);
    state.faq = state.faq === i ? -1 : i;
    render();
  } else if (act === "copy-ref" || act === "share-ref") {
    navigator.clipboard?.writeText(REF_LINK).catch(() => {});
    state.copied = true;
    toast(act === "share-ref" ? "Invite link ready to share" : "Link copied");
    render();
  } else if (act === "telegram") toast("Telegram support will be connected later");
  else if (act === "fake-download") toast("App download will be connected later");
  else if (act === "submit-ticket") {
    state.tickets.unshift({ id: `#${Date.now().toString().slice(-8)}`, topic: el.dataset.topic, status: "Open", date: "Just now" });
    toast("Ticket submitted");
    go("/support");
  } else if (act === "admin-menu") {
    state.adminMenu = !state.adminMenu;
    render();
  } else if (act === "admin") {
    state.adminView = el.dataset.view;
    state.adminMenu = false;
    render();
  } else if (act === "admin-fund") toast("Funds added");
  else if (act === "banner-dot") {
    showBanner(Number(el.dataset.i));
    clearInterval(bannerTimer);
    bannerTimer = setInterval(() => showBanner((bannerIndex + 1) % BANNERS.length), 4000);
  }
});

window.addEventListener("hashchange", render);
window.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && state.sheet) {
    state.sheet = null;
    render();
  }
});

if (!location.hash) location.hash = "#/login";
else render();
