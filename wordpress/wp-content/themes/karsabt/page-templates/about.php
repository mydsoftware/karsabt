<?php
/**
 * Template Name: صفحه درباره کارثبت
 * Template Post Type: page
 *
 * تمام محتوای صفحه از ویرایشگر بلوکی وردپرس خوانده می‌شود.
 * برای شروع سریع، الگوی «درباره کارثبت» را درج کنید.
 *
 * @package Karsabt
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="main-content" class="ks-about-page">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('ks-about-page__content'); ?>>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
