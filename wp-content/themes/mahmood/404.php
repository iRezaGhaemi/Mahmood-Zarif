<?php
/**
 * 404 — صفحهٔ یافت نشد
 */
get_header();
?>

  <main>
    <section class="section">
      <div class="container container-narrow" style="text-align:center;">
        <header class="section-head">
          <p class="eyebrow centered"><span class="eyebrow-line"></span> 404 <span class="eyebrow-line"></span></p>
          <h1 class="section-title">صفحه‌ای <em>پیدا نشد</em></h1>
        </header>
        <p class="section-lead">صفحهٔ موردنظر وجود ندارد یا جابه‌جا شده است.</p>
        <p><a class="btn btn-gold" href="<?php echo esc_url(home_url('/')); ?>">بازگشت به صفحهٔ اصلی</a></p>
      </div>
    </section>
  </main>

<?php get_footer(); ?>
