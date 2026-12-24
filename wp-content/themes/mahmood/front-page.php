<?php
/**
 * Front page — خانه (همهٔ بخش‌های صفحهٔ اصلی)
 */
get_header();
?>

  <main>


    <!-- ================= Hero ================= -->
    <section class="hero">
      <div class="hero-media">
        <video autoplay muted loop playsinline preload="metadata" poster="<?php echo MZ_URI; ?>/assets/img/hero-mahmood.jpg">
          <source src="<?php echo MZ_URI; ?>/assets/video/hero-speech.mp4" type="video/mp4">
        </video>
      </div>
      <div class="hero-overlay" aria-hidden="true"></div>

      <div class="container hero-inner">
        <div class="hero-content reveal">
          <p class="eyebrow"><span class="eyebrow-line"></span> استراتژی • معامله‌گری • آموزش</p>

          <h1>استاد محمود <em>ظریف</em></h1>
          <h2 class="hero-subtitle">استراتژیست و متخصص بازارهای مالی</h2>

          <p class="hero-lead">
            <?php echo wp_kses_post(get_theme_mod('mz_hero_lead')); ?>
          </p>

          <div class="hero-actions">
            <a href="#courses" class="btn btn-gold btn-lg">
              <i class="fa-solid fa-graduation-cap"></i> مشاهدهٔ دوره‌ها
            </a>
            <a href="#contact" class="btn btn-ghost btn-lg">
              <i class="fa-solid fa-headset"></i> مشاورهٔ رایگان
            </a>
          </div>

          <ul class="hero-badges">
            <li><i class="fa-solid fa-shield-halved"></i> مدیریت ریسک</li>
            <li><i class="fa-solid fa-crosshairs"></i> تخصص XAU/USD</li>
            <li><i class="fa-solid fa-certificate"></i> ۱۲ سال تجربهٔ عملی</li>
          </ul>
          </div>

      </div>

      <!-- تیکر -->
      <div class="ticker" aria-hidden="true">
        <div class="ticker-track">
          <span><i class="fa-solid fa-star"></i> XAU/USD — طلا</span>
          <span><i class="fa-solid fa-star"></i> EUR/USD</span>
          <span><i class="fa-solid fa-star"></i> GBP/USD</span>
          <span><i class="fa-solid fa-star"></i> USD/JPY</span>
          <span><i class="fa-solid fa-star"></i> مدیریت ریسک</span>
          <span><i class="fa-solid fa-star"></i> روانشناسی معامله</span>
          <span><i class="fa-solid fa-star"></i> استراتژی معاملاتی</span>
          <span><i class="fa-solid fa-star"></i> XAU/USD — طلا</span>
          <span><i class="fa-solid fa-star"></i> EUR/USD</span>
          <span><i class="fa-solid fa-star"></i> GBP/USD</span>
          <span><i class="fa-solid fa-star"></i> USD/JPY</span>
          <span><i class="fa-solid fa-star"></i> مدیریت ریسک</span>
          <span><i class="fa-solid fa-star"></i> روانشناسی معامله</span>
          <span><i class="fa-solid fa-star"></i> استراتژی معاملاتی</span>
        </div>
      </div>
    </section>

    <!-- ================= Stats ================= -->
    <section class="stats-band">
      <div class="container">
        <ul class="stats">
          <li class="reveal">
            <span class="stat-value"><span class="counter" data-target="12">۰</span>+</span>
            <span class="stat-label">سال فعالیت در فارکس</span>
          </li>
          <li class="reveal">
            <span class="stat-value">XAU</span>
            <span class="stat-label">تخصص ویژه در طلا</span>
          </li>
          <li class="reveal">
            <span class="stat-value"><span class="counter" data-target="1000">۰</span>+</span>
            <span class="stat-label">دانش‌آموخته تاکنون</span>
          </li>
          <li class="reveal">
            <span class="stat-value"><i class="fa-solid fa-gem"></i></span>
            <span class="stat-label">کیفیت بر حجمِ تعداد</span>
          </li>
        </ul>
      </div>
    </section>

    <!-- ================= About ================= -->
    <section class="section" id="about">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> درباره من <span class="eyebrow-line"></span></p>
          <h2 class="section-title">مسیری ۱۲ ساله در قلب <em>بازارهای مالی</em></h2>
        </header>

        <div class="about-grid">
          <div class="about-portrait reveal" aria-hidden="true">
            <div class="portrait-frame">
              <img class="portrait-photo" src="<?php echo MZ_URI; ?>/assets/img/mahmood-portrait.jpg"
                   alt="استاد محمود ظریف — استراتژیست و متخصص بازارهای مالی" loading="lazy">
              <span class="portrait-cap">استاد محمود ظریف — استراتژیست بازارهای مالی</span>
            </div>
            <div class="portrait-badge">
              <i class="fa-solid fa-award"></i>
              <div><strong>۱۲ سال</strong><small>تجربهٔ عملی</small></div>
            </div>
          </div>

          <div class="about-text reveal">
            <p>
              من استاد محمود ظریف هستم؛ استراتژیست و متخصص بازارهای مالی. فعالیت حرفه‌ای‌ام را
              سال‌ها پیش در بازار فارکس آغاز کردم و در این مسیر بازارهای مختلفی را از نزدیک
              تجربه کردم؛ اما <strong>طلا</strong> جایگاه ویژه‌ای برای من دارد.
            </p>
            <p>
              باور من این است که موفقیت در بازارهای مالی نتیجهٔ یک شبه نیست؛ حاصل سال‌ها
              تجربه، آموزش مداوم، انضباط در معامله‌گری و مدیریت سفت‌وسخت ریسک است.
              در کارم به جای وعده‌های غیرواقعی، بر پایهٔ <strong>تحلیل منطقی، استراتژی شفاف
              و مدیریت سرمایه</strong> تکیه می‌کنم — و همین اصول را به دانشجویانم منتقل می‌کنم.
            </p>

            <ul class="check-list">
              <li><i class="fa-solid fa-circle-check"></i> ۱۲ سال فعالیت مستمر در بازار فارکس</li>
              <li><i class="fa-solid fa-circle-check"></i> تخصص ویژه در معاملات طلا (XAU/USD)</li>
              <li><i class="fa-solid fa-circle-check"></i> ترکیب تحلیل تکنیکال و فاندامنتال</li>
              <li><i class="fa-solid fa-circle-check"></i> اولویت اول: حفظ سرمایه، سپس رشد آن</li>
              <li><i class="fa-solid fa-circle-check"></i> استراتژی شفاف، بدون ادعاهای غیرواقعی</li>
            </ul>

            <a href="#courses" class="btn btn-gold"><i class="fa-solid fa-arrow-left"></i> مسیر یادگیری را شروع کن</a>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= Expertise ================= -->
    <section class="section section-alt" id="expertise">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> تخصص‌ها <span class="eyebrow-line"></span></p>
          <h2 class="section-title">حوزه‌های <em>فعالیت</em> من</h2>
        </header>

        <div class="cards-grid">
          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-coins"></i></div>
            <h3>معاملات طلا (XAU/USD)</h3>
            <p>تحلیل و معاملهٔ طلا در فارکس؛ از روندهای کلان انس جهانی تا نقاط ورود و خروج دقیق بر پایهٔ ساختار بازار.</p>
          </article>

          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-chart-candlestick"></i></div>
            <h3>بازار فارکس</h3>
            <p>۱۲ سال آشنایی عمیق با جفت‌ارزها، نوسانات و رفتار معامله‌گران؛ درک درستی از زمان‌بندی و نقدینگی بازار.</p>
          </article>

          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-compass"></i></div>
            <h3>طراحی استراتژی معاملاتی</h3>
            <p>طراحی استراتژی متناسب با سبک و سطح ریسک هر معامله‌گر، با قوانین مشخص برای ورود، خروج، حد ضرر و حد سود.</p>
          </article>

          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h3>مدیریت ریسک و سرمایه</h3>
            <p>مهم‌ترین بخش هر معامله؛ ساختارهایی برای کنترل ضرر، تناسب حجم معامله و حفظ سرمایه در بلندمدت.</p>
          </article>

          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-microscope"></i></div>
            <h3>تحلیل تکنیکال و فاندامنتال</h3>
            <p>ترکیب بررسی چارت‌ها با اخبار و رویدادهای اقتصادی کلان؛ برای درک دلایل حرکت قیمت، نه فقط خودِ حرکت.</p>
          </article>

          <article class="card reveal">
            <div class="card-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
            <h3>آموزش و منتورشیپ</h3>
            <p>انتقال تجربهٔ ۱۲ ساله به معامله‌گران مبتدی تا پیشرفته؛ با تمرکز بر انضباط، روانشناسی و ساخت سیستم شخصی.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- ================= Courses ================= -->
    <section class="section courses" id="courses">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> دوره‌های آموزشی <span class="eyebrow-line"></span></p>
          <h2 class="section-title">سرمایهٔ اصلی تو، <em>دانش توست</em></h2>
          <p class="section-lead">
            دوره‌های من از تجربهٔ ۱۲ سالهٔ معامله‌گری در بازار ساخته شده‌اند؛
            بدون وعده‌های غیرواقعی، با تمرکز بر مهارت عملی و انضباط.
          </p>
        </header>

        <div class="courses-grid">
          <!-- دوره ۱ -->
          <article class="course reveal">
            <div class="course-banner">
              <img src="<?php echo MZ_URI; ?>/assets/img/course-basics.jpg" alt="بنر دورهٔ ورود به فارکس" loading="lazy">
              <button type="button" class="play-btn video-trigger" data-video="" data-spot="1"
                      data-title="تیزر دورهٔ ورود به فارکس" aria-label="پخش تیزر دوره">
                <i class="fa-solid fa-play"></i>
              </button>
              <span class="banner-badge"><i class="fa-solid fa-desktop"></i> پخش با اسپات پلیر</span>
            </div>
            <div class="course-body">
            <div class="course-head">
              <span class="course-icon"><i class="fa-solid fa-seedling"></i></span>
              <span class="course-level">مبتدی</span>
            </div>
            <h3 class="course-title">ورود به فارکس</h3>
            <p class="course-desc">از صفر تا اولین معاملهٔ حرفه‌ای؛ ساخت پایهٔ محکم برای ورود امن به بازارهای مالی.</p>

            <div class="course-price">
              <span class="price-value">۹٬۸۰۰٬۰۰۰</span>
              <span class="currency">تومان</span>
            </div>

            <ul class="course-features">
              <li><i class="fa-solid fa-check"></i> مبانی بازار فارکس و جفت‌ارزها</li>
              <li><i class="fa-solid fa-check"></i> کار با پلتفرم معاملاتی</li>
              <li><i class="fa-solid fa-check"></i> مبانی تحلیل تکنیکال</li>
              <li><i class="fa-solid fa-check"></i> اصول مدیریت سرمایه</li>
              <li><i class="fa-solid fa-check"></i> پشتیبانی و رفع اشکال</li>
            </ul>

            <a href="<?php echo mahmood_course_url('course-basics'); ?>" class="btn btn-ghost course-cta">جزئیات و ثبت‌نام</a>
            </div>
          </article>

          <!-- دوره ۲ — ویژه -->
          <article class="course course-featured reveal">
            <span class="course-tag">پرفروش‌ترین</span>
            <div class="course-banner">
              <img src="<?php echo MZ_URI; ?>/assets/img/course-gold.jpg" alt="بنر دورهٔ مسیر طلا XAU/USD" loading="lazy">
              <button type="button" class="play-btn video-trigger" data-video="" data-spot="1"
                      data-title="تیزر دورهٔ مسیر طلا" aria-label="پخش تیزر دوره">
                <i class="fa-solid fa-play"></i>
              </button>
              <span class="banner-badge"><i class="fa-solid fa-desktop"></i> پخش با اسپات پلیر</span>
            </div>
            <div class="course-body">
            <div class="course-head">
              <span class="course-icon"><i class="fa-solid fa-coins"></i></span>
              <span class="course-level">پیشرفته</span>
            </div>
            <h3 class="course-title">مسیر طلا — XAU/USD</h3>
            <p class="course-desc">دورهٔ تخصصی معاملهٔ طلا؛ همان مهارتی که ۱۲ سال تمرکز من روی آن بوده است.</p>

            <div class="course-price">
              <span class="price-value">۱۸٬۹۰۰٬۰۰۰</span>
              <span class="currency">تومان</span>
            </div>

            <ul class="course-features">
              <li><i class="fa-solid fa-check"></i> تحلیل ساختاری انس جهانی</li>
              <li><i class="fa-solid fa-check"></i> استراتژی اختصاصی ورود و خروج</li>
              <li><i class="fa-solid fa-check"></i> سناریوسازی و معامله بر اساس اخبار</li>
              <li><i class="fa-solid fa-check"></i> مدیریت ریسک در نوسانات شدید</li>
              <li><i class="fa-solid fa-check"></i> بررسی زندهٔ معاملات و رفع اشکال</li>
              <li><i class="fa-solid fa-check"></i> پشتیبانی مستمر</li>
            </ul>

            <a href="<?php echo mahmood_course_url('course-gold'); ?>" class="btn btn-gold course-cta">جزئیات و ثبت‌نام</a>
            </div>
          </article>

          <!-- دوره ۳ -->
          <article class="course reveal">
            <div class="course-banner">
              <img src="<?php echo MZ_URI; ?>/assets/img/course-mentor.jpg" alt="بنر منتورشیپ خصوصی" loading="lazy">
              <button type="button" class="play-btn video-trigger" data-video="" data-spot="1"
                      data-title="معرفی منتورشیپ خصوصی" aria-label="پخش ویدیو معرفی">
                <i class="fa-solid fa-play"></i>
              </button>
              <span class="banner-badge"><i class="fa-solid fa-desktop"></i> پخش با اسپات پلیر</span>
            </div>
            <div class="course-body">
            <div class="course-head">
              <span class="course-icon"><i class="fa-solid fa-user-tie"></i></span>
              <span class="course-level">خصوصی</span>
            </div>
            <h3 class="course-title">منتورشیپ خصوصی</h3>
            <p class="course-desc">منتورشیپ فردی با استاد محمود ظریف؛ طراحی سیستم معاملاتی شخصی خودت، قدم‌به‌قدم.</p>

            <div class="course-price">
              <span class="price-value">۳۹٬۹۰۰٬۰۰۰</span>
              <span class="currency">تومان</span>
            </div>

            <ul class="course-features">
              <li><i class="fa-solid fa-check"></i> جلسات خصوصی یک‌به‌یک</li>
              <li><i class="fa-solid fa-check"></i> طراحی سیستم معاملاتی شخصی</li>
              <li><i class="fa-solid fa-check"></i> Review و بازبینی معاملات</li>
              <li><i class="fa-solid fa-check"></i> برنامهٔ توسعهٔ فردی معامله‌گری</li>
              <li><i class="fa-solid fa-check"></i> دسترسی مستقیم در طول دوره</li>
            </ul>

            <a href="<?php echo mahmood_course_url('course-mentor'); ?>" class="btn btn-ghost course-cta">جزئیات و ثبت‌نام</a>
            </div>
          </article>
        </div>

        <p class="courses-note reveal">
          <i class="fa-solid fa-circle-info"></i>
          برای اطلاع از شرایط پرداخت اقساطی و تخفیف‌های ثبت‌نام، از طریق فرم زیر یا تلگرام در تماس باشید.
        </p>
      </div>
    </section>

    <!-- ================= Quote band ================= -->
    <section class="quote-band">
      <div class="container reveal">
        <i class="fa-solid fa-quote-right quote-icon"></i>
        <blockquote>
          در بازار طلا، <em>انضباط</em> از پیش‌بینی مهم‌تر است؛
          اول یاد بگیر سرمایه‌ات را نگه داری، بعد یاد بگیر چطور رشدش بدهی.
        </blockquote>
        <cite>— استاد محمود ظریف</cite>
      </div>
    </section>

    <!-- ================= رضایت دانشجویان ================= -->
    <section class="section section-alt" id="testimonials">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> رضایت دانشجویان <span class="eyebrow-line"></span></p>
          <h2 class="section-title">بیش از <em>۱۰۰۰ دانش‌آموخته</em> تا امروز</h2>
          <p class="section-lead">
            صدای کسانی که مسیر را با هم طی کرده‌ایم؛ نظرات واقعی دانشجویان دوره‌های
            فارکس و طلا را از زبان خودشان بشنوید.
          </p>
        </header>

        <div class="videos-grid">
          <article class="video-card reveal">
            <button type="button" class="video-thumb video-trigger" data-video="" data-title="رضایت سارا از دورهٔ مسیر طلا">
              <img src="<?php echo MZ_URI; ?>/assets/img/student-1.jpg" alt="ویدیو رضایت دانشجوی دورهٔ طلا" loading="lazy">
              <span class="play-btn play-btn-sm"><i class="fa-solid fa-play"></i></span>
              <span class="video-duration"><i class="fa-solid fa-clock"></i> ۲:۳۵</span>
            </button>
            <div class="video-meta">
              <strong>سارا ا.</strong>
              <small><i class="fa-solid fa-medal"></i> دانش‌آموختهٔ دورهٔ مسیر طلا</small>
            </div>
          </article>

          <article class="video-card reveal">
            <button type="button" class="video-thumb video-trigger" data-video="" data-title="رضایت امیر از دورهٔ ورود به فارکس">
              <img src="<?php echo MZ_URI; ?>/assets/img/student-2.jpg" alt="ویدیو رضایت دانشجوی دورهٔ فارکس" loading="lazy">
              <span class="play-btn play-btn-sm"><i class="fa-solid fa-play"></i></span>
              <span class="video-duration"><i class="fa-solid fa-clock"></i> ۳:۱۰</span>
            </button>
            <div class="video-meta">
              <strong>امیر ح.</strong>
              <small><i class="fa-solid fa-medal"></i> دانش‌آموختهٔ دورهٔ ورود به فارکس</small>
            </div>
          </article>

          <article class="video-card reveal">
            <button type="button" class="video-thumb video-trigger" data-video="" data-title="رضایت پویا از منتورشیپ خصوصی">
              <img src="<?php echo MZ_URI; ?>/assets/img/student-3.jpg" alt="ویدیو رضایت دانشجوی منتورشیپ" loading="lazy">
              <span class="play-btn play-btn-sm"><i class="fa-solid fa-play"></i></span>
              <span class="video-duration"><i class="fa-solid fa-clock"></i> ۱:۵۸</span>
            </button>
            <div class="video-meta">
              <strong>پویا م.</strong>
              <small><i class="fa-solid fa-medal"></i> دانش‌آموختهٔ منتورشیپ خصوصی</small>
            </div>
          </article>
        </div>

        <div class="graduates-band reveal">
          <div class="graduates-num">
            <span class="counter" data-target="1000">۰</span><span class="plus">+</span>
          </div>
          <div class="graduates-text">
            <strong>دانش‌آموخته در ۱۲ سال گذشته</strong>
            <p>از مبتدی‌هایی که تازه وارد بازار شدند تا معامله‌گران حرفه‌ای؛ به جمع آن‌ها بپیوندید.</p>
          </div>
          <a href="#courses" class="btn btn-gold"><i class="fa-solid fa-graduation-cap"></i> شروع یادگیری</a>
        </div>
      </div>
    </section>

    <!-- ================= Process ================= -->
    <section class="section section-alt" id="process">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> مسیر یادگیری <span class="eyebrow-line"></span></p>
          <h2 class="section-title">از اولین قدم تا <em>معامله‌گری حرفه‌ای</em></h2>
        </header>

        <ol class="steps">
          <li class="step reveal">
            <span class="step-num">۰۱</span>
            <div class="step-icon"><i class="fa-solid fa-comments"></i></div>
            <h3>مشاورهٔ رایگان</h3>
            <p>در مورد سطح، اهداف و زمان‌بندی‌ات صحبت می‌کنیم تا بهترین مسیر را انتخاب کنی.</p>
          </li>
          <li class="step reveal">
            <span class="step-num">۰۲</span>
            <div class="step-icon"><i class="fa-solid fa-book-open-reader"></i></div>
            <h3>یادگیری ساختارمند</h3>
            <p>سرفصل‌های دوره به‌صورت پلکانی، از مبانی تا استراتژی‌های پیشرفته، همراه با مثال‌های واقعی بازار.</p>
          </li>
          <li class="step reveal">
            <span class="step-num">۰۳</span>
            <div class="step-icon"><i class="fa-solid fa-keyboard"></i></div>
            <h3>تمرین و معاملهٔ تحت نظر</h3>
            <p>معاملات را در کنار هم بررسی می‌کنیم؛ اشتباهات را اصلاح می‌کنیم و سیستم شخصی‌ات را می‌سازیم.</p>
          </li>
          <li class="step reveal">
            <span class="step-num">۰۴</span>
            <div class="step-icon"><i class="fa-solid fa-trophy"></i></div>
            <h3>استقلال معاملاتی</h3>
            <p>با انضباط، برنامهٔ مدیریت سرمایه و استراتژی مشخص، آمادهٔ معامله به‌صورت مستقل می‌شوی.</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- ================= FAQ ================= -->
    <section class="section" id="faq">
      <div class="container container-narrow">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> سوالات متداول <span class="eyebrow-line"></span></p>
          <h2 class="section-title">قبل از <em>ثبت‌نام</em> بدان</h2>
        </header>

        <div class="faq-list">
          <details class="faq-item reveal">
            <summary><span>برای شرکت در دوره‌ها پیش‌نیاز خاصی لازم است؟</span><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body">
              <p>خیر. دورهٔ «ورود به فارکس» از صفر شروع می‌شود؛ فقط به یک کامپیوتر یا موبایل با اینترنت و جدیت در یادگیری نیاز دارید. دورهٔ طلا برای کسانی است که مبانی را گذرانده‌اند.</p>
            </div>
          </details>

          <details class="faq-item reveal">
            <summary><span>دوره‌ها به‌صورت حضوری است یا آنلاین؟</span><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body">
              <p>همهٔ دوره‌ها به‌صورت آنلاین و با کیفیت بالا برگزار می‌شوند؛ ضبط جلسات در اختیار شما قرار می‌گیرد و در طول دوره پشتیبانی خواهید داشت.</p>
            </div>
          </details>

          <details class="faq-item reveal">
            <summary><span>آیا بعد از دوره هم پشتیبانی دارم؟</span><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body">
              <p>بله. پشتیبانی و رفع اشکال بخشی از دوره است؛ دانشجویان می‌توانند سوالات و معاملات خود را تا مدت مشخصی پس از پایان دوره با مطرح کنند.</p>
            </div>
          </details>

          <details class="faq-item reveal">
            <summary><span>سود تضمین‌شده دارید؟!</span><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body">
              <p>نه — و از هرکسی که چنین وعده‌ای دهد دوری کنید. بازارهای مالی ریسک دارند؛ آنچه من ارائه می‌دهم دانش، استراتژی و مدیریت ریسک است تا شانس موفقیت شما به‌مرور واقع‌بینانه بالا برود.</p>
            </div>
          </details>

          <details class="faq-item reveal">
            <summary><span>روش پرداخت چگونه است؟</span><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body">
              <p>پرداخت به‌صورت نقدی یا اقساطی امکان‌پذیر است. برای اطلاع از جزئیات و شرایط، از طریق فرم تماس یا تلگرام پیام بدهید.</p>
            </div>
          </details>
        </div>
      </div>
    </section>

    <!-- ================= Instagram ================= -->
    <section class="section section-alt" id="instagram">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> اینستاگرام <span class="eyebrow-line"></span></p>
          <h2 class="section-title">در <em>اینستاگرام</em> هم کنار شما هستم</h2>
          <p class="section-lead">
            تحلیل‌های روزانه، پشت‌صحنهٔ معاملات و نکته‌های کاربردی را در اینستاگرام دنبال کنید.
          </p>
        </header>

        <div class="ig-stage reveal">
          <div class="ig-phone" aria-hidden="true">
            <span class="ig-phone-notch"></span>
            <div class="ig-phone-screen">
              <div class="igp-status">
                <span>۹:۴۱</span>
                <span><i class="fa-solid fa-signal"></i><i class="fa-solid fa-wifi"></i><i class="fa-solid fa-battery-full"></i></span>
              </div>
              <div class="igp-head">
                <i class="fa-solid fa-chevron-right"></i>
                <span>@mahmoodzarif</span>
                <i class="fa-solid fa-ellipsis"></i>
              </div>
              <div class="igp-profile">
                <img class="igp-avatar" src="<?php echo MZ_URI; ?>/assets/img/mahmood-portrait.jpg" alt="">
                <div class="igp-stats">
                  <div><b>۲۴</b><span>پست</span></div>
                  <div><b>۱۰۰۰+</b><span>دنبال‌کننده</span></div>
                  <div><b>۱۸۰</b><span>دنبال‌شونده</span></div>
                </div>
              </div>
              <div class="igp-bio">
                <strong>استاد محمود ظریف</strong>
                <span>استراتژیست و متخصص بازارهای مالی</span>
                <span>فارکس • XAU/USD • دوره‌های آموزشی</span>
                <em>mahmoodzarif.com</em>
              </div>
              <div class="igp-actions">
                <span class="igp-follow">دنبال کردن</span>
                <span class="igp-msg">پیام</span>
              </div>
              <div class="igp-highlights">
                <span><i class="fa-solid fa-graduation-cap"></i><small>دوره‌ها</small></span>
                <span><i class="fa-solid fa-coins"></i><small>طلا</small></span>
                <span><i class="fa-solid fa-chart-line"></i><small>تحلیل</small></span>
                <span><i class="fa-solid fa-star"></i><small>نکات</small></span>
              </div>
              <div class="igp-tabs">
                <i class="fa-solid fa-table-cells"></i>
                <i class="fa-solid fa-clapperboard"></i>
                <i class="fa-solid fa-tag"></i>
              </div>
              <div class="igp-grid">
                <img src="<?php echo MZ_URI; ?>/assets/img/mahmood-portrait.jpg" alt="">
                <img src="<?php echo MZ_URI; ?>/assets/img/hero-mahmood.jpg" alt="">
                <img src="<?php echo MZ_URI; ?>/assets/img/course-gold.jpg" alt="">
                <img src="<?php echo MZ_URI; ?>/assets/img/student-1.jpg" alt="">
                <img src="<?php echo MZ_URI; ?>/assets/img/course-basics.jpg" alt="">
                <img src="<?php echo MZ_URI; ?>/assets/img/student-3.jpg" alt="">
              </div>
              <div class="igp-nav">
                <i class="fa-solid fa-house"></i>
                <i class="fa-solid fa-magnifying-glass"></i>
                <i class="fa-solid fa-clapperboard"></i>
                <i class="fa-solid fa-bag-shopping"></i>
                <span class="igp-me"></span>
              </div>
            </div>
          </div>
        </div>

        <div class="ig-follow reveal">
          <a class="btn btn-gold btn-lg" href="https://www.instagram.com/mahmoodzarif/" target="_blank" rel="noopener">
            <i class="fa-brands fa-instagram"></i> دنبال کردن در اینستاگرام
          </a>
        </div>
      </div>
    </section>

    <!-- ================= Contact / CTA ================= -->
    <section class="section section-cta" id="contact">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> تماس با من <span class="eyebrow-line"></span></p>
          <h2 class="section-title">بیایید <em>گفتگو</em> را شروع کنیم</h2>
          <p class="section-lead">
            برای انتخاب دوره، شرایط ثبت‌نام یا مشاورهٔ رایگان، پیام بدهید؛
            در اسرع وقت پاسخ می‌دهم.
          </p>
        </header>

        <div class="contact-wrap">
          <form class="contact-form reveal" action="#" method="post">
            <div class="form-row">
              <div class="form-field">
                <label for="name"><i class="fa-solid fa-user"></i> نام و نام خانوادگی</label>
                <input type="text" id="name" name="name" placeholder="نام شما" required>
              </div>
              <div class="form-field">
                <label for="phone"><i class="fa-solid fa-phone"></i> شماره تماس</label>
                <input type="tel" id="phone" name="phone" placeholder="۰۹۱۲..." dir="ltr">
              </div>
            </div>
            <div class="form-field">
              <label for="interest"><i class="fa-solid fa-layer-group"></i> علاقه‌مند به</label>
              <select id="interest" name="interest">
                <option>دورهٔ ورود به فارکس</option>
                <option>دورهٔ مسیر طلا (XAU/USD)</option>
                <option>منتورشیپ خصوصی</option>
                <option>مشاورهٔ معاملاتی</option>
              </select>
            </div>
            <div class="form-field">
              <label for="message"><i class="fa-solid fa-envelope"></i> پیام شما</label>
              <textarea id="message" name="message" rows="5" placeholder="سوال یا درخواست خود را بنویسید..." required></textarea>
            </div>
            <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true" placeholder="وبسایت">
            <button type="submit" class="btn btn-gold btn-lg btn-block">
              <i class="fa-solid fa-paper-plane"></i> ارسال پیام
            </button>
            <p class="form-status" role="status" aria-live="polite"></p>
          </form>

          <aside class="contact-aside reveal">
            <h3>راه‌های ارتباطی</h3>
            <a href="<?php echo esc_url(get_theme_mod('mz_telegram_url')); ?>" class="contact-link" target="_blank" rel="noopener">
              <span class="contact-link-icon"><i class="fa-brands fa-telegram"></i></span>
              <div><strong>تلگرام</strong><small><?php echo esc_html(get_theme_mod('mz_telegram_handle')); ?></small></div>
            </a>
            <a href="<?php echo esc_url(get_theme_mod('mz_instagram_url')); ?>" class="contact-link" target="_blank" rel="noopener">
              <span class="contact-link-icon"><i class="fa-brands fa-instagram"></i></span>
              <div><strong>اینستاگرام</strong><small><?php echo esc_html(get_theme_mod('mz_instagram_handle')); ?></small></div>
            </a>
            <a href="mailto:<?php echo esc_attr(get_theme_mod('mz_email')); ?>" class="contact-link">
              <span class="contact-link-icon"><i class="fa-solid fa-envelope"></i></span>
              <div><strong>ایمیل</strong><small><?php echo esc_html(get_theme_mod('mz_email')); ?></small></div>
            </a>

            <div class="contact-note">
              <i class="fa-solid fa-clock"></i>
              <p>پاسخ‌گویی معمولاً کمتر از ۲۴ ساعت در روزهای کاری.</p>
            </div>
          </aside>
        </div>
      </div>
    </section>


  </main>

<?php get_footer(); ?>
