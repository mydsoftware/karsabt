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

function karsabt_sales_dashboard_render() {
    if (!current_user_can('manage_options')) { wp_die('دسترسی غیرمجاز'); }
    global $wpdb;
    $local_start = new DateTimeImmutable(wp_date('Y-m-01 00:00:00'), wp_timezone());
    $local_end = $local_start->modify('+1 month');
    $start_utc = $local_start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $end_utc = $local_end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $m = karsabt_sales_dashboard_metrics($start_utc, $end_utc);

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
    echo '<p>گزارش ماه جاری: ' . esc_html(wp_date('Y/m/01')) . ' تا ' . esc_html(wp_date('Y/m/t')) . '؛ مبالغ بر حسب ریال هستند.</p>';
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
