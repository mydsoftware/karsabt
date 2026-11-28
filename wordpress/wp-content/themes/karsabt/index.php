<?php
get_header();
?>
<main id="main-content" class="page-content karsabt-blog-archive">
    <div class="container">
        <header class="section-head">
            <h1><?php echo esc_html(is_home() ? 'مجله و مقالات کارثبت' : 'نوشته‌ها'); ?></h1>
            <p>راهنماها و مطالب کاربردی درباره ثبت شرکت، ثبت برند و راه‌اندازی کسب‌وکار</p>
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
                <h2>هنوز مطلبی منتشر نشده است.</h2>
                <p>به‌زودی مطالب آموزشی و راهنماهای کاربردی در این بخش قرار می‌گیرند.</p>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
