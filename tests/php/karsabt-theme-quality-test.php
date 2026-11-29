<?php
/**
 * آزمون‌های ایستا برای کنترل کیفیت قالب کارثبت.
 * اجرا: php tests/php/karsabt-theme-quality-test.php
 */
$root = dirname(__DIR__, 2);
$theme = $root . '/wordpress/wp-content/themes/karsabt';
$checks = array();

function karsabt_test($label, $condition) {
    global $checks;
    $checks[] = array('label' => $label, 'ok' => (bool) $condition);
}

$required = array(
    'style.css',
    'functions.php',
    'header.php',
    'footer.php',
    'front-page.php',
    'page.php',
    'single.php',
    'archive.php',
    'search.php',
    '404.php',
    'theme.json',
    'assets/js/theme.js',
    'assets/css/design-system.css',
    'page-templates/services.php',
    'page-templates/service-detail.php',
    'page-templates/landing-page.php',
    'page-templates/about.php',
    'page-templates/contact.php',
    'page-templates/pricing.php',
);
foreach ($required as $file) {
    karsabt_test('وجود فایل ' . $file, is_file($theme . '/' . $file));
}

$theme_json = json_decode((string) file_get_contents($theme . '/theme.json'), true);
karsabt_test('ساختار معتبر theme.json', is_array($theme_json) && isset($theme_json['version']));

$functions = (string) file_get_contents($theme . '/functions.php');
$readme = (string) file_get_contents($theme . '/README.txt');
$header = (string) file_get_contents($theme . '/header.php');
$footer = (string) file_get_contents($theme . '/footer.php');
$js = (string) file_get_contents($theme . '/assets/js/theme.js');
$css = (string) file_get_contents($theme . '/style.css');

karsabt_test('پاک‌سازی ورودی تنظیمات سفارشی‌ساز', strpos($functions, "'sanitize_callback' => 'sanitize_text_field'") !== false && strpos($functions, "'sanitize_callback' => 'esc_url_raw'") !== false);
$single_template = (string) file_get_contents($theme . '/single.php');
karsabt_test('قالب نوشته تکی از Elementor Theme Builder پیروی می‌کند', strpos($single_template, "elementor_theme_do_location('single')") !== false && strpos($single_template, "get_post_meta(get_queried_object_id(), '_elementor_edit_mode'") !== false);
karsabt_test('قالب نوشته تکی عنوان، نویسنده و تاریخ را نمایش می‌دهد', strpos($single_template, 'the_title();') !== false && strpos($single_template, 'get_the_author()') !== false && strpos($single_template, 'get_the_date()') !== false);
karsabt_test('زمان مطالعه مقاله از متن فارسی محاسبه می‌شود', strpos($functions, 'function karsabt_get_post_word_count') !== false && strpos($functions, 'preg_split') !== false && strpos($functions, 'function karsabt_get_reading_time') !== false);
karsabt_test('مقالات مرتبط محدود و بدون تکرار مقاله جاری هستند', strpos($single_template, "'posts_per_page' => 3") !== false && strpos($single_template, "'post__not_in' => array(get_the_ID())") !== false && strpos($single_template, 'wp_reset_postdata()') !== false);
karsabt_test('صفحه مقاله دارای پیمایش قبلی و بعدی و صفحه‌بندی محتواست', strpos($single_template, 'previous_post_link') !== false && strpos($single_template, 'next_post_link') !== false && strpos($single_template, 'wp_link_pages') !== false);
karsabt_test('داده ساختاریافته BlogPosting فقط برای نوشته منتشرشده تولید می‌شود', strpos($functions, "'@type' => 'BlogPosting'") !== false && strpos($functions, "'publish' === \$article->post_status") !== false && strpos($functions, 'karsabt_has_seo_plugin()') !== false);
karsabt_test('طراحی مقاله تکی واکنش‌گرا و دارای سبک محتوای خوانا است', strpos($css, '.karsabt-article__content') !== false && strpos($css, '.karsabt-related .posts-grid') !== false && strpos($css, '@media(max-width:760px)') !== false);

karsabt_test('وجود محافظ nonce برای ذخیره FAQ', strpos($functions, 'wp_verify_nonce') !== false);
karsabt_test('وجود کنترل سطح دسترسی برای FAQ', strpos($functions, "current_user_can('edit_page'") !== false);
karsabt_test('خروجی امن URL در سربرگ', strpos($header, 'esc_url($cta_url)') !== false);
karsabt_test('خروجی امن متن دکمه در سربرگ', strpos($header, 'esc_html($cta_label)') !== false);
karsabt_test('خروجی امن توضیحات پابرگ', strpos($footer, 'esc_html(get_theme_mod') !== false);
karsabt_test('شناسه و وضعیت دسترس‌پذیر منو', strpos($header, 'aria-controls="primary-navigation"') !== false && strpos($header, 'aria-expanded="false"') !== false);
karsabt_test('پشتیبانی Escape در منوی موبایل', strpos($js, "event.key === 'Escape'") !== false);
karsabt_test('پشتیبانی کاهش حرکت', strpos($css, 'prefers-reduced-motion: reduce') !== false);
karsabt_test('نشانگر تمرکز صفحه‌کلید', strpos($css, 'focus-visible') !== false);
karsabt_test('داده ساختاریافته Service', strpos($functions, "'@type' => 'Service'") !== false);
karsabt_test('داده ساختاریافته WebSite و WebPage', strpos($functions, "'@type' => 'WebSite'") !== false && strpos($functions, "'@type' => 'WebPage'") !== false);
karsabt_test('FAQ Schema فقط برای صفحات جزئیات خدمت', strpos($functions, "get_page_template_slug(get_queried_object_id()) !== 'page-templates/service-detail.php'") !== false);
karsabt_test('محافظت JSON-LD در برابر شکستن تگ script', strpos($functions, 'JSON_HEX_TAG') !== false && strpos($functions, 'JSON_HEX_AMP') !== false && strpos($functions, 'JSON_HEX_APOS') !== false && strpos($functions, 'JSON_HEX_QUOT') !== false);
karsabt_test('تشخیص صحیح Rank Math', strpos($functions, "class_exists('\\RankMath\\\\Helper')") !== false);
karsabt_test('نادیده‌گرفتن revision هنگام ذخیره FAQ', strpos($functions, 'wp_is_post_revision($post_id)') !== false);
karsabt_test('نمایش مسیر راهنما در برگه و نوشته', strpos($functions, "is_singular(array('page', 'post'))") !== false);
karsabt_test('مستندات تنظیمات سفارشی‌ساز', is_file($theme . '/docs/CUSTOMIZER-FA.md') && strpos($readme, 'سفارشی‌سازی') !== false);
karsabt_test('کنترل نمایش نوار تماس از سفارشی‌ساز', strpos($header, "karsabt_show_topbar") !== false);
karsabt_test('کنترل نمایش دکمه سربرگ', strpos($header, "karsabt_show_header_cta") !== false);
karsabt_test('کنترل نمایش دکمه موبایل', strpos($footer, "karsabt_show_mobile_cta") !== false);
karsabt_test('تنظیم متن حقوق پابرگ', strpos($footer, "karsabt_footer_copyright") !== false);
karsabt_test('تنظیم رنگ‌های برند با اعتبارسنجی رنگ', strpos($functions, "sanitize_hex_color") !== false && strpos($functions, "wp_add_inline_style") !== false && strpos($functions, "--ks-color-primary:") !== false && strpos($functions, "--ks-color-navy:") !== false);
karsabt_test('عدم نمایش اطلاعات تماس خالی در سربرگ', strpos($header, '$contact_location || $contact_email || $contact_phone') !== false);
karsabt_test('ساختار لوگوی سفارشی بدون پیوند تودرتو', strpos($header, 'wp_get_attachment_image($karsabt_logo_id') !== false && strpos($header, '<a class="brand brand--custom-logo"') !== false && strpos($header, 'the_custom_logo()') === false);
karsabt_test('متن جایگزین لوگوی سفارشی و محدودیت اندازه واکنش‌گرا', strpos($header, '_wp_attachment_image_alt') !== false && strpos($css, '.brand--custom-logo .custom-logo') !== false && strpos($css, 'max-width: min(190px, 52vw)') !== false);
$archive_template = (string) file_get_contents($theme . '/archive.php');
$index_template = (string) file_get_contents($theme . '/index.php');
$search_template = (string) file_get_contents($theme . '/search.php');
$post_card_template = (string) file_get_contents($theme . '/template-parts/post-card.php');
karsabt_test('آرشیو نوشته‌ها از محل نمایش Elementor پشتیبانی می‌کند', strpos($archive_template, "elementor_theme_do_location('archive')") !== false);
karsabt_test('آرشیو و صفحه وبلاگ از کارت مشترک نوشته استفاده می‌کنند', strpos($archive_template, "get_template_part('template-parts/post-card')") !== false && strpos($index_template, "get_template_part('template-parts/post-card')") !== false);
karsabt_test('نتایج جست‌وجو از کارت مشترک نوشته استفاده می‌کنند', strpos($search_template, "get_template_part('template-parts/post-card')") !== false);
karsabt_test('کارت نوشته تاریخ و دسته‌بندی را با خروجی امن نمایش می‌دهد', strpos($post_card_template, 'get_the_date(DATE_W3C)') !== false && strpos($post_card_template, 'get_category_link') !== false && strpos($post_card_template, 'esc_html($categories[0]->name)') !== false);
karsabt_test('کارت نوشته تصویر شاخص و جایگزین بدون تصویر دارد', strpos($post_card_template, 'the_post_thumbnail') !== false && strpos($post_card_template, 'post-card-placeholder') !== false);
karsabt_test('صفحه وبلاگ و آرشیو صفحه‌بندی قابل دسترس دارند', strpos($archive_template, 'the_posts_pagination') !== false && strpos($index_template, 'the_posts_pagination') !== false && strpos($search_template, 'the_posts_pagination') !== false);
karsabt_test('استایل آرشیو مقالات در موبایل تک‌ستونه می‌شود', strpos($css, '.karsabt-blog-archive .posts-grid') !== false && strpos($css, '@media (max-width: 600px)') !== false);
$homepage = (string) file_get_contents($theme . '/front-page.php');
karsabt_test('قالب صفحه اصلی محتوای برگه را از ویرایشگر وردپرس نمایش می‌دهد', strpos($homepage, 'the_content()') !== false && strpos($homepage, 'have_posts()') !== false);
karsabt_test('عدم قراردادن متن و سکشن ثابت در قالب صفحه اصلی', strpos($homepage, 'ثبت شرکت و تغییرات') === false && strpos($homepage, 'hero-copy') === false && strpos($homepage, 'new WP_Query') === false);
karsabt_test('قالب صفحه اصلی فقط نقش پوسته نمایش محتوای ویرایشگر را دارد', strpos($homepage, 'get_header()') !== false && strpos($homepage, 'get_footer()') !== false && strpos($homepage, 'the_content()') !== false);
$homepage_pattern_path = $theme . '/patterns/homepage.php';
$homepage_pattern = is_file($homepage_pattern_path) ? (string) file_get_contents($homepage_pattern_path) : '';
karsabt_test('وجود الگوی آماده صفحه اصلی برای ویرایشگر بلوکی', is_file($homepage_pattern_path) && strpos($homepage_pattern, 'Slug: karsabt/homepage') !== false);
karsabt_test('الگوی صفحه اصلی با بلوک‌های استاندارد وردپرس ساخته شده است', strpos($homepage_pattern, '<!-- wp:heading') !== false && strpos($homepage_pattern, '<!-- wp:columns') !== false && strpos($homepage_pattern, '<!-- wp:buttons') !== false);
karsabt_test('فرم سفارش در الگوی صفحه اصلی از شورت‌کد افزونه استفاده می‌کند', strpos($homepage_pattern, '[karsabt_order_form]') !== false);
karsabt_test('الگوی صفحه اصلی تصویر خالی و نامعتبر ندارد', strpos($homepage_pattern, 'src=""') === false);
karsabt_test('عدم درج موقعیت جغرافیایی ثابت و غیرقابل تنظیم در تصویر معرفی', strpos($css, '.hero-art:after { content: "خدمات آنلاین کسب‌وکار"; }') !== false);

// کنترل‌های امنیتی مشترک قالب و افزونه Karsabt Core.
$core_path = $root . '/wordpress/wp-content/plugins/karsabt-core/karsabt-core.php';
$docs_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-documents.php';
$otp_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-otp.php';
$customers_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/admin-customers.php';
$core = is_file($core_path) ? (string) file_get_contents($core_path) : '';
$docs = is_file($docs_path) ? (string) file_get_contents($docs_path) : '';
$otp = is_file($otp_path) ? (string) file_get_contents($otp_path) : '';
$customers_admin = is_file($customers_path) ? (string) file_get_contents($customers_path) : '';

karsabt_test('وجود افزونه مستقل Karsabt Core', is_file($root . '/wordpress/wp-content/plugins/karsabt-core/karsabt-core.php'));
karsabt_test('محدودسازی ارسال سفارش عمومی', strpos($core, 'function karsabt_core_order_rate_limited()') !== false && strpos($core, 'if (karsabt_core_order_rate_limited())') !== false);
karsabt_test('عدم افشای وجود حساب در درخواست OTP', strpos($core, 'حسابی با این شماره پیدا نشد') === false && strpos($core, 'با این شماره قبلاً حساب ساخته شده است. از بخش ورود استفاده کنید') === false && strpos($core, 'درخواست ارسال کد ثبت شد') === false);
karsabt_test('پاسخ یکسان برای خطاهای تأیید OTP', strpos($core, 'کد تأیید معتبر نیست یا منقضی شده است. دوباره درخواست کد بدهید.') !== false);
karsabt_test('محدودسازی ارسال OTP بر اساس IP', strpos($otp, "ip_rate_limited('send'") !== false);
karsabt_test('محدودسازی بررسی OTP بر اساس IP', strpos($otp, "ip_rate_limited('verify'") !== false);
karsabt_test('محدودیت OTP برای هر شماره حفظ شده است', strpos($otp, 'MAX_SENDS_PER_HOUR = 5') !== false && strpos($otp, 'MAX_VERIFY_ATTEMPTS = 5') !== false);
karsabt_test('ورود OTP فقط برای حساب مشتری عادی', strpos($core, 'function karsabt_core_is_customer_account') !== false && strpos($core, '!karsabt_core_is_customer_account($mobile_user)') !== false && strpos($core, '!karsabt_core_is_customer_account($user)') !== false);
karsabt_test('نشست OTP بدون ماندگاری خودکار ایجاد می‌شود', strpos($core, 'wp_set_auth_cookie($user->ID, false, is_ssl())') !== false && strpos($core, 'wp_set_auth_cookie($user_id, false, is_ssl())') !== false);
karsabt_test('تغییر شماره مشتری در تراکنش دیتابیس', strpos($core, 'function karsabt_core_update_customer_mobile') !== false && strpos($core, 'START TRANSACTION') !== false && strpos($core, 'FOR UPDATE') !== false && strpos($core, 'COMMIT') !== false && strpos($core, 'ROLLBACK') !== false);
karsabt_test('تغییر شماره از پنل CRM از تابع همگام‌سازی ایندکس عبور می‌کند', strpos($customers_admin, 'karsabt_core_update_customer_mobile($mobile, $user_id)') !== false);
karsabt_test('تغییر شماره موبایل تأیید قبلی را لغو می‌کند', strpos($core, "'_karsabt_mobile_verified', '0'") !== false && strpos($core, "'verified' => 0") !== false);
karsabt_test('خطای ذخیره شمارنده IP باعث عبور OTP نمی‌شود', strpos($otp, 'return false === set_transient($key, $count + 1, $ttl)') !== false);
karsabt_test('خطای ذخیره کد OTP به‌صورت بسته رد می‌شود', strpos($otp, 'otp_storage_failed') !== false && strpos($otp, 'set_transient($code_key, $payload, self::CODE_TTL)') !== false);
karsabt_test('خطای ذخیره تلاش ناموفق OTP باعث حذف کد می‌شود', strpos($otp, 'delete_transient($transient_key)') !== false && strpos($otp, 'ثبت تلاش تأیید انجام نشد') !== false);
karsabt_test('دریافت مدارک فقط از مسیر کاربران واردشده', strpos($docs, "add_action('admin_post_nopriv_karsabt_document_download'") === false && strpos($docs, "add_action('admin_post_karsabt_document_download'") !== false);
karsabt_test('کنترل مالکیت مشتری برای بارگذاری مدارک', strpos($docs, 'get_post_meta($order_id, \'_karsabt_customer_user_id\', true) !== get_current_user_id()') !== false);
karsabt_test('ذخیره مدارک خارج از web root', strpos($docs, 'KARSABT_PRIVATE_UPLOAD_DIR') !== false && strpos($docs, 'realpath(ABSPATH)') !== false);
karsabt_test('رد مسیر داخل web root پیش از ساخت پوشه مدارک', strpos($docs, '$candidate === $real_root') !== false && strpos($docs, '$candidate . \'/\', $real_root . \'/\'') !== false && strpos($docs, '$candidate === $real_root') < strpos($docs, 'wp_mkdir_p($dir)'));
karsabt_test('اعتبارسنجی امضای PDF و ساختار واقعی تصویرها', strpos($docs, 'function karsabt_docs_validate_file_content') !== false && strpos($docs, "'%PDF-' === $signature") !== false && strpos($docs, 'getimagesize($path)') !== false);
karsabt_test('محدودیت ابعاد و تعداد پیکسل تصویرهای ارسالی', strpos($docs, '$width > 12000') !== false && strpos($docs, '($width * $height) > 40000000') !== false);
karsabt_test('مسیر بارگذاری فقط پس از اعتبارسنجی محتوای واقعی فایل ادامه می‌یابد', strpos($docs, '$mime = karsabt_docs_validate_file_content($file[\'tmp_name\'])') !== false);
karsabt_test('محدودیت نوع و اندازه مدارک', strpos($docs, 'FILEINFO_MIME_TYPE') !== false && strpos($docs, '5 * 1024 * 1024') !== false);
karsabt_test('قفل دیتابیس برای تغییرات هم‌زمان مدارک', strpos($docs, 'SELECT GET_LOCK') !== false && strpos($docs, 'SELECT RELEASE_LOCK') !== false);
karsabt_test('بارگذاری و بررسی مدیریتی مدارک از قفل پرونده استفاده می‌کنند', substr_count($docs, 'karsabt_docs_lock($order_id)') >= 2);
karsabt_test('قفل مدارک پس از پایان عملیات آزاد می‌شود', substr_count($docs, 'karsabt_docs_unlock($lock_name)') >= 3);
karsabt_test('محدودیت ۲۰ مدرک داخل ناحیه قفل بررسی می‌شود', strpos($docs, '$lock_name = karsabt_docs_lock($order_id)') < strpos($docs, 'if (count($docs) >= 20)'));
karsabt_test('کنترل مجوز اختصاصی پرونده کارشناس', strpos($core, "add_filter('map_meta_cap', 'karsabt_core_staff_order_caps'") !== false && strpos($core, "return array('do_not_allow')") !== false);
karsabt_test('محدودیت ویرایش کارشناس به پرونده تخصیص‌یافته', strpos($core, 'if ($assigned &&') !== false && strpos($core, "'edit_karsabt_orders'") !== false);
karsabt_test('عدم اجازه حذف پرونده توسط کارشناس', strpos($core, "delete_karsabt_order' ===") !== false && strpos($core, "array('do_not_allow')") !== false);
karsabt_test('جلوگیری از ساخت پرونده توسط نقش کارشناس', strpos($core, "'create_posts'           => 'do_not_allow'") !== false);
karsabt_test('شناسه ورود قطعی و یکتا بر اساس موبایل', strpos($core, "krs_") !== false && strpos($core, "sha256") !== false && strpos($core, "user_login") !== false);
karsabt_test('ثبت‌نام فقط با نقش مشتری عادی', strpos($core, "'role' => 'subscriber'") !== false);
$customer_order_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-customer-order.php';
$messages_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-messages.php';
$finance_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/admin-finance.php';
$audit_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-audit.php';
$customer_order = is_file($customer_order_path) ? (string) file_get_contents($customer_order_path) : '';
$messages = is_file($messages_path) ? (string) file_get_contents($messages_path) : '';
$finance = is_file($finance_path) ? (string) file_get_contents($finance_path) : '';
$audit = is_file($audit_path) ? (string) file_get_contents($audit_path) : '';

karsabt_test('جلوگیری از مشاهده پرونده مشتری دیگر', strpos($customer_order, '_karsabt_customer_user_id') !== false && strpos($customer_order, '!== $user_id') !== false);
karsabt_test('جلوگیری از ارسال پیام به پرونده مشتری دیگر', strpos($messages, '!== get_current_user_id()') !== false);
karsabt_test('محدودیت اتمیک نرخ ارسال پیام مشتری', strpos($messages, 'karsabt_msg_rate_') !== false && strpos($messages, 'karsabt_core_rate_limit_hit($rate_key, 20, HOUR_IN_SECONDS)') !== false);
karsabt_test('محدودیت اتمیک نرخ بارگذاری مدارک', strpos($docs, 'karsabt_docs_up_') !== false && strpos($docs, 'karsabt_core_rate_limit_hit($rate_key, 10, HOUR_IN_SECONDS)') !== false);
karsabt_test('دسترسی کارشناس فقط به مدارک پرونده تخصیص‌یافته', strpos($docs, 'function karsabt_docs_user_can_access_order') !== false && strpos($docs, 'user_can($user_id, \'edit_post\', $order_id)') !== false);
karsabt_test('بررسی و تأیید مدارک محدود به مدیر کل', strpos($docs, 'if (!$can_review) { wp_die(\'فقط مدیر کل اجازه بررسی و تأیید مدارک را دارد.') !== false);
karsabt_test('محدودیت تعداد پیام هر پرونده', strpos($messages, 'count($messages) >= 200') !== false);
karsabt_test('قفل دیتابیس برای جلوگیری از بازنویسی پیام‌های هم‌زمان', strpos($messages, 'SELECT GET_LOCK') !== false && strpos($messages, 'SELECT RELEASE_LOCK') !== false);
karsabt_test('هر دو مسیر ارسال مشتری و مدیر از قفل گفت‌وگو استفاده می‌کنند', substr_count($messages, 'karsabt_messages_lock($order_id)') >= 2);
karsabt_test('قفل گفت‌وگو پس از ذخیره پیام آزاد می‌شود', substr_count($messages, 'karsabt_messages_unlock($lock_name)') >= 2);
karsabt_test('پنل پیام‌های مدیریتی فقط برای مدیر', strpos($messages, "current_user_can('manage_karsabt_messages')") !== false);
karsabt_test('امور مالی فقط برای مدیر قابل دسترسی است', substr_count($finance, "current_user_can('manage_karsabt_finance')") >= 3);
karsabt_test('ممانعت از پرداخت بیشتر از مانده فاکتور', strpos($finance, '$amount > ($total - $paid)') !== false);
karsabt_test('قفل تراکنشی ثبت پرداخت هم‌زمان', strpos($finance, "FOR UPDATE") !== false && strpos($finance, "START TRANSACTION") !== false && strpos($finance, "COMMIT") !== false && strpos($finance, "ROLLBACK") !== false);
karsabt_test('جدول پرداخت‌ها با موتور تراکنشی InnoDB ساخته می‌شود', strpos($finance, 'ENGINE=InnoDB') !== false);
karsabt_test('بازخوانی مبلغ فاکتور پس از قفل تراکنشی', strpos($finance, '_karsabt_invoice_amount') !== false && strpos($finance, '$fresh_paid = karsabt_finance_invoice_paid($invoice_id)') !== false);
karsabt_test('نمایش فاکتور فقط به مالک حساب', strpos($finance, '_karsabt_invoice_customer_user_id') !== false && strpos($finance, '!== $user_id') !== false);
karsabt_test('جلوگیری از تغییر وضعیت مختومه توسط کارشناس در لایه متا', strpos($core, 'if (\'rejected\' === $meta_value && !current_user_can(\'manage_options\'))') !== false);
karsabt_test('جلوگیری از مختومه‌کردن پرونده از فرم ویرایش توسط کارشناس', strpos($core, '(\'rejected\' !== $status || current_user_can(\'manage_options\'))') !== false);
karsabt_test('یادداشت داخلی فقط برای مدیر کل نمایش داده می‌شود', strpos($core, '$can_manage_notes = current_user_can(\'manage_options\')') !== false && strpos($core, 'if ($can_manage_notes) :') !== false);
karsabt_test('ثبت یادداشت داخلی فقط با مجوز مدیر کل', strpos($core, 'current_user_can(\'manage_options\') && isset($_POST[\'karsabt_internal_note\'])') !== false);
karsabt_test('وضعیت پرونده بدون فیلد ارسالی ناخواسته بازنویسی نمی‌شود', strpos($core, '$status = $old_status;') !== false && strpos($core, 'if (isset($_POST[\'karsabt_order_status\']))') !== false);
karsabt_test('REST API عمومی برای نوع محتوای پرونده غیرفعال است', strpos($core, "'show_in_rest'        => false") !== false);
karsabt_test('ماژول ممیزی در هسته وردپرس بارگذاری می‌شود', strpos($core, "class-karsabt-audit.php") !== false && strpos($audit, 'function karsabt_audit_log') !== false);
karsabt_test('جدول ممیزی با کلیدهای جست‌وجو و InnoDB ساخته می‌شود', strpos($audit, 'karsabt_audit_log') !== false && strpos($audit, 'KEY created_at') !== false && strpos($audit, 'dbDelta($sql)') !== false);
karsabt_test('ثبت رویداد ممیزی فقط از فهرست رویدادهای مجاز انجام می‌شود', strpos($audit, 'in_array($event, $allowed, true)') !== false);
karsabt_test('گزارش ممیزی فقط برای مدیر کل قابل مشاهده است', strpos($audit, "add_submenu_page(") !== false && strpos($audit, "'manage_options'") !== false && strpos($audit, "current_user_can('manage_options')") !== false);
karsabt_test('ممیزی از ذخیره IP خام خودداری و آن را HMAC می‌کند', strpos($audit, "hash_hmac('sha256', \$ip, wp_salt('auth'))") !== false && strpos($audit, "'ip_hash'=>\$ip_hash") !== false);
karsabt_test('ممیزی محتوای پیام، مدارک و یادداشت مشتری را ذخیره نمی‌کند', strpos($audit, "'detail'=>sanitize_text_field(\$detail)") !== false && strpos($audit, "message_body") === false && strpos($audit, "customer_phone") === false);
karsabt_test('سیاست نگهداری لاگ قابل تنظیم و محدود به بازه امن است', strpos($audit, 'KARSABT_AUDIT_RETENTION_DAYS') !== false && strpos($audit, 'max(30, min(3650') !== false && strpos($audit, 'karsabt_audit_daily_cleanup') !== false);
karsabt_test('تغییرات وضعیت، مرحله و مسئول پرونده ثبت ممیزی می‌شوند', strpos($audit, 'added_post_meta') !== false && strpos($audit, 'updated_post_meta') !== false && strpos($audit, '_karsabt_order_status') !== false && strpos($audit, '_karsabt_assigned_user_id') !== false);
karsabt_test('حذف پرونده و حساب کاربری در ممیزی ثبت می‌شود', strpos($audit, 'before_delete_post') !== false && strpos($audit, "add_action('delete_user'") !== false);
karsabt_test('حذف حساب دارای پرونده یا فاکتور از پنل وردپرس مسدود می‌شود', strpos($audit, 'function karsabt_audit_protect_customer_history') !== false && strpos($audit, "return array('do_not_allow')") !== false && strpos($audit, '_karsabt_customer_user_id') !== false && strpos($audit, '_karsabt_invoice_customer_user_id') !== false);
karsabt_test('پس از حذف مجاز حساب، شاخص موبایل یتیم باقی نمی‌ماند', strpos($audit, 'karsabt_core_mobile_index_table()') !== false && strpos($audit, "'user_id'=>absint(\$user_id)") !== false);
karsabt_test('بارگذاری، دریافت و بررسی مدارک در ممیزی ثبت می‌شوند', strpos($docs, "karsabt_audit_log('document_uploaded'") !== false && strpos($docs, "karsabt_audit_log('document_downloaded'") !== false && strpos($docs, "karsabt_audit_log('document_reviewed'") !== false);
karsabt_test('ثبت پرداخت و تغییر شماره مشتری در ممیزی ثبت می‌شوند', strpos($finance, "karsabt_audit_log('payment_created'") !== false && strpos($core, "karsabt_audit_log('mobile_changed'") !== false);




karsabt_test('الگوی صفحه فرود تک‌صفحه‌ای', is_file($theme . '/page-templates/landing-page.php') && strpos((string) file_get_contents($theme . '/page-templates/landing-page.php'), 'ks-onepage') !== false);
karsabt_test('ارتباط مستقیم بدون فرم اینترنتی در صفحه فرود', is_file($theme . '/page-templates/landing-page.php') && strpos((string) file_get_contents($theme . '/page-templates/landing-page.php'), 'بدون فرم اینترنتی') !== false);
karsabt_test('تعریف قالب صفحه فرود در سربرگ فایل', is_file($theme . '/page-templates/landing-page.php') && strpos((string) file_get_contents($theme . '/page-templates/landing-page.php'), 'Template Name:') !== false);


karsabt_test('قالب درباره ما', is_file($theme . '/page-templates/about.php'));
karsabt_test('قالب تماس با ما از محتوای قابل ویرایش وردپرس استفاده می‌کند', is_file($theme . '/page-templates/contact.php') && strpos((string) file_get_contents($theme . '/page-templates/contact.php'), 'the_content()') !== false);
karsabt_test('قالب تعرفه تمام محتوای برگه را از ویرایشگر وردپرس می‌خواند', is_file($theme . '/page-templates/pricing.php') && strpos((string) file_get_contents($theme . '/page-templates/pricing.php'), 'the_content()') !== false && strpos((string) file_get_contents($theme . '/page-templates/pricing.php'), 'have_posts()') !== false);


$landing = (string) file_get_contents($theme . '/page-templates/landing-page.php');
$about = (string) file_get_contents($theme . '/page-templates/about.php');
$about_pattern_path = $theme . '/patterns/about.php';
$about_pattern = is_file($about_pattern_path) ? (string) file_get_contents($about_pattern_path) : '';
karsabt_test('قالب درباره ما محتوای برگه را از ویرایشگر وردپرس می‌خواند', strpos($about, 'the_content()') !== false && strpos($about, 'have_posts()') !== false);
karsabt_test('قالب درباره ما فاقد سکشن‌ها و کارت‌های ثابت PHP است', strpos($about, 'ks-info-page__trust') === false && strpos($about, 'شفافیت در مسیر انجام خدمات') === false);
karsabt_test('الگوی آماده درباره کارثبت وجود دارد', is_file($about_pattern_path) && strpos($about_pattern, 'Slug: karsabt/about') !== false);
karsabt_test('الگوی درباره ما با بلوک‌های استاندارد وردپرس ساخته شده است', strpos($about_pattern, '<!-- wp:columns') !== false && strpos($about_pattern, '<!-- wp:heading') !== false);
karsabt_test('الگوی درباره ما تصویر با آدرس خالی ندارد', strpos($about_pattern, 'src=""') === false);
karsabt_test('فرم سفارش در الگوی درباره ما از شورت‌کد افزونه استفاده می‌کند', strpos($about_pattern, '[karsabt_order_form]') !== false);

$contact = (string) file_get_contents($theme . '/page-templates/contact.php');
$pricing = (string) file_get_contents($theme . '/page-templates/pricing.php');
$pricing_pattern_path = $theme . '/patterns/pricing.php';
$pricing_pattern = is_file($pricing_pattern_path) ? (string) file_get_contents($pricing_pattern_path) : '';
karsabt_test('قالب تعرفه فاقد فهرست قیمت و کارت‌های ثابت PHP است', strpos($pricing, '$services = array(') === false && strpos($pricing, 'foreach ($services') === false);
karsabt_test('الگوی آماده تعرفه خدمات برای Gutenberg وجود دارد', is_file($pricing_pattern_path) && strpos($pricing_pattern, 'Slug: karsabt/pricing') !== false);
karsabt_test('الگوی تعرفه از بلوک‌های استاندارد وردپرس استفاده می‌کند', strpos($pricing_pattern, '<!-- wp:columns') !== false && strpos($pricing_pattern, '<!-- wp:heading') !== false && strpos($pricing_pattern, '<!-- wp:buttons') !== false);
karsabt_test('لینک‌های استعلام تعرفه از کلیدهای استاندارد فرم استفاده می‌کنند', strpos($pricing_pattern, 'service=company') !== false && strpos($pricing_pattern, 'service=trademark') !== false && strpos($pricing_pattern, 'service=home_business') !== false && strpos($pricing_pattern, 'service=business') !== false && strpos($pricing_pattern, 'service=other') !== false);
karsabt_test('فرم سفارش در الگوی تعرفه با شورت‌کد افزونه نمایش داده می‌شود', strpos($pricing_pattern, '[karsabt_order_form]') !== false);

$package_workflow = (string) file_get_contents($root . '/.github/workflows/package-theme.yml');
$services_template = (string) file_get_contents($theme . '/page-templates/services.php');
$detail_template = (string) file_get_contents($theme . '/page-templates/service-detail.php');
$theme_js = (string) file_get_contents($theme . '/assets/js/theme.js');

karsabt_test('عنوان صفحه فرود از عنوان برگه وردپرس خوانده می‌شود', strpos($landing, 'get_the_title($ks_post_id)') !== false);
karsabt_test('توضیح صفحه فرود از خلاصه قابل ویرایش وردپرس استفاده می‌کند', strpos($landing, 'get_the_excerpt($ks_post_id)') !== false);
karsabt_test('FAQ صفحه فرود با خروجی امن', strpos($landing, 'esc_html($ks_faq[\'question\'])') !== false && strpos($landing, 'wpautop(esc_html($ks_faq[\'answer\']))') !== false);
karsabt_test('صفحه درباره شامل محتوای ویرایش‌پذیر است', strpos($about, 'the_content()') !== false);
karsabt_test('لینک تلفن در شورت‌کد اطلاعات تماس امن‌سازی شده', strpos($functions, "'tel:' . \$phone_link") !== false && strpos($functions, 'esc_html($phone)') !== false);
karsabt_test('صفحه تعرفه از پارامترهای نامعتبر و قیمت‌های ثابت PHP استفاده نمی‌کند', strpos($pricing, 'add_query_arg') === false && strpos($pricing, '$services = array(') === false);
karsabt_test('بسته‌سازی قالب بدون پوشه گیت و تست', strpos($package_workflow, 'karsabt/.git/*') !== false && strpos($package_workflow, 'karsabt/tests/*') !== false);

karsabt_test('الگوی خدمات از کلیدهای معتبر فرم سفارش استفاده می‌کند', strpos((string) file_get_contents($theme . '/patterns/services.php'), 'service=company') !== false && strpos((string) file_get_contents($theme . '/patterns/services.php'), 'service=trademark') !== false && strpos((string) file_get_contents($theme . '/patterns/services.php'), 'service=business') !== false);
karsabt_test('پیش‌انتخاب خدمت از پارامتر URL', strpos($theme_js, 'URLSearchParams(window.location.search)') !== false && strpos($theme_js, 'serviceSelect.value = serviceParam') !== false);
karsabt_test('شورت‌کد صفحه جزئیات خدمت کلید استاندارد فرم را حفظ می‌کند', strpos($functions, "add_shortcode('karsabt_service_request'") !== false && strpos($functions, "'ثبت شرکت' => 'company'") !== false && strpos($functions, "add_query_arg('service', " . '$service_key') !== false);
karsabt_test('پیوندهای کارت خدمات در الگوی بلوکی قابل ویرایش هستند', strpos((string) file_get_contents($theme . '/patterns/services.php'), 'wp:button') !== false && strpos((string) file_get_contents($theme . '/patterns/services.php'), 'ثبت درخواست') !== false);


$crm_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/class-karsabt-crm.php';
$crm = is_file($crm_path) ? (string) file_get_contents($crm_path) : '';
$customer_admin = is_file($customers_path) ? (string) file_get_contents($customers_path) : '';
karsabt_test('ماژول CRM وردپرس به پنل مشتریان متصل است', is_file($crm_path) && strpos($customer_admin, "class-karsabt-crm.php") !== false);
karsabt_test('جدول فعالیت CRM با کلیدهای مشتری و زمان پیگیری ساخته می‌شود', strpos($crm, 'karsabt_customer_activities') !== false && strpos($crm, 'KEY customer_id') !== false && strpos($crm, 'KEY due_at') !== false && strpos($crm, 'dbDelta($sql)') !== false);
karsabt_test('ثبت فعالیت CRM فقط برای مدیر و با nonce انجام می‌شود', strpos($crm, "current_user_can('manage_options')") !== false && strpos($crm, "check_admin_referer('karsabt_crm_add_activity')") !== false);
karsabt_test('فعالیت فقط به حساب مشتری معتبر subscriber متصل می‌شود', strpos($crm, "in_array('subscriber', (array) \$customer->roles, true)") !== false && strpos($crm, 'karsabt_crm_valid_customer($customer_id)') !== false);
karsabt_test('انواع فعالیت و نتایج تماس با فهرست مجاز محدود شده‌اند', strpos($crm, "array('call', 'note', 'followup')") !== false && strpos($crm, "in_array(\$outcome, \$outcomes, true)") !== false);
karsabt_test('برای پیگیری زمان‌دار تعیین زمان یادآوری الزامی است', strpos($crm, "'followup' === \$type && null === \$due_at") !== false && strpos($crm, "type=\"datetime-local\"") !== false);
karsabt_test('زمان یادآوری در UTC ذخیره و در منطقه زمانی وردپرس نمایش داده می‌شود', strpos($crm, "new DateTimeZone('UTC')") !== false && strpos($crm, 'get_date_from_gmt') !== false);
karsabt_test('بستن پیگیری فقط برای فعالیت باز مجاز است', strpos($crm, "'completed_at' => null") !== false && strpos($crm, "'activity_type' => 'followup'") !== false);
karsabt_test('شرح فعالیت با پاک‌سازی ورودی و محدودیت طول ذخیره می‌شود', strpos($crm, 'sanitize_textarea_field') !== false && strpos($crm, 'strlen($details) > 4000') !== false);


$finance_admin = (string) file_get_contents($root . '/wordpress/wp-content/plugins/karsabt-core/includes/admin-finance.php');
karsabt_test('خلاصه مالی CRM از حساب مشتری معتبر استخراج می‌شود', strpos($crm, 'function karsabt_crm_customer_financial_summary') !== false && strpos($crm, 'karsabt_crm_valid_customer($customer_id)') !== false);
karsabt_test('فاکتورهای خصوصی فقط با شناسه حساب مشتری فیلتر می‌شوند', strpos($crm, "'post_type' => 'karsabt_invoice'") !== false && strpos($crm, "'_karsabt_invoice_customer_user_id'") !== false && strpos($crm, "'post_status' => 'private'") !== false);
karsabt_test('پرداخت‌های CRM با تجمیع گروهی از جدول پرداخت‌های مالی خوانده می‌شوند', strpos($crm, 'GROUP BY invoice_id') !== false && strpos($crm, 'karsabt_finance_table()') !== false);
karsabt_test('مانده بدهی از اختلاف مبلغ فاکتور و پرداخت محاسبه می‌شود', strpos($crm, '$remaining = max(0, $total - $paid)') !== false && strpos($crm, "'remaining_total'") !== false);
karsabt_test('پروفایل مشتری خلاصه مالی و تاریخچه فاکتور را نمایش می‌دهد', strpos($customer_admin, 'خلاصه مالی مشتری') !== false && strpos($customer_admin, 'سوابق فاکتورها و پرداخت‌ها') !== false);
karsabt_test('مبالغ مالی CRM با واحد ریال و تابع مالی اصلی نمایش داده می‌شوند', strpos($customer_admin, 'karsabt_finance_money(') !== false && strpos($finance_admin, "return number_format_i18n((int) \$amount) . ' ریال'") !== false);


$sales_dashboard_path = $root . '/wordpress/wp-content/plugins/karsabt-core/includes/admin-sales-dashboard.php';
$sales_dashboard = is_file($sales_dashboard_path) ? (string) file_get_contents($sales_dashboard_path) : '';
karsabt_test('داشبورد فروش در افزونه وردپرس وجود دارد و بارگذاری می‌شود', is_file($sales_dashboard_path) && strpos($core, "admin-sales-dashboard.php") !== false);
karsabt_test('دسترسی داشبورد عملکرد فروش فقط برای مدیر کل است', strpos($sales_dashboard, "'manage_options'") !== false && strpos($sales_dashboard, "if (!current_user_can('manage_options'))") !== false);
karsabt_test('گزارش فروش بازه زمانی را اعتبارسنجی می‌کند', strpos($sales_dashboard, 'function karsabt_sales_dashboard_metrics') !== false && strpos($sales_dashboard, 'preg_match($valid_date') !== false && strpos($sales_dashboard, '$start_utc >= $end_utc') !== false);
karsabt_test('قیف فروش از داده واقعی مشتری، سفارش و فاکتور محاسبه می‌شود', strpos($sales_dashboard, 'user_registered') !== false && strpos($sales_dashboard, "'karsabt_order'") !== false && strpos($sales_dashboard, "'karsabt_invoice'") !== false);
karsabt_test('مبلغ وصولی از جدول پرداخت‌های واقعی مالی خوانده می‌شود', strpos($sales_dashboard, 'karsabt_finance_table()') !== false && strpos($sales_dashboard, 'SUM(amount)') !== false && strpos($sales_dashboard, 'created_at >= %s') !== false);
karsabt_test('عملکرد کارشناسان از فعالیت‌های CRM و مسئولیت جاری پرونده تفکیک می‌شود', strpos($sales_dashboard, 'GROUP BY created_by') !== false && strpos($sales_dashboard, '_karsabt_assigned_user_id') !== false);
karsabt_test('داشبورد فروش نرخ تبدیل غیرهم‌گروهی و گمراه‌کننده نمایش نمی‌دهد', strpos($sales_dashboard, 'نرخ تبدیل مشتری به سفارش به‌صورت هم‌گروهی محاسبه نشده') !== false);

karsabt_test('فیلتر تاریخ داشبورد فروش از ورودی GET امن و با سقف سه‌ساله استفاده می‌کند', strpos($sales_dashboard, "sanitize_text_field(wp_unslash(\$_GET['sales_start']))") !== false && strpos($sales_dashboard, "sanitize_text_field(wp_unslash(\$_GET['sales_end']))") !== false && strpos($sales_dashboard, '->days > 1095') !== false);
karsabt_test('بازه تاریخ محلی به محدوده UTC نیمه‌باز تبدیل می‌شود', strpos($sales_dashboard, "new DateTimeZone('UTC')") !== false && strpos($sales_dashboard, "\$local_last->modify('+1 day')") !== false);
karsabt_test('نمودار روند فروش از تجمیع ماهانه فاکتورها و پرداخت‌های واقعی ساخته می‌شود', strpos($sales_dashboard, 'function karsabt_sales_dashboard_trend') !== false && strpos($sales_dashboard, 'DATE_FORMAT(p.post_date_gmt') !== false && strpos($sales_dashboard, 'DATE_FORMAT(created_at') !== false);
karsabt_test('نمودار فروش سقف مقیاس را از داده‌ها محاسبه و مقادیر را امن در عرض نوار قرار می‌دهد', strpos($sales_dashboard, '$trend_max = 1') !== false && strpos($sales_dashboard, "esc_attr((string) \$invoice_width)") !== false && strpos($sales_dashboard, "esc_attr((string) \$received_width)") !== false);
karsabt_test('مقایسه فروش با بازه قبلی هم‌طول انجام می‌شود', strpos($sales_dashboard, 'karsabt_sales_dashboard_change_percent') !== false && strpos($sales_dashboard, '$previous_metrics = karsabt_sales_dashboard_metrics') !== false && strpos($sales_dashboard, 'مقایسه با بازه زمانی قبل') !== false);
karsabt_test('درصد تغییر هنگام صفر بودن مبنای مقایسه تقسیم بر صفر نمی‌کند', strpos($sales_dashboard, "if (0 === \$previous)") !== false && strpos($sales_dashboard, 'مبنای مقایسه صفر است') !== false);



$services_page = (string) file_get_contents($theme . '/page-templates/services.php');
$services_pattern_path = $theme . '/patterns/services.php';
$services_pattern = is_file($services_pattern_path) ? (string) file_get_contents($services_pattern_path) : '';
karsabt_test('قالب صفحه خدمات تمام محتوای برگه را از ویرایشگر وردپرس می‌خواند', strpos($services_page, 'the_content()') !== false && strpos($services_page, 'have_posts()') !== false);
karsabt_test('قالب صفحه خدمات فاقد کارت‌ها و سکشن‌های ثابت PHP است', strpos($services_page, '$services = array(') === false && strpos($services_page, 'ks-services-process') === false);
karsabt_test('الگوی آماده و قابل ویرایش صفحه خدمات ثبت شده است', is_file($services_pattern_path) && strpos($services_pattern, 'Slug: karsabt/services') !== false);
karsabt_test('الگوی خدمات از بلوک‌های استاندارد وردپرس استفاده می‌کند', strpos($services_pattern, '<!-- wp:columns') !== false && strpos($services_pattern, '<!-- wp:heading') !== false && strpos($services_pattern, '<!-- wp:buttons') !== false);
karsabt_test('فرم سفارش در الگوی خدمات از شورت‌کد افزونه استفاده می‌کند', strpos($services_pattern, '[karsabt_order_form]') !== false);


$contact_page = (string) file_get_contents($theme . '/page-templates/contact.php');
$contact_pattern_path = $theme . '/patterns/contact.php';
$contact_pattern = is_file($contact_pattern_path) ? (string) file_get_contents($contact_pattern_path) : '';
karsabt_test('قالب صفحه تماس تمام محتوای برگه را از ویرایشگر وردپرس می‌خواند', strpos($contact_page, 'the_content()') !== false && strpos($contact_page, 'have_posts()') !== false);
karsabt_test('قالب صفحه تماس فاقد محتوای ثابت و داده تماس تکراری است', strpos($contact_page, 'karsabt_contact_value') === false && strpos($contact_page, 'ks-contact__grid') === false);
karsabt_test('الگوی تماس قابل ویرایش در وردپرس ثبت شده است', is_file($contact_pattern_path) && strpos($contact_pattern, 'Slug: karsabt/contact') !== false);
karsabt_test('الگوی تماس از بلوک‌های بومی وردپرس استفاده می‌کند', strpos($contact_pattern, '<!-- wp:heading') !== false && strpos($contact_pattern, '<!-- wp:group') !== false);
karsabt_test('الگوی تماس از شورت‌کدهای معتبر اطلاعات تماس و فرم سفارش استفاده می‌کند', strpos($contact_pattern, '[karsabt_contact_details]') !== false && strpos($contact_pattern, '[karsabt_order_form]') !== false);
karsabt_test('شورت‌کد اطلاعات تماس پویا در قالب ثبت شده است', strpos($functions, "add_shortcode('karsabt_contact_details'") !== false && strpos($functions, 'karsabt_contact_phone') !== false && strpos($functions, 'karsabt_whatsapp_url') !== false);



$service_detail = (string) file_get_contents($theme . '/page-templates/service-detail.php');
$service_detail_pattern_path = $theme . '/patterns/service-detail.php';
$service_detail_pattern = is_file($service_detail_pattern_path) ? (string) file_get_contents($service_detail_pattern_path) : '';
karsabt_test('قالب جزئیات خدمت تمام محتوای برگه را از ویرایشگر وردپرس می‌خواند', strpos($service_detail, 'the_content()') !== false && strpos($service_detail, 'have_posts()') !== false);
karsabt_test('قالب جزئیات خدمت فاقد سکشن‌ها و FAQ ثابت PHP است', strpos($service_detail, 'ks-service-detail__hero') === false && strpos($service_detail, '_karsabt_service_faq') === false && strpos($service_detail, 'ks-service-detail__aside') === false);
karsabt_test('الگوی Gutenberg جزئیات خدمت ثبت شده است', is_file($service_detail_pattern_path) && strpos($service_detail_pattern, 'Slug: karsabt/service-detail') !== false);
karsabt_test('الگوی جزئیات خدمت از بلوک‌های بومی و عنوان پویا استفاده می‌کند', strpos($service_detail_pattern, '<!-- wp:post-title') !== false && strpos($service_detail_pattern, '<!-- wp:list') !== false && strpos($service_detail_pattern, '<!-- wp:heading') !== false);
karsabt_test('الگوی جزئیات خدمت شامل بخش معرفی، مراحل و پرسش‌های متداول است', strpos($service_detail_pattern, 'درباره این خدمت') !== false && strpos($service_detail_pattern, 'مراحل انجام کار') !== false && strpos($service_detail_pattern, 'سؤالات متداول') !== false);
karsabt_test('دکمه درخواست خدمت از شورت‌کد اختصاصی با کلید خدمت استفاده می‌کند', strpos($service_detail_pattern, '[karsabt_service_request]') !== false && strpos($functions, "add_shortcode('karsabt_service_request'") !== false);
karsabt_test('شورت‌کد درخواست خدمت کلیدهای معتبر فرم را نگاشت می‌کند', strpos($functions, "'ثبت شرکت' => 'company'") !== false && strpos($functions, "'ثبت برند' => 'trademark'") !== false && strpos($functions, "'مجوز مشاغل خانگی' => 'home_business'") !== false);


$failed = array();
foreach ($checks as $check) {
    echo ($check['ok'] ? '[موفق] ' : '[خطا] ') . $check['label'] . PHP_EOL;
    if (!$check['ok']) { $failed[] = $check['label']; }
}
echo PHP_EOL . count($checks) . ' بررسی؛ ' . (count($checks) - count($failed)) . ' موفق؛ ' . count($failed) . ' ناموفق.' . PHP_EOL;
if ($failed) { exit(1); }
