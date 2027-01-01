const slider = document.getElementById("banner-slider");
let bannerIndex = 0;
let bannerBusy = false;
let bannerTimer = 0;
let bannerSwapTimer = 0;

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

if (slider) {
  bannerTimer = setInterval(() => {
    const slides = document.querySelectorAll(".banner-slide");
    showBanner((bannerIndex + 1) % slides.length);
  }, 4000);
  slider.addEventListener("click", (event) => {
    const dot = event.target.closest("[data-banner-dot]");
    if (!dot) return;
    showBanner(Number(dot.dataset.bannerDot));
    clearInterval(bannerTimer);
    bannerTimer = setInterval(() => {
      const slides = document.querySelectorAll(".banner-slide");
      showBanner((bannerIndex + 1) % slides.length);
    }, 4000);
  });
}

document.querySelectorAll("[data-toggle-pass]").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.togglePass);
    if (!input) return;
    input.type = input.type === "password" ? "text" : "password";
  });
});

const toast = document.querySelector(".toast");
if (toast) setTimeout(() => toast.remove(), 2200);

const search = document.getElementById("stock-search");
const searchForm = document.getElementById("stock-search-form");
if (search && searchForm) {
  let timer = 0;
  search.addEventListener("input", () => {
    clearTimeout(timer);
    timer = setTimeout(() => searchForm.submit(), 250);
  });
}

document.querySelectorAll("[data-copy-ref], [data-share-ref]").forEach((button) => {
  button.addEventListener("click", async () => {
    const link = button.dataset.copyRef || button.dataset.shareRef;
    try { await navigator.clipboard.writeText(link); } catch (error) {}
    button.textContent = button.dataset.shareRef ? "Share" : "Copied";
    const note = document.createElement("div");
    note.className = "toast";
    note.textContent = button.dataset.shareRef ? "Invite link ready to share" : "Link copied";
    document.body.appendChild(note);
    setTimeout(() => note.remove(), 2200);
  });
});

document.querySelectorAll("[data-profit]").forEach((card) => {
  card.addEventListener("click", () => {
    const go = () => { location.href = card.dataset.profit; };
    if (document.body.dataset.sounds === "1") setTimeout(go, 90);
    else go();
  });
});

function inrLive(amount) {
  const fixed = Math.abs(Number(amount) || 0).toFixed(2);
  const parts = fixed.split(".");
  const last3 = parts[0].slice(-3);
  let rest = parts[0].slice(0, -3);
  if (rest) rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ",");
  return "₹" + (rest ? rest + "," : "") + last3 + "." + parts[1];
}

function pctLive(value) {
  const num = Number(value) || 0;
  return (num > 0 ? "+" : "") + num.toFixed(2) + "%";
}

function clamp(value, min, max) {
  return Math.min(max, Math.max(min, value));
}

function pickIndex(length, except) {
  if (length <= 1) return 0;
  let next = Math.floor(Math.random() * length);
  if (next === except) next = (next + 1) % length;
  return next;
}

function drawTrendChart(box, series, up, range) {
  const w = 160;
  const h = 42;
  const min = range ? range.min : Math.min(...series);
  const max = range ? range.max : Math.max(...series);
  const pts = series.map((value, i) => {
    const x = (i / Math.max(series.length - 1, 1)) * w;
    const y = h - ((value - min) / ((max - min) || 1)) * (h - 8) - 4;
    return x.toFixed(2) + "," + y.toFixed(2);
  });
  const light = up === "light-up" || up === "light-down";
  const rising = up === true || up === "light-up";
  const color = rising ? "#22c55e" : "#ef4444";
  const id = "live-" + Math.random().toString(36).slice(2, 8);
  box.innerHTML = `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="none">
    <defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${color}" stop-opacity="${light ? ".16" : ".28"}"/><stop offset="1" stop-color="${color}" stop-opacity="0"/></linearGradient></defs>
    <path d="M ${pts.join(" L ")} L ${w},${h} L 0,${h} Z" fill="url(#${id})"/>
    <polyline points="${pts.join(" ")}" fill="none" stroke="${color}" stroke-width="${light ? "1.4" : "2.2"}" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>`;
}

function startHomeLive() {
  const sectors = [...document.querySelectorAll("[data-sector-live]")];
  const trends = [...document.querySelectorAll("[data-trend-live]")];
  if (!sectors.length && !trends.length) return;

  let sectorRed = pickIndex(sectors.length, -1);
  let trendRed = pickIndex(trends.length, -1);
  const sectorState = sectors.map((el) => ({
    el,
    change: Math.abs(Number(el.dataset.change) || 1),
  }));
  const trendState = trends.map((el) => ({
    el,
    base: Number(el.dataset.base) || 0,
    price: Number(el.dataset.price) || 0,
    change: Math.abs(Number(el.dataset.change) || 1),
    series: (el.dataset.series || "").split(",").map(Number).filter((n) => !Number.isNaN(n)),
  }));

  function paintSectors() {
    sectorState.forEach((item, i) => {
      const down = i === sectorRed;
      const value = down ? -Math.abs(item.change) : Math.abs(item.change);
      const label = item.el.querySelector("[data-sector-pct]");
      if (!label) return;
      label.classList.toggle("down", down);
      label.textContent = (down ? "↘ " : "↗ ") + pctLive(value);
    });
  }

  function paintTrends() {
    trendState.forEach((item, i) => {
      const down = i === trendRed;
      const change = down ? -Math.abs(item.change) : Math.abs(item.change);
      const priceEl = item.el.querySelector("[data-trend-price]");
      const pctEl = item.el.querySelector("[data-trend-pct]");
      const chart = item.el.querySelector("[data-trend-chart]");
      if (priceEl) {
        priceEl.textContent = inrLive(item.price);
        priceEl.classList.toggle("down", down);
      }
      if (pctEl) {
        pctEl.textContent = pctLive(change);
        pctEl.classList.toggle("up", !down);
        pctEl.classList.toggle("down", down);
      }
      if (chart && item.series.length) drawTrendChart(chart, item.series, !down);
    });
  }

  paintSectors();
  paintTrends();

  setInterval(() => {
    sectorState.forEach((item, i) => {
      const step = (Math.random() * 0.08) - 0.03;
      item.change = clamp(Math.abs(item.change) + step, 0.18, 2.85);
      if (i !== sectorRed && Math.random() < 0.08) item.change = clamp(item.change + 0.04, 0.18, 2.85);
    });
    if (Math.random() < 0.22) sectorRed = pickIndex(sectors.length, sectorRed);
    paintSectors();
  }, 1400);

  setInterval(() => {
    trendState.forEach((item, i) => {
      const drift = (Math.random() - 0.48) * item.base * 0.0018;
      item.price = clamp(item.price + drift, item.base * 0.985, item.base * 1.015);
      item.change = clamp(Math.abs(item.change) + ((Math.random() * 0.08) - 0.035), 0.18, 2.9);
      const next = item.price;
      item.series.push(next);
      if (item.series.length > 22) item.series.shift();
      if (i !== trendRed && Math.random() < 0.1) item.change = clamp(item.change + 0.03, 0.18, 2.9);
    });
    if (Math.random() < 0.2) trendRed = pickIndex(trends.length, trendRed);
    paintTrends();
  }, 900);
}

startHomeLive();

function startStockSparks() {
  const cards = [...document.querySelectorAll("[data-spark-live='1']")];
  if (!cards.length) return;
  const state = cards.map((el) => {
    const series = (el.dataset.series || "").split(",").map(Number).filter((n) => !Number.isNaN(n));
    const low = Math.min(...series);
    const high = Math.max(...series);
    const pad = Math.max((high - low) * 0.18, (Number(el.dataset.base) || 1) * 0.004);
    return {
      el,
      base: Number(el.dataset.base) || 0,
      up: el.dataset.up === "1",
      change: Number(el.dataset.change) || 0,
      series,
      min: low - pad,
      max: high + pad,
    };
  });

  function paint(item) {
    const chart = item.el.querySelector("[data-spark-chart='1']");
    const pct = item.el.querySelector("[data-spark-pct='1']");
    if (chart && item.series.length) drawTrendChart(chart, item.series, item.up ? "light-up" : "light-down", item);
    if (pct) {
      pct.textContent = pctLive(item.change);
      pct.classList.toggle("up", item.up);
      pct.classList.toggle("down", !item.up);
    }
  }

  state.forEach(paint);
  setInterval(() => {
    state.forEach((item) => {
      const lastIndex = item.series.length - 1;
      const last = item.series[lastIndex] || item.base;
      item.series[lastIndex] = clamp(last + ((Math.random() - 0.5) * item.base * 0.00055), item.min, item.max);
      item.change = clamp(item.change + ((Math.random() - 0.5) * 0.14), -2.4, 2.9);
      if (Math.abs(item.change) < 0.12) item.change = item.change < 0 ? -0.18 : 0.18;
      item.up = item.change >= 0;
      paint(item);
    });
  }, 1400);
}

startStockSparks();

function drawViewChart(box, series, tab) {
  const w = 340;
  const h = 190;
  const candles = [];
  for (let i = 1; i < series.length; i += 1) {
    const o = series[i - 1];
    const c = series[i];
    const span = Math.abs(c - o);
    candles.push({
      o,
      c,
      h: Math.max(o, c) + span * 0.35 + series[series.length - 1] * 0.001,
      l: Math.min(o, c) - span * 0.35 - series[series.length - 1] * 0.001,
    });
  }
  const lows = candles.map((c) => c.l).concat(series);
  const highs = candles.map((c) => c.h).concat(series);
  const min = Math.min(...lows);
  const max = Math.max(...highs);
  const y = (v) => 12 + (1 - (v - min) / ((max - min) || 1)) * (h - 28);
  let labels = "";
  let grid = "";
  for (let i = 0; i < 5; i += 1) {
    const v = max - ((max - min) * i) / 4;
    labels += `<text x="${w - 4}" y="${y(v) + 3}" text-anchor="end" fill="#94a3b8" font-size="9">${v.toFixed(2)}</text>`;
    const yy = 12 + ((h - 28) * i) / 4;
    grid += `<line x1="0" y1="${yy}" x2="${w - 46}" y2="${yy}" stroke="#eef2f7"/>`;
  }
  if (tab === "line") {
    const pts = series.map((v, i) => {
      const x = (i / Math.max(series.length - 1, 1)) * (w - 52);
      return `${x},${y(v)}`;
    });
    box.innerHTML = `<svg class="chart-svg" viewBox="0 0 ${w} ${h}">${grid}${labels}<polyline points="${pts.join(" ")}" fill="none" stroke="#3d6bff" stroke-width="2.2"/></svg>`;
    return;
  }
  const slot = (w - 56) / Math.max(candles.length, 1);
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
  box.innerHTML = `<svg class="chart-svg" viewBox="0 0 ${w} ${h}">${grid}${labels}${bars}</svg>`;
}

function startViewLive() {
  const sheet = document.querySelector("[data-view-live='1']");
  if (!sheet) return;
  const series = (sheet.dataset.series || "").split(",").map(Number).filter((n) => !Number.isNaN(n));
  if (!series.length) return;
  const tab = sheet.dataset.chart === "line" ? "line" : "candles";
  const priceEl = sheet.querySelector("[data-view-price='1']");
  const pctEl = sheet.querySelector("[data-view-pct='1']");
  const ohlcEl = sheet.querySelector("[data-view-ohlc='1']");
  const chartEl = sheet.querySelector("[data-view-chart='1']");
  const base = Number(sheet.dataset.base) || series[series.length - 1];
  let change = Number(sheet.dataset.change) || 0;

  const paint = () => {
    const last = series[series.length - 1];
    if (priceEl) priceEl.textContent = inrLive(last);
    if (pctEl) {
      pctEl.textContent = pctLive(change);
      pctEl.classList.toggle("up", change >= 0);
      pctEl.classList.toggle("down", change < 0);
    }
    if (ohlcEl) {
      ohlcEl.textContent = `O ${series[0].toFixed(2)} · H ${Math.max(...series).toFixed(2)} · L ${Math.min(...series).toFixed(2)} · C ${last.toFixed(2)}`;
    }
    if (chartEl) drawViewChart(chartEl, series, tab);
  };

  paint();
  setInterval(() => {
    const lastIndex = series.length - 1;
    const last = series[lastIndex] || base;
    series[lastIndex] = clamp(last + ((Math.random() - 0.5) * base * 0.0012), base * 0.985, base * 1.015);
    if (series.length > 2 && Math.random() < 0.35) {
      series.push(series[lastIndex]);
      series.shift();
    }
    change = clamp(change + ((Math.random() - 0.5) * 0.12), -2.6, 2.9);
    if (Math.abs(change) < 0.12) change = change < 0 ? -0.16 : 0.16;
    paint();
  }, 1100);
}

startViewLive();

function formatTradeLeft(seconds) {
  const left = Math.max(0, Math.floor(seconds));
  const h = Math.floor(left / 3600);
  const m = Math.floor((left % 3600) / 60);
  const s = left % 60;
  if (h > 0) return `${h}h ${m}m ${String(s).padStart(2, "0")}s`;
  return `${m}m ${String(s).padStart(2, "0")}s`;
}

function startTradeTimers() {
  const cards = [...document.querySelectorAll("[data-trade-end]")];
  if (!cards.length) return;
  const tick = () => {
    const now = Date.now() / 1000;
    let reload = false;
    cards.forEach((card) => {
      const end = Number(card.dataset.tradeEnd) || 0;
      const start = Number(card.dataset.tradeStart) || (end - 3600);
      const left = end - now;
      const total = Math.max(end - start, 1);
      const label = card.querySelector("[data-trade-left='1']");
      const bar = card.querySelector("[data-trade-bar='1']");
      if (left <= 0) {
        reload = true;
        return;
      }
      if (label) label.textContent = formatTradeLeft(left);
      if (bar) bar.style.width = `${Math.max(0, Math.min(100, (left / total) * 100))}%`;
    });
    if (reload) location.reload();
  };
  tick();
  setInterval(tick, 1000);
}

startTradeTimers();

function formatAgo(seconds) {
  const diff = Math.max(0, Math.floor(seconds));
  if (diff < 45) return "Just now";
  if (diff < 3600) return `${Math.max(1, Math.floor(diff / 60))} min ago`;
  if (diff < 86400) {
    const hours = Math.max(1, Math.floor(diff / 3600));
    return `${hours} ${hours === 1 ? "hour" : "hours"} ago`;
  }
  const days = Math.floor(diff / 86400);
  if (days < 7) return `${days} ${days === 1 ? "day" : "days"} ago`;
  return "";
}

function startWalletAgo() {
  const nodes = [...document.querySelectorAll("[data-ago]")];
  if (!nodes.length) return;
  const tick = () => {
    const now = Date.now() / 1000;
    nodes.forEach((el) => {
      const ts = Number(el.dataset.ago) || 0;
      const prefix = el.dataset.agoPrefix || "";
      const label = formatAgo(now - ts);
      if (!label) return;
      el.textContent = prefix ? `${prefix} · ${label}` : label;
    });
  };
  tick();
  setInterval(tick, 10000);
}

startWalletAgo();

function startDepositWatch() {
  const box = document.querySelector("[data-deposit-history='1']");
  if (!box) return;
  const tick = () => {
    const now = Date.now() / 1000;
    let expired = false;
    box.querySelectorAll("[data-deposit-expire]").forEach((row) => {
      const deadline = Number(row.dataset.depositExpire) || 0;
      if (!deadline || now < deadline) return;
      const status = row.querySelector("[data-deposit-status='1']");
      if (status) {
        status.textContent = "Rejected";
        status.classList.remove("wait", "ok");
        status.classList.add("bad");
      }
      row.removeAttribute("data-deposit-expire");
      expired = true;
    });
    if (expired) location.reload();
  };
  tick();
  setInterval(tick, 1000);
  if (box.dataset.hasPending === "1") {
    setInterval(() => location.reload(), 8000);
  }
}

startDepositWatch();

function soundsOn() {
  return document.body.dataset.sounds === "1";
}

function audioCtx() {
  const AudioCtx = window.AudioContext || window.webkitAudioContext;
  if (!AudioCtx) return null;
  if (!audioCtx.ctx) audioCtx.ctx = new AudioCtx();
  return audioCtx.ctx;
}

function unlockAudio() {
  const ctx = audioCtx();
  if (ctx && ctx.state === "suspended") ctx.resume().catch(() => {});
}

function playClickSound() {
  if (!soundsOn()) return;
  const ctx = audioCtx();
  if (!ctx) return;
  const start = () => {
    try {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = "triangle";
      osc.frequency.setValueAtTime(980, ctx.currentTime);
      gain.gain.setValueAtTime(0.0001, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.09, ctx.currentTime + 0.006);
      gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.08);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.09);
    } catch (error) {}
  };
  if (ctx.state === "suspended") {
    ctx.resume().then(start).catch(() => {});
    return;
  }
  start();
}

function tapTarget(event) {
  const node = event.target instanceof Element ? event.target : event.target && event.target.parentElement;
  return node ? node.closest("a, button, .chip, .nav a, [data-banner-dot], [data-profit], [role='button'], [role='switch'], [role='tab']") : null;
}

let lastTapAt = 0;
function tapSound() {
  const now = Date.now();
  if (now - lastTapAt < 90) return;
  lastTapAt = now;
  playClickSound();
}

document.addEventListener("pointerdown", (event) => {
  unlockAudio();
  if (tapTarget(event)) tapSound();
}, true);

document.addEventListener("click", (event) => {
  const target = tapTarget(event);
  if (!target) return;
  tapSound();
  if (!soundsOn()) return;
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const link = target.closest("a[href]");
  if (!link || link.target === "_blank" || link.hasAttribute("download")) return;
  const href = link.getAttribute("href") || "";
  if (!href || href.startsWith("#") || href.startsWith("javascript:")) return;
  let url;
  try { url = new URL(link.href, location.href); } catch (error) { return; }
  if (url.origin !== location.origin) return;
  event.preventDefault();
  setTimeout(() => { location.href = link.href; }, 90);
}, true);

document.addEventListener("submit", (event) => {
  if (!soundsOn() || event.defaultPrevented) return;
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || form.dataset.soundWait === "1") return;
  tapSound();
  event.preventDefault();
  form.dataset.soundWait = "1";
  const submitter = event.submitter;
  setTimeout(() => {
    if (submitter && submitter.name) {
      const hidden = document.createElement("input");
      hidden.type = "hidden";
      hidden.name = submitter.name;
      hidden.value = submitter.value;
      form.appendChild(hidden);
    }
    form.submit();
  }, 90);
}, true);

document.querySelectorAll("[data-shot-preview='1']").forEach((input) => {
  input.addEventListener("change", () => {
    const box = input.closest(".shot-box");
    const file = input.files && input.files[0];
    if (!box || !file) return;
    const old = box.querySelector("img");
    if (old) old.remove();
    const img = document.createElement("img");
    img.alt = "Screenshot preview";
    img.src = URL.createObjectURL(file);
    const label = box.querySelector("span");
    if (label) label.hidden = true;
    box.appendChild(img);
  });
});

const closeCount = document.getElementById("close-count");
if (closeCount) {
  let left = 9;
  const bar = document.getElementById("close-bar");
  const timer = setInterval(() => {
    left -= 1;
    closeCount.textContent = `${Math.max(left, 0)}s`;
    if (bar) bar.style.width = `${((9 - left) / 9) * 100}%`;
    if (left <= 0) {
      clearInterval(timer);
      location.href = "index.php?page=trades&tab=completed";
    }
  }, 1000);
}

function pollTelegram() {
  const last = Number(sessionStorage.getItem("tg-poll") || 0);
  if (Date.now() - last < 20000) return;
  sessionStorage.setItem("tg-poll", String(Date.now()));
  fetch("api/public/telegram-poll.php", { credentials: "same-origin", cache: "no-store" }).catch(() => {});
}

window.addEventListener("load", () => {
  setTimeout(pollTelegram, 600);
});
