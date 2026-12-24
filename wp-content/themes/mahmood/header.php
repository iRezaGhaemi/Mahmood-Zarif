<?php
/**
 * Header — سربرگ (head + منوی اصلی)
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

  <!-- ================= Header ================= -->
  <header class="site-header" id="top">
    <div class="container header-inner">
      <a href="<?php echo esc_url(home_url('/')); ?>" class="brand">
        <img class="brand-logo" src="<?php echo esc_url(MZ_URI); ?>/assets/img/logo.png" alt="استاد محمود ظریف — استراتژیست بازارهای مالی">
      </a>

      <nav class="main-nav" aria-label="منوی اصلی">
        <ul>
          <li><a href="<?php echo esc_url(home_url('/#top')); ?>">خانه</a></li>
          <li><a href="<?php echo esc_url(home_url('/#about')); ?>">درباره من</a></li>
          <li><a href="<?php echo esc_url(home_url('/#expertise')); ?>">تخصص‌ها</a></li>
          <li><a href="<?php echo esc_url(home_url('/#courses')); ?>">دوره‌ها</a></li>
          <li><a href="<?php echo esc_url(home_url('/#faq')); ?>">سوالات</a></li>
          <li><a href="<?php echo esc_url(home_url('/#contact')); ?>">تماس</a></li>
        </ul>
      </nav>

      <a href="<?php echo esc_url(home_url('/#courses')); ?>" class="btn btn-gold header-cta"><i class="fa-solid fa-graduation-cap"></i> دوره‌های آموزشی</a>

      <button class="nav-toggle" aria-label="باز و بسته کردن منو" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>
