<?php
get_header();
?>
<main id="main-content" class="page-content karsabt-blog-archive">
    <div class="container">
        <header class="section-head">
            <h1>نتایج جست‌وجو</h1>
            <p>عبارت جست‌وجو: <strong><?php echo esc_html(get_search_query()); ?></strong></p>
        </header>
        <?php if (have_posts()) : ?>
            <div class="posts-grid" aria-label="نتایج جست‌وجو">
                <?php while (have_posts()) : the_post(); ?>
                    <?php get_template_part('template-parts/post-card'); ?>
                <?php endwhile; ?>
            </div>
            <?php the_posts_pagination(array(
                'mid_size' => 2,
                'prev_text' => 'نتایج قبلی',
                'next_text' => 'نتایج بعدی',
                'screen_reader_text' => 'صفحه‌بندی نتایج جست‌وجو',
            )); ?>
        <?php else : ?>
            <div class="karsabt-blog-empty">
                <h2>نتیجه‌ای برای این عبارت پیدا نشد.</h2>
                <p>عبارت کوتاه‌تر یا کلیدواژه دیگری را امتحان کنید.</p>
                <?php get_search_form(); ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
