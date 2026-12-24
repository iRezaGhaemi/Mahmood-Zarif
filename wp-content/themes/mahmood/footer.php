<?php
/**
 * Footer — مودال ویدیو + فوتر + اسکریپت‌ها
 */
?>

  <!-- ================= ویدیو مودال ================= -->
  <div class="video-modal" id="videoModal" hidden>
    <div class="video-modal-backdrop" data-close></div>
    <div class="video-modal-dialog" role="dialog" aria-modal="true" aria-label="پخش ویدیو">
      <button type="button" class="video-modal-close" data-close aria-label="بستن">
        <i class="fa-solid fa-xmark"></i>
      </button>
      <div class="video-modal-body" id="videoModalBody"></div>
    </div>
  </div>

  <!-- ================= Footer ================= -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-top">
        <div class="footer-brand">
          <img class="footer-logo" src="<?php echo esc_url(MZ_URI); ?>/assets/img/logo.png" alt="استاد محمود ظریف">
        </div>

        <nav class="footer-nav" aria-label="منوی فوتر">
          <a href="<?php echo esc_url(home_url('/#about')); ?>">درباره من</a>
          <a href="<?php echo esc_url(home_url('/#expertise')); ?>">تخصص‌ها</a>
          <a href="<?php echo esc_url(home_url('/#courses')); ?>">دوره‌ها</a>
          <a href="<?php echo esc_url(home_url('/#faq')); ?>">سوالات</a>
          <a href="<?php echo esc_url(home_url('/#instagram')); ?>">اینستاگرام</a>
          <a href="<?php echo esc_url(home_url('/#contact')); ?>">تماس</a>
        </nav>

        <div class="footer-social">
          <a href="<?php echo esc_url(get_theme_mod('mz_telegram_url')); ?>" aria-label="تلگرام"><i class="fa-brands fa-telegram"></i></a>
          <a href="<?php echo esc_url(get_theme_mod('mz_instagram_url')); ?>" target="_blank" rel="noopener" aria-label="اینستاگرام"><i class="fa-brands fa-instagram"></i></a>
          <a href="mailto:<?php echo esc_attr(get_theme_mod('mz_email')); ?>" aria-label="ایمیل"><i class="fa-solid fa-envelope"></i></a>
        </div>
      </div>

      <p class="footer-disclaimer">
        <i class="fa-solid fa-triangle-exclamation"></i>
        هشدار ریسک: معامله در بازارهای مالی و فارکس با ریسک همراه است و ممکن است به از دست رفتن
        بخشی از سرمایه منجر شود. محتوای این وبسایت جنبهٔ آموزشی و مشاوره‌ای دارد و توصیهٔ
        سرمایه‌گذاری محسوب نمی‌شود. هیچ سود تضمین‌شده‌ای وعده داده نمی‌شود.
      </p>

      <div class="footer-bottom">
        <p>© <span id="year">۱۴۰۴</span> استاد محمود ظریف — تمام حقوق محفوظ است.</p>
        <a href="#top" class="back-top"><i class="fa-solid fa-arrow-up"></i> بازگشت به بالا</a>
      </div>
    </div>
  </footer>

  <?php wp_footer(); ?>
</body>
</html>
