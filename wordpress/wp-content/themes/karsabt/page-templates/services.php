<?php
/**
 * Template Name: صفحه خدمات کارثبت
 * Template Post Type: page
 *
 * محتوای این صفحه به‌طور کامل از ویرایشگر بلوکی وردپرس خوانده می‌شود.
 * برای شروع سریع، الگوی «صفحه خدمات کارثبت» را از بخش الگوها درج کنید.
 *
 * @package Karsabt
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="main-content" class="ks-services-page">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('ks-services-page__content'); ?>>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
