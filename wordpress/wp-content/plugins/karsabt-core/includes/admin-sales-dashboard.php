<?php
/**
 * داشبورد عملکرد تیم و قیف فروش کارثبت.
 */
if (!defined('ABSPATH')) { exit; }

function karsabt_sales_dashboard_register_menu() {
    add_submenu_page(
        'edit.php?post_type=karsabt_order',
        'عملکرد تیم و فروش',
        'عملکرد تیم و فروش',
        'manage_options',
        'karsabt-sales-dashboard',
        'karsabt_sales_dashboard_render'
    );
}
add_action('admin_menu', 'karsabt_sales_dashboard_register_menu');

/** گزارش خلاصه برای بازه ماه جاری؛ همه زمان‌ها بر مبنای UTC ذخیره‌شده‌اند. */
function karsabt_sales_dashboard_metrics($start_utc, $end_utc) {
    global $wpdb;
    $start_utc = sanitize_text_field($start_utc);
    $end_utc = sanitize_text_field($end_utc);
    $empty = array(
        'new_customers' => 0, 'new_orders' => 0, 'invoices' => 0,
        'invoiced' => 0, 'received' => 0, 'activities' => 0,
        'completed_followups' => 0, 'overdue_followups' => 0,
    );
    $valid_date = '/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}$/';
    if (!preg_match($valid_date, $start_utc) || !preg_match($valid_date, $end_utc) || $start_utc >= $end_utc) {
        return $empty;
    }

    $users = $wpdb->users;
    $posts = $wpdb->posts;
    $activities_table = function_exists('karsabt_crm_activity_table') ? karsabt_crm_activity_table() : '';
    $payments_table = function_exists('karsabt_finance_table') ? karsabt_finance_table() : '';

    $metrics = $empty;
    $metrics['new_customers'] = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$users} WHERE user_registered >= %s AND user_registered < %s AND ID IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s)",
        $start_utc, $end_utc, $wpdb->prefix . 'capabilities', '%subscriber%'
    ));
    $metrics['new_orders'] = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$posts} WHERE post_type = %s AND post_status = %s AND post_date_gmt >= %s AND post_date_gmt < %s",
        'karsabt_order', 'private', $start_utc, $end_utc
    ));
    $metrics['invoices'] = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$posts} WHERE post_type = %s AND post_status = %s AND post_date_gmt >= %s AND post_date_gmt < %s",
        'karsabt_invoice', 'private', $start_utc, $end_utc
    ));
    if ($payments_table) {
        $metrics['received'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0) FROM {$payments_table} WHERE created_at >= %s AND created_at < %s",
            $start_utc, $end_utc
        ));
        $metrics['invoiced'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)),0) FROM {$posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s WHERE p.post_type = %s AND p.post_status = %s AND p.post_date_gmt >= %s AND p.post_date_gmt < %s",
            '_karsabt_invoice_amount', 'karsabt_invoice', 'private', $start_utc, $end_utc
        ));
    }
    if ($activities_table) {
        $metrics['activities'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$activities_table} WHERE created_at >= %s AND created_at < %s",
            $start_utc, $end_utc
        ));
        $metrics['completed_followups'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$activities_table} WHERE activity_type = %s AND completed_at >= %s AND completed_at < %s",
            'followup', $start_utc, $end_utc
        ));
        $metrics['overdue_followups'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$activities_table} WHERE activity_type = %s AND completed_at IS NULL AND due_at IS NOT NULL AND due_at < %s",
            'followup', current_time('mysql', true)
        ));
    }
    return $metrics;
}

/**
 * روند ماهانه فاکتور و وصول در بازه انتخابی؛ کلید ماه بر اساس UTC دیتابیس است.
 */
function karsabt_sales_dashboard_trend($start_utc, $end_utc) {
    global $wpdb;
    $posts = $wpdb->posts;
    $invoice_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(p.post_date_gmt, '%%Y-%%m') AS month_key, COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)),0) AS total FROM {$posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s WHERE p.post_type = %s AND p.post_status = %s AND p.post_date_gmt >= %s AND p.post_date_gmt < %s GROUP BY month_key ORDER BY month_key ASC",
        '_karsabt_invoice_amount', 'karsabt_invoice', 'private', $start_utc, $end_utc
    ));
    $payments_table = function_exists('karsabt_finance_table') ? karsabt_finance_table() : '';
    $payment_rows = $payments_table ? $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(created_at, '%%Y-%%m') AS month_key, COALESCE(SUM(amount),0) AS total FROM {$payments_table} WHERE created_at >= %s AND created_at < %s GROUP BY month_key ORDER BY month_key ASC",
        $start_utc, $end_utc
    )) : array();
    $invoices = array();
    $payments = array();
    foreach ((array) $invoice_rows as $row) { $invoices[$row->month_key] = (int) $row->total; }
    foreach ((array) $payment_rows as $row) { $payments[$row->month_key] = (int) $row->total; }

    $start = new DateTimeImmutable(substr($start_utc, 0, 7) . '-01 00:00:00', new DateTimeZone('UTC'));
    $last = (new DateTimeImmutable($end_utc, new DateTimeZone('UTC')))->modify('-1 second');
    $result = array();
    for ($cursor = $start; $cursor <= $last && count($result) < 37; $cursor = $cursor->modify('+1 month')) {
        $key = $cursor->format('Y-m');
        $result[] = array(
            'key' => $key,
            'label' => wp_date('Y/m', $cursor->getTimestamp()),
            'invoiced' => isset($invoices[$key]) ? $invoices[$key] : 0,
            'received' => isset($payments[$key]) ? $payments[$key] : 0,
        );
    }
    return $result;
}

function karsabt_sales_dashboard_change_percent($current, $previous) {
    $current = (int) $current;
    $previous = (int) $previous;
    if (0 === $previous) { return 0 === $current ? '۰٪' : 'مبنای مقایسه صفر است'; }
    $change = (($current - $previous) / $previous) * 100;
    return ($change > 0 ? '+' : '') . number_format_i18n($change, 1) . '٪';
}

function karsabt_sales_dashboard_render() {
    if (!current_user_can('manage_options')) { wp_die('دسترسی غیرمجاز'); }
    global $wpdb;
    $default_start = wp_date('Y-m-01');
    $default_end = wp_date('Y-m-d');
    $start_input = isset($_GET['sales_start']) ? sanitize_text_field(wp_unslash($_GET['sales_start'])) : $default_start;
    $end_input = isset($_GET['sales_end']) ? sanitize_text_field(wp_unslash($_GET['sales_end'])) : $default_end;
    $date_format = 'Y-m-d';
    $local_start = DateTimeImmutable::createFromFormat('!' . $date_format, $start_input, wp_timezone());
    $local_last = DateTimeImmutable::createFromFormat('!' . $date_format, $end_input, wp_timezone());
    $date_error = false;
    if (!$local_start || !$local_last || $local_start->format($date_format) !== $start_input || $local_last->format($date_format) !== $end_input || $local_last < $local_start || $local_start->diff($local_last)->days > 1095) {
        $date_error = true;
        $local_start = DateTimeImmutable::createFromFormat('!' . $date_format, $default_start, wp_timezone());
        $local_last = DateTimeImmutable::createFromFormat('!' . $date_format, $default_end, wp_timezone());
    }
    $local_end = $local_last->modify('+1 day');
    $start_utc = $local_start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $end_utc = $local_end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $m = karsabt_sales_dashboard_metrics($start_utc, $end_utc);
    $period_days = max(1, (int) $local_start->diff($local_end)->days);
    $previous_start = $local_start->modify('-' . $period_days . ' days');
    $previous_start_utc = $previous_start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $previous_metrics = karsabt_sales_dashboard_metrics($previous_start_utc, $start_utc);
    $trend = karsabt_sales_dashboard_trend($start_utc, $end_utc);
    $trend_max = 1;
    foreach ($trend as $point) { $trend_max = max($trend_max, $point['invoiced'], $point['received']); }

    $staff = get_users(array(
        'role__in' => array('administrator', 'karsabt_case_worker'),
        'orderby' => 'display_name', 'order' => 'ASC',
        'fields' => array('ID', 'display_name'),
    ));
    $activity_table = karsabt_crm_activity_table();
    $activity_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT created_by, COUNT(*) AS activity_count, SUM(activity_type = %s) AS calls_count, SUM(activity_type = %s) AS followups_count, SUM(activity_type = %s AND completed_at IS NOT NULL) AS completed_count FROM {$activity_table} WHERE created_at >= %s AND created_at < %s GROUP BY created_by",
        'call', 'followup', 'followup', $start_utc, $end_utc
    ));
    $by_user = array();
    foreach ((array) $activity_rows as $row) { $by_user[(int) $row->created_by] = $row; }

    echo '<div class="wrap"><h1>عملکرد تیم و قیف فروش</h1>';
    if ($date_error) { echo '<div class="notice notice-warning"><p>بازه انتخابی معتبر نیست؛ گزارش بازه پیش‌فرض نمایش داده شد. حداکثر بازه مجاز ۳ سال است.</p></div>'; }
    echo '<form method="get" action="' . esc_url(admin_url('edit.php')) . '" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:16px 0">';
    echo '<input type="hidden" name="post_type" value="karsabt_order"><input type="hidden" name="page" value="karsabt-sales-dashboard">';
    echo '<label>از تاریخ <input type="date" name="sales_start" value="' . esc_attr($local_start->format('Y-m-d')) . '" required></label>';
    echo '<label>تا تاریخ <input type="date" name="sales_end" value="' . esc_attr($local_last->format('Y-m-d')) . '" required></label>';
    echo '<button class="button button-primary" type="submit">اعمال بازه</button>';
    echo '</form>';
    echo '<p>گزارش از ' . esc_html($local_start->format('Y/m/d')) . ' تا ' . esc_html($local_last->format('Y/m/d')) . '؛ مبالغ بر حسب ریال هستند.</p>';
    echo '<style>.karsabt-sales-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:18px 0}.karsabt-sales-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px}.karsabt-sales-card strong{display:block;color:#50575e;font-size:13px}.karsabt-sales-card b{display:block;font-size:25px;margin-top:8px}</style>';
    $cards = array(
        'مشتریان جدید' => number_format_i18n($m['new_customers']),
        'درخواست‌های جدید' => number_format_i18n($m['new_orders']),
        'فاکتورهای صادرشده' => number_format_i18n($m['invoices']),
        'مبلغ فاکتورهای جدید' => function_exists('karsabt_finance_money') ? karsabt_finance_money($m['invoiced']) : number_format_i18n($m['invoiced']),
        'مبلغ وصول‌شده' => function_exists('karsabt_finance_money') ? karsabt_finance_money($m['received']) : number_format_i18n($m['received']),
        'فعالیت‌های CRM' => number_format_i18n($m['activities']),
        'پیگیری‌های تکمیل‌شده' => number_format_i18n($m['completed_followups']),
        'پیگیری‌های معوق' => number_format_i18n($m['overdue_followups']),
    );
    echo '<div class="karsabt-sales-grid">';
    foreach ($cards as $label => $value) {
        echo '<div class="karsabt-sales-card"><strong>' . esc_html($label) . '</strong><b>' . esc_html($value) . '</b></div>';
    }
    echo '</div>';

    echo '<h2>مقایسه با بازه زمانی قبل</h2>';
    echo '<table class="widefat striped"><thead><tr><th>شاخص</th><th>بازه فعلی</th><th>بازه قبلی هم‌طول</th><th>تغییر</th></tr></thead><tbody>';
    $comparison = array(
        'مشتریان جدید' => array($m['new_customers'], $previous_metrics['new_customers']),
        'درخواست‌های جدید' => array($m['new_orders'], $previous_metrics['new_orders']),
        'فاکتورهای صادرشده' => array($m['invoices'], $previous_metrics['invoices']),
        'مبلغ فاکتورهای صادرشده' => array($m['invoiced'], $previous_metrics['invoiced']),
        'مبلغ وصول‌شده' => array($m['received'], $previous_metrics['received']),
    );
    foreach ($comparison as $label => $values) {
        $format = (false !== strpos($label, 'مبلغ')) ? 'karsabt_finance_money' : 'number_format_i18n';
        $current_value = function_exists($format) ? call_user_func($format, $values[0]) : number_format_i18n($values[0]);
        $previous_value = function_exists($format) ? call_user_func($format, $values[1]) : number_format_i18n($values[1]);
        echo '<tr><td>' . esc_html($label) . '</td><td>' . esc_html($current_value) . '</td><td>' . esc_html($previous_value) . '</td><td>' . esc_html(karsabt_sales_dashboard_change_percent($values[0], $values[1])) . '</td></tr>';
    }
    echo '</tbody></table>';

    echo '<h2>روند ماهانه صدور فاکتور و وصول</h2>';
    echo '<div class="karsabt-sales-card" style="margin:12px 0;overflow-x:auto"><div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px"><span>■ مبلغ فاکتور</span><span>■ مبلغ وصولی</span></div>';
    if (!$trend) {
        echo '<p>داده‌ای برای بازه انتخابی وجود ندارد.</p>';
    } else {
        foreach ($trend as $point) {
            $invoice_width = (int) round(($point['invoiced'] / $trend_max) * 100);
            $received_width = (int) round(($point['received'] / $trend_max) * 100);
            echo '<div style="min-width:230px;display:grid;grid-template-columns:65px 1fr;gap:8px;align-items:center;margin:10px 0">';
            echo '<strong>' . esc_html($point['label']) . '</strong><div>';
            echo '<div style="height:12px;background:#f0f0f1;border-radius:3px;margin:3px 0"><div style="height:12px;width:' . esc_attr((string) $invoice_width) . '%;background:#2271b1;border-radius:3px"></div></div>';
            echo '<div style="height:12px;background:#f0f0f1;border-radius:3px;margin:3px 0"><div style="height:12px;width:' . esc_attr((string) $received_width) . '%;background:#00a32a;border-radius:3px"></div></div>';
            echo '<small>فاکتور: ' . esc_html(function_exists('karsabt_finance_money') ? karsabt_finance_money($point['invoiced']) : number_format_i18n($point['invoiced'])) . ' | وصول: ' . esc_html(function_exists('karsabt_finance_money') ? karsabt_finance_money($point['received']) : number_format_i18n($point['received'])) . '</small>';
            echo '</div></div>';
        }
    }
    echo '</div>';

    echo '<h2>عملکرد کارشناسان و مسئولان</h2><table class="widefat striped"><thead><tr><th>کاربر</th><th>پرونده باز فعلی</th><th>تماس ثبت‌شده</th><th>پیگیری ثبت‌شده</th><th>پیگیری تکمیل‌شده</th></tr></thead><tbody>';
    if (!$staff) { echo '<tr><td colspan="5">کاربری برای نمایش وجود ندارد.</td></tr>'; }
    foreach ($staff as $person) {
        $open = function_exists('karsabt_operations_count') ? karsabt_operations_count(array(
            array('key' => '_karsabt_assigned_user_id', 'value' => $person->ID, 'compare' => '=', 'type' => 'NUMERIC'),
            array('key' => '_karsabt_order_status', 'value' => array('completed', 'rejected'), 'compare' => 'NOT IN'),
        )) : 0;
        $activity = isset($by_user[$person->ID]) ? $by_user[$person->ID] : null;
        echo '<tr><td>' . esc_html($person->display_name) . '</td><td>' . esc_html(number_format_i18n($open)) . '</td>';
        echo '<td>' . esc_html(number_format_i18n($activity ? (int) $activity->calls_count : 0)) . '</td>';
        echo '<td>' . esc_html(number_format_i18n($activity ? (int) $activity->followups_count : 0)) . '</td>';
        echo '<td>' . esc_html(number_format_i18n($activity ? (int) $activity->completed_count : 0)) . '</td></tr>';
    }
    echo '</tbody></table>';
    echo '<p class="description">آمار تماس و پیگیری بر اساس ثبت‌کننده فعالیت CRM است؛ پرونده باز بر اساس مسئول فعلی پرونده محاسبه می‌شود. این دو شاخص الزاماً به یک کاربر منتسب نیستند. نرخ تبدیل مشتری به سفارش به‌صورت هم‌گروهی محاسبه نشده و عمداً نمایش داده نمی‌شود.</p>';
    echo '</div>';
}
