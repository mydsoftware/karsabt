<?php
/**
 * Template Name: جزئیات خدمت کارثبت
 * Template Post Type: page
 *
 * محتوای صفحه و بخش‌های معرفی خدمت از ویرایشگر بلوکی وردپرس مدیریت می‌شوند.
 *
 * @package Karsabt
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="main-content" class="ks-service-detail">
    <section class="ks-section">
        <div class="ks-container ks-service-detail__content">
            <article class="entry-content">
                <?php while (have_posts()) : the_post(); the_content(); endwhile; ?>
            </article>
        </div>
    </section>
</main>
<?php get_footer(); ?>
