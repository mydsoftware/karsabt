<?php
get_header();
if (!function_exists('elementor_theme_do_location') || !elementor_theme_do_location('archive')) :
?>
<main id="main-content" class="page-content karsabt-blog-archive">
    <div class="container">
        <header class="section-head">
            <h1><?php the_archive_title(); ?></h1>
            <?php the_archive_description('<div class="archive-description">', '</div>'); ?>
        </header>
        <?php if (have_posts()) : ?>
            <div class="posts-grid" aria-label="فهرست نوشته‌ها">
                <?php while (have_posts()) : the_post(); ?>
                    <?php get_template_part('template-parts/post-card'); ?>
                <?php endwhile; ?>
            </div>
            <?php the_posts_pagination(array(
                'mid_size' => 2,
                'prev_text' => 'مطالب جدیدتر',
                'next_text' => 'مطالب قدیمی‌تر',
                'screen_reader_text' => 'صفحه‌بندی نوشته‌ها',
            )); ?>
        <?php else : ?>
            <div class="karsabt-blog-empty">
                <h2>مطلبی در این بخش پیدا نشد.</h2>
                <p>می‌توانید دسته‌های دیگر را بررسی کنید یا به صفحه مقالات برگردید.</p>
                <a class="text-link" href="<?php echo esc_url(home_url('/')); ?>">بازگشت به صفحه اصلی</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
endif;
get_footer();
