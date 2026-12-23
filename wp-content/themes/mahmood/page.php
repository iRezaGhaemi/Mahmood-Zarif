<?php
/**
 * Page — صفحات ساده و صفحات دوره (محتوای استخراج‌شده از طراحی اصلی)
 *
 * صفحات دوره متا `_mz_course` دارند و محتوایشان ساختار کامل خودش را
 * (course-top و ...) دارد؛ بقیهٔ صفحات داخل کانتینر استاندارد رندر می‌شوند.
 */
get_header();

$is_course = get_post_meta(get_the_ID(), '_mz_course', true) === '1';
?>

  <main>
    <?php if (have_posts()) : ?>
      <?php while (have_posts()) : the_post(); ?>
        <?php if ($is_course) : ?>
          <?php the_content(); ?>
        <?php else : ?>
          <section class="section">
            <div class="container container-narrow">
              <header class="section-head">
                <h1 class="section-title"><?php the_title(); ?></h1>
              </header>
              <div class="entry-content"><?php the_content(); ?></div>
            </div>
          </section>
        <?php endif; ?>
      <?php endwhile; ?>
    <?php else : ?>
      <section class="section">
        <div class="container container-narrow">
          <header class="section-head">
            <h1 class="section-title">صفحه یافت نشد</h1>
          </header>
          <p class="section-lead"><a href="<?php echo esc_url(home_url('/')); ?>">بازگشت به صفحهٔ اصلی</a></p>
        </div>
      </section>
    <?php endif; ?>
  </main>

<?php get_footer(); ?>
