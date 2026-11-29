<?php
get_header();
$karsabt_elementor_location = function_exists('elementor_theme_do_location') && elementor_theme_do_location('single');
if (!$karsabt_elementor_location) :
    $karsabt_elementor_builder = get_post_meta(get_queried_object_id(), '_elementor_edit_mode', true) === 'builder';
?>
<main id="main-content" class="page-content karsabt-single">
    <div class="<?php echo $karsabt_elementor_builder ? 'elementor-page-content' : 'container'; ?>">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class('karsabt-article'); ?>>
                <?php if (!$karsabt_elementor_builder) : ?>
                    <header class="karsabt-article__header">
                        <div class="karsabt-article__eyebrow">
                            <span><?php echo esc_html(get_the_date()); ?></span>
                            <span aria-hidden="true">·</span>
                            <span><?php echo esc_html(get_the_author()); ?></span>
                            <span aria-hidden="true">·</span>
                            <span><?php echo esc_html(sprintf('%s دقیقه مطالعه', number_format_i18n(karsabt_get_reading_time(get_post_field('post_content', get_the_ID()))))); ?></span>
                        </div>
                        <h1 class="karsabt-article__title"><?php the_title(); ?></h1>
                        <?php $categories = get_the_category(); ?>
                        <?php if (!empty($categories)) : ?>
                            <nav class="karsabt-article__terms" aria-label="دسته‌بندی مقاله">
                                <?php foreach ($categories as $category) : ?>
                                    <a href="<?php echo esc_url(get_category_link($category->term_id)); ?>"><?php echo esc_html($category->name); ?></a>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>
                        <?php if (has_post_thumbnail()) : ?>
                            <figure class="karsabt-article__featured-image">
                                <?php the_post_thumbnail('large', array('loading' => 'eager', 'decoding' => 'async')); ?>
                            </figure>
                        <?php endif; ?>
                    </header>
                <?php endif; ?>

                <div class="entry-content karsabt-article__content"><?php the_content(); ?></div>
                <?php wp_link_pages(array('before' => '<nav class="karsabt-article__pages" aria-label="صفحات مقاله"><span>صفحات:</span>', 'after' => '</nav>')); ?>

                <?php if (!$karsabt_elementor_builder) : ?>
                    <?php $tags = get_the_tags(); ?>
                    <?php if (!empty($tags) && !is_wp_error($tags)) : ?>
                        <footer class="karsabt-article__footer">
                            <span>برچسب‌ها:</span>
                            <?php foreach ($tags as $tag) : ?>
                                <a href="<?php echo esc_url(get_tag_link($tag->term_id)); ?>"><?php echo esc_html($tag->name); ?></a>
                            <?php endforeach; ?>
                        </footer>
                    <?php endif; ?>
                    <nav class="karsabt-article__navigation" aria-label="مطالب قبلی و بعدی">
                        <div><?php previous_post_link('%link', '← مطلب قبلی: %title'); ?></div>
                        <div><?php next_post_link('%link', 'مطلب بعدی: %title →'); ?></div>
                    </nav>
                    <?php
                    $related_categories = wp_get_post_categories(get_the_ID());
                    $related_args = array(
                        'post_type' => 'post',
                        'post_status' => 'publish',
                        'posts_per_page' => 3,
                        'post__not_in' => array(get_the_ID()),
                        'ignore_sticky_posts' => true,
                        'no_found_rows' => true,
                    );
                    if (!empty($related_categories)) {
                        $related_args['category__in'] = $related_categories;
                    }
                    $related_query = new WP_Query($related_args);
                    ?>
                    <?php if ($related_query->have_posts()) : ?>
                        <section class="karsabt-related" aria-labelledby="karsabt-related-title">
                            <h2 id="karsabt-related-title">مطالب مرتبط</h2>
                            <div class="posts-grid">
                                <?php while ($related_query->have_posts()) : $related_query->the_post(); ?>
                                    <?php get_template_part('template-parts/post-card'); ?>
                                <?php endwhile; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                    <?php wp_reset_postdata(); ?>
                <?php endif; ?>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php endif; ?>
<?php get_footer(); ?>
