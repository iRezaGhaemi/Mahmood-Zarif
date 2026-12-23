<?php
/**
 * Single — پست‌های وبلاگ
 */
get_header();
?>

  <main>
    <section class="section">
      <div class="container container-narrow">
        <?php while (have_posts()) : the_post(); ?>
          <header class="section-head">
            <p class="eyebrow centered"><span class="eyebrow-line"></span> <?php echo esc_html(get_the_date()); ?> <span class="eyebrow-line"></span></p>
            <h1 class="section-title"><?php the_title(); ?></h1>
          </header>
          <div class="entry-content"><?php the_content(); ?></div>
          <nav class="post-nav">
            <p><?php the_category('، '); ?></p>
          </nav>
        <?php endwhile; ?>
      </div>
    </section>
  </main>

<?php get_footer(); ?>
