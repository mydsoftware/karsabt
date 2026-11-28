<?php
/**
 * کارت مشترک نوشته برای آرشیو، جست‌وجو و بخش مقالات.
 *
 * @package Karsabt
 */
if (!defined('ABSPATH')) {
    exit;
}
$categories = get_the_category();
?>
<article <?php post_class('post-card'); ?>>
    <a class="post-card-image" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(sprintf('مطالعه %s', get_the_title())); ?>">
        <?php if (has_post_thumbnail()) : ?>
            <?php the_post_thumbnail('karsabt-card', array(
                'loading' => 'lazy',
                'decoding' => 'async',
                'sizes' => '(max-width: 760px) 100vw, (max-width: 1100px) 50vw, 33vw',
            )); ?>
        <?php else : ?>
            <div class="post-card-placeholder" aria-hidden="true">📚</div>
        <?php endif; ?>
    </a>
    <div class="post-content">
        <div class="post-card-meta">
            <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time>
            <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                <span aria-hidden="true">·</span>
                <a href="<?php echo esc_url(get_category_link($categories[0]->term_id)); ?>"><?php echo esc_html($categories[0]->name); ?></a>
            <?php endif; ?>
        </div>
        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <p><?php echo esc_html(get_the_excerpt()); ?></p>
        <a class="text-link" href="<?php the_permalink(); ?>">ادامه مطلب <span aria-hidden="true">←</span></a>
    </div>
</article>
