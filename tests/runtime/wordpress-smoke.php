<?php
/**
 * آزمون اجرایی پایه کارثبت روی وردپرس و MariaDB واقعی.
 * این آزمون جایگزین آزمون هم‌زمانی درخواست‌های HTTP نیست.
 */
declare(strict_types=1);

$wpPath = getenv('KARSABT_WP_PATH');
if (!$wpPath || !is_file($wpPath . '/wp-load.php')) {
    fwrite(STDERR, "مسیر نصب وردپرس معتبر نیست.\n");
    exit(1);
}
require $wpPath . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$checks = array();
$failures = array();
$assert = static function ($condition, string $label) use (&$checks, &$failures): void {
    $checks[] = $label;
    if (!$condition) {
        $failures[] = $label;
        fwrite(STDERR, "[ناموفق] {$label}\n");
        return;
    }
    fwrite(STDOUT, "[موفق] {$label}\n");
};

$assert(is_plugin_active('karsabt-core/karsabt-core.php'), 'افزونه هسته کارثبت فعال است');
$assert(wp_get_theme()->get_stylesheet() === 'karsabt', 'قالب کارثبت فعال است');
$assert(post_type_exists('karsabt_order'), 'نوع محتوای درخواست ثبت شده است');
$assert(get_role('karsabt_case_worker') instanceof WP_Role, 'نقش کارشناس ایجاد شده است');
$assert(function_exists('karsabt_finance_table'), 'ماژول مالی بارگذاری شده است');
$assert(function_exists('karsabt_messages_lock'), 'قفل پیام‌ها در دسترس است');
$assert(function_exists('karsabt_docs_lock'), 'قفل مدارک در دسترس است');
$assert(function_exists('karsabt_core_rate_limit_hit'), 'محدودکننده اتمیک درخواست‌ها بارگذاری شده است');
$assert(function_exists('karsabt_audit_log') && function_exists('karsabt_audit_table'), 'ماژول ممیزی رویدادهای حساس بارگذاری شده است');

$assert(function_exists('karsabt_sales_dashboard_metrics'), 'ماژول داشبورد عملکرد فروش بارگذاری شده است');
if (function_exists('karsabt_sales_dashboard_metrics')) {
    $salesStart = gmdate('Y-m-01 00:00:00');
    $salesEnd = gmdate('Y-m-d H:i:s', strtotime('+1 month', strtotime($salesStart)));
    $salesMetrics = karsabt_sales_dashboard_metrics($salesStart, $salesEnd);
    $assert(isset($salesMetrics['new_customers'], $salesMetrics['new_orders'], $salesMetrics['invoices'], $salesMetrics['received'], $salesMetrics['activities'], $salesMetrics['overdue_followups']), 'ساختار شاخص‌های داشبورد فروش کامل است');
    $invalidSalesMetrics = karsabt_sales_dashboard_metrics('invalid', 'invalid');
    $assert(0 === $invalidSalesMetrics['new_orders'] && 0 === $invalidSalesMetrics['received'], 'بازه زمانی نامعتبر در گزارش فروش به خروجی خالی و امن منجر می‌شود');

    $salesTrend = karsabt_sales_dashboard_trend($salesStart, $salesEnd);
    $assert(is_array($salesTrend), 'تابع روند ماهانه فروش آرایه معتبر برمی‌گرداند');
    $assert('۰٪' === karsabt_sales_dashboard_change_percent(0, 0), 'درصد تغییر برای دو مقدار صفر بدون خطا محاسبه می‌شود');
    $assert('مبنای مقایسه صفر است' === karsabt_sales_dashboard_change_percent(10, 0), 'مبنای صفر به‌صورت صریح گزارش می‌شود');
    $assert(false !== strpos(karsabt_sales_dashboard_change_percent(150, 100), '+50'), 'افزایش نسبت به دوره قبل با درصد مثبت محاسبه می‌شود');
    $assert(false !== strpos(karsabt_sales_dashboard_change_percent(50, 100), '-50'), 'کاهش نسبت به دوره قبل با درصد منفی محاسبه می‌شود');

    $assert(empty($salesTrend) || (isset($salesTrend[0]['key'], $salesTrend[0]['label'], $salesTrend[0]['invoiced'], $salesTrend[0]['received']) && is_int($salesTrend[0]['invoiced']) && is_int($salesTrend[0]['received'])), 'ساختار نقاط نمودار شامل ماه، فاکتور و وصول معتبر است');

}



if (function_exists('karsabt_core_rate_limit_hit')) {
    $rateKey = 'karsabt_ci_rate_' . wp_generate_uuid4();
    delete_transient($rateKey);
    $assert(false === karsabt_core_rate_limit_hit($rateKey, 2, 60), 'درخواست اول در محدوده مجاز پذیرفته می‌شود');
    $assert(false === karsabt_core_rate_limit_hit($rateKey, 2, 60), 'درخواست دوم تا سقف مجاز پذیرفته می‌شود');
    $assert(true === karsabt_core_rate_limit_hit($rateKey, 2, 60), 'درخواست سوم پس از رسیدن به سقف رد می‌شود');
    delete_transient($rateKey);
}

global $wpdb;
$tables = array(
    $wpdb->posts,
    $wpdb->postmeta,
    karsabt_finance_table(),
    karsabt_core_mobile_index_table(),
    karsabt_audit_table(),
);

$auditTestId = wp_rand(100000, 999999);
if (function_exists('karsabt_audit_log')) {
    $auditTable = karsabt_audit_table();
    $auditBefore = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$auditTable}");
    $auditWritten = karsabt_audit_log('document_uploaded', 'order', $auditTestId, 'آزمون ممیزی');
    $auditRow = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$auditTable} WHERE object_id = %d AND event_type = %s ORDER BY id DESC LIMIT 1", $auditTestId, 'document_uploaded'));
    $assert(true === $auditWritten && $auditRow && 'آزمون ممیزی' === $auditRow->detail, 'ثبت رویداد ممیزی در دیتابیس موفق است');
    $assert($auditRow && !property_exists($auditRow, 'customer_phone') && !property_exists($auditRow, 'message_body'), 'ساختار لاگ ممیزی فاقد فیلد اطلاعات شخصی و متن پیام است');
    if ($auditRow) { $wpdb->delete($auditTable, array('id'=>(int) $auditRow->id), array('%d')); }
    $assert(false === karsabt_audit_log('raw_customer_data', 'user', $auditTestId, 'نباید ثبت شود'), 'رویداد خارج از فهرست مجاز ممیزی رد می‌شود');
}

foreach ($tables as $table) {
    $engine = $wpdb->get_var($wpdb->prepare(
        'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
        $table
    ));
    $assert(strtolower((string) $engine) === 'innodb', "جدول {$table} از InnoDB استفاده می‌کند");
}

$mobileIndex = karsabt_core_mobile_index_table();
$mobileIndexEngine = $wpdb->get_var($wpdb->prepare(
    'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
    $mobileIndex
));
$assert('innodb' === strtolower((string) $mobileIndexEngine), 'ایندکس شماره موبایل روی InnoDB قرار دارد');
$mobileIndexes = $wpdb->get_results("SHOW INDEX FROM {$mobileIndex}", ARRAY_A);
$mobilePrimary = array_filter((array) $mobileIndexes, static function ($row) { return 'PRIMARY' === ($row['Key_name'] ?? ''); });
$userUnique = array_filter((array) $mobileIndexes, static function ($row) { return 'user_id' === ($row['Key_name'] ?? '') && '0' === (string) ($row['Non_unique'] ?? '1'); });
$assert((bool) $mobilePrimary && (bool) $userUnique, 'شماره موبایل و شناسه کاربر در ایندکس دیتابیس یکتا هستند');

$staffId = wp_create_user('karsabt-ci-staff', 'ci-staff-password', 'staff@example.test');
$customerId = wp_create_user('karsabt-ci-customer', 'ci-customer-password', 'customer@example.test');
$assert(!is_wp_error($staffId) && !is_wp_error($customerId), 'کاربران آزمایشی ایجاد شدند');

if (!is_wp_error($staffId) && !is_wp_error($customerId)) {
    $testMobile = '0912' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
    $claimFirst = karsabt_core_claim_mobile($testMobile, $customerId);
    $claimDuplicate = karsabt_core_claim_mobile($testMobile, $staffId);
    if (true !== $claimFirst) {
        fwrite(STDERR, '[جزئیات ایندکس موبایل] error=' . $wpdb->last_error . ' query=' . $wpdb->last_query . ' mobile=' . $testMobile . ' customer=' . $customerId . "\\n");
    }
    $assert(true === $claimFirst, 'شماره موبایل برای حساب اول رزرو می‌شود');
    $assert(false === $claimDuplicate, 'شماره موبایل تکراری برای حساب دوم در سطح دیتابیس رد می‌شود');
    $assert($customerId === karsabt_core_find_user_by_mobile($testMobile), 'جستجوی شماره موبایل به مالک یکتا می‌رسد');
    $wpdb->delete($mobileIndex, array('mobile'=>$testMobile), array('%s'));
    delete_user_meta($customerId, '_karsabt_mobile');
    delete_user_meta($customerId, '_karsabt_mobile_verified');

    $mobileBefore = '0912' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
    $mobileAfter = '0913' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
    $assert(true === karsabt_core_claim_mobile($mobileBefore, $customerId), 'شماره اولیه مشتری در ایندکس ثبت می‌شود');
    $assert(true === karsabt_core_update_customer_mobile($mobileAfter, $customerId), 'تغییر شماره موبایل با تراکنش دیتابیس انجام می‌شود');
    $assert(0 === karsabt_core_find_user_by_mobile($mobileBefore), 'شماره قبلی پس از تغییر دیگر به حساب متصل نیست');
    $assert($customerId === karsabt_core_find_user_by_mobile($mobileAfter), 'شماره جدید به حساب مشتری متصل است');
    $assert('0' === get_user_meta($customerId, '_karsabt_mobile_verified', true), 'تغییر شماره، تأیید قبلی را لغو می‌کند');
    $assert(false === karsabt_core_update_customer_mobile($mobileAfter, $staffId), 'شماره متعلق به مشتری دیگر قابل تصاحب نیست');
    $assert($customerId === karsabt_core_find_user_by_mobile($mobileAfter), 'مالک شماره پس از تلاش تعارض‌آمیز بدون تغییر باقی می‌ماند');

    $staff = new WP_User($staffId);
    $staff->set_role('karsabt_case_worker');
    $assert(false === karsabt_core_is_customer_account($staff), 'حساب کارشناس از ورود عمومی OTP مشتری محروم است');
    $customer = new WP_User($customerId);
    $assert(true === karsabt_core_is_customer_account($customer), 'حساب subscriber مجاز به ورود مشتری با OTP است');

    $orderA = wp_insert_post(array(
        'post_type' => 'karsabt_order',
        'post_status' => 'private',
        'post_title' => 'آزمون پرونده تخصیص‌یافته',
    ), true);
    $orderB = wp_insert_post(array(
        'post_type' => 'karsabt_order',
        'post_status' => 'private',
        'post_title' => 'آزمون پرونده تخصیص‌نیافته',
    ), true);

    if (!is_wp_error($orderA) && !is_wp_error($orderB)) {

        update_post_meta($orderA, '_karsabt_customer_user_id', $customerId);
        $financeInvoiceId = wp_insert_post(array(
            'post_type' => 'karsabt_invoice',
            'post_status' => 'private',
            'post_title' => 'آزمون فاکتور CRM',
        ), true);
        if (!is_wp_error($financeInvoiceId) && $financeInvoiceId) {
            update_post_meta($financeInvoiceId, '_karsabt_invoice_customer_user_id', $customerId);
            update_post_meta($financeInvoiceId, '_karsabt_invoice_amount', 1000);
            update_post_meta($financeInvoiceId, '_karsabt_invoice_number', 'CRM-CI-' . $financeInvoiceId);
            update_post_meta($financeInvoiceId, '_karsabt_invoice_description', 'فاکتور آزمایشی CRM');
            $paymentInserted = $wpdb->insert(karsabt_finance_table(), array(
                'invoice_id' => $financeInvoiceId,
                'amount' => 400,
                'method' => 'cash',
                'reference' => '',
                'note' => 'آزمون خودکار',
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql', true),
            ), array('%d', '%d', '%s', '%s', '%s', '%d', '%s'));
            $financeSummary = karsabt_crm_customer_financial_summary($customerId);
            $assert(false !== $paymentInserted, 'پرداخت آزمایشی برای فاکتور CRM ثبت می‌شود');
            $assert($financeSummary['order_count'] >= 1, 'تعداد درخواست‌های متصل به مشتری در خلاصه مالی محاسبه می‌شود');
            $assert(1 === $financeSummary['invoice_count'], 'تعداد فاکتورهای مشتری در خلاصه مالی محاسبه می‌شود');
            $assert(1000 === $financeSummary['invoiced_total'], 'مجموع مبلغ فاکتورهای مشتری درست محاسبه می‌شود');
            $assert(400 === $financeSummary['paid_total'], 'مجموع پرداخت‌های مشتری درست محاسبه می‌شود');
            $assert(600 === $financeSummary['remaining_total'], 'مانده بدهی مشتری درست محاسبه می‌شود');
            $wpdb->delete(karsabt_finance_table(), array('invoice_id' => $financeInvoiceId), array('%d'));
            wp_delete_post($financeInvoiceId, true);
        } else {
            $assert(false, 'ایجاد فاکتور آزمایشی برای CRM موفق است');
        }

        update_post_meta($orderA, '_karsabt_assigned_user_id', $staffId);
        update_post_meta($orderB, '_karsabt_assigned_user_id', $customerId);
        $assert(function_exists('karsabt_docs_user_can_access_order'), 'کنترل دسترسی دریافت مدارک بارگذاری شده است');
        if (function_exists('karsabt_docs_user_can_access_order')) {
            $assert(true === karsabt_docs_user_can_access_order($orderA, $staffId), 'کارشناس مسئول به مدارک پرونده تخصیص‌یافته دسترسی دارد');
            $assert(false === karsabt_docs_user_can_access_order($orderB, $staffId), 'کارشناس به مدارک پرونده تخصیص‌نیافته دسترسی ندارد');
            $assert(false === karsabt_docs_user_can_access_order($orderA, $customerId), 'مشتری دیگر از کنترل دسترسی مدارک عبور نمی‌کند');
        }
        if (!user_can($staffId, 'edit_post', $orderA)) {
            $debugUser = get_user_by('id', $staffId);
            fwrite(STDERR, '[جزئیات] نقش=' . implode(',', (array) $debugUser->roles)
                . ' مجوز=' . (user_can($staffId, 'edit_karsabt_orders') ? 'yes' : 'no')
                . ' تخصیص=' . get_post_meta($orderA, '_karsabt_assigned_user_id', true)
                . ' map=' . implode(',', map_meta_cap('edit_post', $staffId, $orderA)) . "\\n");
        }
        $assert(user_can($staffId, 'edit_post', $orderA), 'کارشناس می‌تواند پرونده تخصیص‌یافته را ویرایش کند');
        $assert(!user_can($staffId, 'edit_post', $orderB), 'کارشناس به پرونده تخصیص‌نیافته دسترسی ویرایش ندارد');
        $assert(!user_can($staffId, 'delete_post', $orderA), 'کارشناس اجازه حذف پرونده را ندارد');
    } else {
        $assert(false, 'ایجاد پرونده‌های آزمایشی موفق بود');
    }
}

if ($failures) {
    fwrite(STDERR, sprintf("\n%d آزمون از %d آزمون ناموفق بود.\n", count($failures), count($checks)));
    exit(1);
}
fwrite(STDOUT, sprintf("\nهمه %d آزمون اجرایی موفق بودند.\n", count($checks)));
