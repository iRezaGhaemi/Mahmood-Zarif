// استاد محمود ظریف — پرسونال برند | اسکریپت اصلی

// ---------- منوی موبایل ----------
const navToggle = document.querySelector(".nav-toggle");
const mainNav = document.querySelector(".main-nav");

if (navToggle && mainNav) {
  navToggle.addEventListener("click", () => {
    const open = mainNav.classList.toggle("open");
    navToggle.setAttribute("aria-expanded", String(open));
  });

  mainNav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      mainNav.classList.remove("open");
      navToggle.setAttribute("aria-expanded", "false");
    });
  });
}

// ---------- حالت اسکرول هدر ----------
const header = document.querySelector(".site-header");
const onScroll = () => {
  if (header) header.classList.toggle("scrolled", window.scrollY > 24);
};
window.addEventListener("scroll", onScroll, { passive: true });
onScroll();

// ---------- انیمیشن ظهور هنگام اسکرول ----------
const revealEls = document.querySelectorAll(".reveal");
if ("IntersectionObserver" in window) {
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          io.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
  );
  revealEls.forEach((el) => io.observe(el));
} else {
  revealEls.forEach((el) => el.classList.add("visible"));
}

// ---------- سال جاری در فوتر (ارقام فارسی) ----------
const yearEl = document.getElementById("year");
if (yearEl) {
  const faDigits = (n) => String(n).replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[d]);
  yearEl.textContent = faDigits(new Date().getFullYear());
}

// ---------- ارسال فرم (ذخیره در دیتابیس از طریق REST وردپرس) ----------
const contactForm = document.querySelector(".contact-form");
if (contactForm) {
  const formStatus = contactForm.querySelector(".form-status");
  const submitBtn = contactForm.querySelector('button[type="submit"]');
  const setStatus = (text, kind) => {
    if (!formStatus) return;
    formStatus.textContent = text;
    formStatus.className = "form-status" + (kind ? " " + kind : "");
  };

  contactForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const btnHtml = submitBtn ? submitBtn.innerHTML : "";
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> در حال ارسال...';
    }
    setStatus("");
    try {
      const fd = new FormData(contactForm);
      const payload = {};
      fd.forEach((value, key) => {
        payload[key] = value;
      });
      const res = await fetch((window.MZ_CFG && window.MZ_CFG.restUrl) || "api/contact.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => null);
      if (res.ok && data && data.ok) {
        contactForm.reset();
        setStatus("پیام شما با موفقیت ثبت شد؛ به‌زودی با شما در تماس خواهم بود. 🙏", "ok");
      } else if (res.status === 429) {
        setStatus("تعداد درخواست‌ها زیاد است؛ لطفاً کمی بعد دوباره تلاش کنید.", "err");
      } else if (res.status === 503 || (data && data.error === "unavailable")) {
        setStatus("ارسال پیام موقتاً در دسترس نیست؛ لطفاً از راه‌های ارتباطی کنار فرم استفاده کنید.", "err");
      } else if (!data) {
        setStatus("ارسال پیام فقط روی دامنهٔ اصلی mahmoodzarif.com فعال است؛ لطفاً از راه‌های ارتباطی کنار فرم استفاده کنید.", "err");
      } else {
        setStatus("ارسال ناموفق بود؛ لطفاً دوباره تلاش کنید.", "err");
      }
    } catch (err) {
      setStatus("ارسال پیام فقط روی دامنهٔ اصلی mahmoodzarif.com فعال است؛ لطفاً از راه‌های ارتباطی کنار فرم استفاده کنید.", "err");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = btnHtml;
      }
    }
  });
}

// ---------- شمارنده‌های متحرک (ارقام فارسی) ----------
const faDigits = (n) => String(n).replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[d]);

const counters = document.querySelectorAll(".counter");
if ("IntersectionObserver" in window && counters.length) {
  const counterIO = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        counterIO.unobserve(el);
        const target = parseInt(el.dataset.target, 10) || 0;
        const duration = 1600;
        const start = performance.now();
        const tick = (now) => {
          const p = Math.min((now - start) / duration, 1);
          const eased = 1 - Math.pow(1 - p, 3);
          el.textContent = faDigits(Math.round(target * eased));
          if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
      });
    },
    { threshold: 0.4 }
  );
  counters.forEach((el) => counterIO.observe(el));
} else {
  counters.forEach((el) => {
    el.textContent = faDigits(el.dataset.target || "0");
  });
}

// ---------- مودال ویدیو ----------
const videoModal = document.getElementById("videoModal");
const videoModalBody = document.getElementById("videoModalBody");

const SPOT_PANEL_HTML = `
  <div class="spot-panel">
    <span class="spot-icon"><i class="fa-solid fa-play"></i></span>
    <h3>پخش ویدیوها با اسپات پلیر</h3>
    <p>
      ویدیوهای این دوره در نرم‌افزار امن <strong>اسپات پلیر (SpotPlayer)</strong> پخش می‌شوند.
      پس از ثبت‌نام، کد لایسنس اختصاصی برای شما ارسال خواهد شد.
    </p>
    <div class="spot-actions">
      <a class="btn btn-gold" href="https://app.spotplayer.ir/player" target="_blank" rel="noopener">
        <i class="fa-solid fa-download"></i> دریافت اسپات پلیر
      </a>
      <button type="button" class="btn btn-ghost" data-close>
        <i class="fa-solid fa-xmark"></i> بستن
      </button>
    </div>
    <span class="spot-hint">ویندوز • مک • اندروید — پخش با کد لایسنس</span>
  </div>
`;

const toEmbed = (url) => {
  // تبدیل لینک یوتیوب به لینک امبد
  const yt = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]{6,})/);
  if (yt) return `https://www.youtube.com/embed/${yt[1]}?autoplay=1`;
  return url;
};

const openVideoModal = (trigger) => {
  if (!videoModal || !videoModalBody) return;
  const videoUrl = (trigger.dataset.video || "").trim();
  const isSpot = trigger.dataset.spot === "1";

  if (videoUrl) {
    videoModalBody.innerHTML = `<iframe src="${toEmbed(videoUrl)}" title="${trigger.dataset.title || "ویدیو"}"
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
      allowfullscreen></iframe>`;
  } else if (isSpot) {
    videoModalBody.innerHTML = SPOT_PANEL_HTML;
  } else {
    videoModalBody.innerHTML = SPOT_PANEL_HTML;
  }

  videoModal.hidden = false;
  document.body.style.overflow = "hidden";
};

const closeVideoModal = () => {
  if (!videoModal) return;
  videoModal.hidden = true;
  videoModalBody.innerHTML = "";
  document.body.style.overflow = "";
};

document.querySelectorAll(".video-trigger").forEach((btn) => {
  btn.addEventListener("click", () => openVideoModal(btn));
});

if (videoModal) {
  videoModal.addEventListener("click", (e) => {
    if (e.target.closest("[data-close]")) closeVideoModal();
  });
}

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeVideoModal();
});

// ---------- FAQ: بستن بقیهٔ آیتم‌ها هنگام باز کردن یکی ----------
const faqItems = document.querySelectorAll(".faq-item");
faqItems.forEach((item) => {
  item.addEventListener("toggle", () => {
    if (item.open) {
      faqItems.forEach((other) => {
        if (other !== item) other.open = false;
      });
    }
  });
});
