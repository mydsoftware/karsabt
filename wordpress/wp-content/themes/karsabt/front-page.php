<?php
/**
 * قالب صفحه نخست.
 *
 * تمام محتوای صفحه اصلی از ویرایشگر بلوکی وردپرس خوانده می‌شود.
 * برای افزودن سکشن‌ها از بلوک‌های هسته وردپرس یا الگوی «صفحه اصلی کارثبت» استفاده کنید.
 */
get_header();
?>
<main id="main-content" class="karsabt-homepage">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('karsabt-homepage-content'); ?>>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
