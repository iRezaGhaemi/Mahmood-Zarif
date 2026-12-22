// محمود ظریف — پرسونال برند | اسکریپت پایه

// منوی موبایل
const navToggle = document.querySelector(".nav-toggle");
const mainNav = document.querySelector(".main-nav");

if (navToggle && mainNav) {
  navToggle.addEventListener("click", () => {
    const open = mainNav.classList.toggle("open");
    navToggle.setAttribute("aria-expanded", String(open));
  });

  // بستن منو بعد از کلیک روی لینک
  mainNav.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      mainNav.classList.remove("open");
      navToggle.setAttribute("aria-expanded", "false");
    });
  });
}

// سال جاری در فوتر (با ارقام فارسی)
const yearEl = document.getElementById("year");
if (yearEl) {
  const faDigits = (n) => String(n).replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[d]);
  yearEl.textContent = faDigits(new Date().getFullYear());
}

// جلوگیری موقت از ارسال فرم (تا زمان اتصال بک‌اند)
const contactForm = document.querySelector(".contact-form");
if (contactForm) {
  contactForm.addEventListener("submit", (e) => {
    e.preventDefault();
    alert("از پیام شما سپاسگزارم؛ به‌زودی با شما در تماس خواهم بود.");
    contactForm.reset();
  });
}
