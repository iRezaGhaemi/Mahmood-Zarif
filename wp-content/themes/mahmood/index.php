<?php
/**
 * Index — فالب پیش‌فرض (محتوای وبلاگ)
 */
get_header();
?>

  <main>
    <section class="section">
      <div class="container container-narrow">
        <?php if (have_posts()) : ?>
          <?php while (have_posts()) : the_post(); ?>
            <header class="section-head">
              <h1 class="section-title"><?php the_title(); ?></h1>
            </header>
            <div class="entry-content"><?php the_content(); ?></div>
          <?php endwhile; ?>
        <?php else : ?>
          <header class="section-head">
            <h1 class="section-title">محتوایی یافت نشد</h1>
          </header>
          <p class="section-lead">محتوای موردنظر شما وجود ندارد؛ از <a href="<?php echo esc_url(home_url('/')); ?>">صفحهٔ اصلی</a> دیدن کنید.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

<?php get_footer(); ?>
