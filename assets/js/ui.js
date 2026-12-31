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
    location.href = card.dataset.profit;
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
