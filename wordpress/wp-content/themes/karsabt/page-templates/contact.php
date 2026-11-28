<?php
/**
 * Template Name: صفحه تماس با کارثبت
 * Template Post Type: page
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="main-content" class="ks-info-page ks-contact">
    <section class="ks-section">
        <div class="ks-container ks-info-page__body">
            <article class="entry-content">
                <?php while (have_posts()) : the_post(); the_content(); endwhile; ?>
            </article>
        </div>
    </section>
</main>
<?php get_footer(); ?>
