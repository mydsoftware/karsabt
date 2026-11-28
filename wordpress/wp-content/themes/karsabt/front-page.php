<?php get_header(); ?>
<?php if (have_posts()) : the_post(); endif; ?>
<main id="main-content" class="karsabt-homepage">
<?php if (get_post_meta(get_the_ID(), '_elementor_edit_mode', true) === 'builder') : ?>
    <div class="elementor-page-content"><?php the_content(); ?></div>
<?php else : ?>
<section class="hero"><div class="container hero-grid">
<div class="hero-art" role="img" aria-label="تصویر مفهومی خدمات آنلاین کارثبت">🏛️</div>
<div class="hero-copy"><div class="eyebrow">خدمات ثبتی و اداری، ساده‌تر از همیشه</div><h1>کارثبت</h1><h2>سامانه جامع خدمات ثبتی و اداری</h2>
<p>سریع، مطمئن، حرفه‌ای | همراه شما در مسیر قانونی کسب‌وکار</p>
<div class="check-grid"><span>ثبت شرکت و تغییرات</span><span>مجوز مشاغل خانگی</span><span>ثبت برند و علامت تجاری</span><span>کافی‌نت آنلاین</span><span>جواز کسب و پروانه صنفی</span><span>خدمات اداری و اینترنتی</span></div>
<div class="hero-actions">
<a class="btn" href="#contact">ثبت سفارش آنلاین ←</a>
<a class="btn btn-outline" href="#services">مشاهده خدمات</a>
</div></div></div></section>
<section class="section" id="services" aria-labelledby="karsabt-home-services-title"><div class="container"><div class="section-head"><h2 id="karsabt-home-services-title">خدمات ما</h2><p>خدمات موردنیاز کسب‌وکار خود را آنلاین ثبت و پیگیری کنید.</p></div><div class="services-grid">
<?php
$services = array(
    array('🏢', 'ثبت شرکت و تغییرات', 'ثبت شرکت، تغییر اعضا و تغییرات قانونی'),
    array('🏅', 'ثبت برند و علامت تجاری', 'ثبت و پیگیری علامت تجاری'),
    array('🏬', 'جواز کسب و پروانه صنفی', 'راهنمایی و پیگیری مجوزهای صنفی'),
    array('🏠', 'مجوز مشاغل خانگی', 'دریافت مجوز فعالیت‌های خانگی'),
    array('🖥️', 'کافی‌نت آنلاین', 'انجام خدمات اینترنتی و سامانه‌ای'),
    array('📄', 'خدمات اداری و اینترنتی', 'انجام امور اداری و ثبت درخواست‌ها'),
);
foreach ($services as $service) :
    get_template_part('template-parts/service-card', null, array('service' => $service));
endforeach;
?>
</div></div></section>
<section class="benefits"><div class="container benefit-grid"><div class="benefit"><b>🛡️</b>امنیت اطلاعات و محرمانگی</div><div class="benefit"><b>⚡</b>پردازش سریع و بدون اتلاف وقت</div><div class="benefit"><b>🤝</b>پشتیبانی حرفه‌ای</div><div class="benefit"><b>✓</b>مشاوره پیش از سفارش</div></div></section>
<?php
$q = new WP_Query(array(
    'post_type' => 'post',
    'posts_per_page' => 3,
    'post_status' => 'publish',
    'ignore_sticky_posts' => true,
    'no_found_rows' => true,
));
if ($q->have_posts()) :
?>
<section class="section blog-section" aria-labelledby="karsabt-home-blog-title"><div class="container"><div class="section-head"><h2 id="karsabt-home-blog-title">آخرین مقالات و آموزش‌ها</h2><p>دانش کاربردی برای شروع و توسعه کسب‌وکار</p></div><div class="posts-grid">
<?php while ($q->have_posts()) : $q->the_post(); ?>
    <?php get_template_part('template-parts/post-card'); ?>
<?php endwhile; ?>
</div></div></section>
<?php
endif;
wp_reset_postdata();
?>
<section class="contact-band" id="contact"><div class="container"><div class="contact-box"><div><h2>درخواست خدمات کارثبت</h2><p>فرم زیر را تکمیل کنید تا درخواست شما در سامانه ثبت و بررسی شود.</p></div></div><?php if (shortcode_exists("karsabt_order_form")) { echo do_shortcode("[karsabt_order_form]"); } else { ?><div class="form-unavailable" role="status"><strong>فرم ثبت سفارش موقتاً در دسترس نیست.</strong><p>برای فعال‌سازی ثبت سفارش آنلاین، افزونه خدمات کارثبت باید نصب و فعال باشد.</p></div><?php } ?></div></section>
<?php endif; ?>
</main><?php get_footer(); ?>
