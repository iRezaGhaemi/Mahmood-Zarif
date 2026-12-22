// محمود ظریف — پرسونال برند | اسکریپت اصلی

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

// ---------- ارسال فرم (تا زمان اتصال بک‌اند) ----------
const contactForm = document.querySelector(".contact-form");
if (contactForm) {
  contactForm.addEventListener("submit", (e) => {
    e.preventDefault();
    alert("پیام شما ثبت شد؛ به‌زودی با شما در تماس خواهم بود. 🙏");
    contactForm.reset();
  });
}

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
