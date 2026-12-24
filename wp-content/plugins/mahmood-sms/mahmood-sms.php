<?php
/**
 * Plugin Name: Mahmoud SMS — پیامک مانوچ
 * Description: ارسال و دریافت پیامک با وب‌سرویس مانوچ (sms.manooch.site)؛ اعلان پیام جدید فرم تماس به مدیر، پاسخ خودکار به مشتری، ارسال تست و لاگ پیامک‌ها.
 * Version: 1.0.0
 * Author: Mahmoud Zarif
 * Text Domain: mahmood-sms
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) {
    exit;
}

define('MZ_SMS_VERSION', '1.0.0');
define('MZ_SMS_API', 'https://sms.manooch.site/api/v1');

/* ======================================================================
 * گزینه‌ها
 * ==================================================================== */

function mz_sms_defaults() {
    return array(
        'token'        => '',                              // کلید وب‌سرویس (mn_live_...)
        'line'         => '50002014251274',                // شمارهٔ خط پیامکی
        'sign_key'     => '',                              // کلید امضای وب‌سرویس (HMAC)
        'admin_phone'  => '',                              // شمارهٔ مدیر برای اعلان‌ها
        'notify_admin' => '1',                             // ارسال اعلان پیام جدید فرم تماس
        'auto_reply'   => '1',                             // ارسال پاسخ خودکار به فرستنده
        'tpl_admin'    => "پیام جدید فرم تماس\nنام: {name}\nتلفن: {phone}\nموضوع: {interest}\nمتن: {message}",
        'tpl_reply'    => "{name} عزیز، پیامتان دریافت شد و به‌زودی با شما تماس می‌گیرم. — استاد محمود ظریف",
    );
}

function mz_sms_get($key = null) {
    $opts = get_option('mz_sms_options', array());
    if (!is_array($opts)) {
        $opts = array();
    }
    $opts = wp_parse_args($opts, mz_sms_defaults());
    if ($key === null) {
        return $opts;
    }
    return isset($opts[$key]) ? $opts[$key] : '';
}

function mz_sms_sanitize($input) {
    if (!is_array($input)) {
        $input = array();
    }
    $out = mz_sms_defaults();

    $out['token']    = trim(sanitize_text_field(wp_unslash(isset($input['token']) ? $input['token'] : '')));
    $out['sign_key'] = trim(sanitize_text_field(wp_unslash(isset($input['sign_key']) ? $input['sign_key'] : '')));
    $out['line']     = preg_replace('/\D+/', '', sanitize_text_field(wp_unslash(isset($input['line']) ? $input['line'] : '')));

    $phone = mz_sms_normalize_phone(sanitize_text_field(wp_unslash(isset($input['admin_phone']) ? $input['admin_phone'] : '')));
    $out['admin_phone'] = $phone !== '' ? $phone : preg_replace('/[^\d+]/', '', sanitize_text_field(wp_unslash(isset($input['admin_phone']) ? $input['admin_phone'] : '')));

    $out['notify_admin'] = !empty($input['notify_admin']) ? '1' : '';
    $out['auto_reply']   = !empty($input['auto_reply']) ? '1' : '';

    $out['tpl_admin'] = sanitize_textarea_field(wp_unslash(isset($input['tpl_admin']) ? $input['tpl_admin'] : mz_sms_defaults()['tpl_admin']));
    $out['tpl_reply'] = sanitize_textarea_field(wp_unslash(isset($input['tpl_reply']) ? $input['tpl_reply'] : mz_sms_defaults()['tpl_reply']));
    if (trim($out['tpl_admin']) === '') {
        $out['tpl_admin'] = mz_sms_defaults()['tpl_admin'];
    }
    if (trim($out['tpl_reply']) === '') {
        $out['tpl_reply'] = mz_sms_defaults()['tpl_reply'];
    }
    return $out;
}

/* ======================================================================
 * جدول لاگ
 * ==================================================================== */

function mz_sms_table() {
    global $wpdb;
    return $wpdb->prefix . 'mz_sms_log';
}

function mz_sms_ensure_table() {
    global $wpdb;
    $table = mz_sms_table();
    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS {$table} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            direction VARCHAR(8) NOT NULL,
            peer VARCHAR(32) DEFAULT NULL,
            body TEXT NOT NULL,
            status VARCHAR(48) DEFAULT NULL,
            raw TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_created (created_at)
        ) {$wpdb->get_charset_collate()}"
    );
    return $table;
}

function mz_sms_log($direction, $peer, $body, $status, $raw = '') {
    global $wpdb;
    mz_sms_ensure_table();
    $wpdb->insert(mz_sms_table(), array(
        'direction' => $direction,
        'peer'      => $peer !== '' ? substr($peer, 0, 32) : null,
        'body'      => mb_substr((string) $body, 0, 1000),
        'status'    => $status !== '' ? substr($status, 0, 48) : null,
        'raw'       => $raw !== '' ? substr((string) $raw, 0, 4000) : null,
    ));
}

function mz_sms_activate() {
    mz_sms_ensure_table();
}
register_activation_hook(__FILE__, 'mz_sms_activate');

/* ======================================================================
 * ابزارها
 * ==================================================================== */

/** تبدیل شماره به قالب 09xxxxxxxxx؛ در صورت نامعتبری رشتهٔ خالی برمی‌گرداند. */
function mz_sms_normalize_phone($phone) {
    $phone = trim((string) $phone);
    $phone = str_replace(
        array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'),
        array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'),
        $phone
    );
    $phone = preg_replace('/[\s\-().]/', '', $phone);
    if (preg_match('/^09\d{9}$/', $phone)) {
        return $phone;
    }
    if (preg_match('/^98\d{10}$/', $phone)) {
        return '0' . substr($phone, 2);
    }
    if (preg_match('/^9\d{9}$/', $phone)) {
        return '0' . $phone;
    }
    return '';
}

/** پرکردن قالب پیامک با متغیرها. */
function mz_sms_fill_template($tpl, $data) {
    $map = array(
        '{name}'     => isset($data['name']) ? $data['name'] : '',
        '{phone}'    => isset($data['phone']) ? $data['phone'] : '',
        '{interest}' => isset($data['interest']) ? $data['interest'] : '',
        '{message}'  => isset($data['message']) ? mb_substr((string) $data['message'], 0, 200) : '',
        '{site}'     => get_bloginfo('name'),
        '{newline}'  => "\n",
    );
    $text = strtr((string) $tpl, $map);
    return trim(preg_replace("/\n{3,}/", "\n\n", $text));
}

/* ======================================================================
 * ارسال پیامک
 * ==================================================================== */

/**
 * ارسال از طریق وب‌سرویس مانوچ.
 *
 * @return array|WP_Error پاسخ API در موفقیت، خطای WP_Error در شکست.
 */
function mz_sms_send($to, $text) {
    $token = mz_sms_get('token');
    $line  = mz_sms_get('line');
    $to    = mz_sms_normalize_phone($to);

    if ($to === '') {
        return new WP_Error('bad_phone', 'شمارهٔ مقصد معتبر نیست.');
    }
    if ($token === '' || $line === '') {
        return new WP_Error('not_configured', 'توکن یا خط پیامک در تنظیمات پیامک تنظیم نشده است.');
    }
    $text = trim((string) $text);
    if ($text === '') {
        return new WP_Error('empty_text', 'متن پیامک خالی است.');
    }

    $response = wp_remote_post(MZ_SMS_API . '/messages', array(
        'timeout' => 20,
        'headers' => array(
            'Authorization' => 'Bearer ' . $token,
            'Content-Type'  => 'application/json',
        ),
        'body'    => wp_json_encode(array(
            'to'   => array($to),
            'text' => $text,
            'line' => $line,
        )),
    ));

    if (is_wp_error($response)) {
        mz_sms_log('out', $to, $text, 'transport-error', $response->get_error_message());
        return $response;
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $json = json_decode($body, true);

    if ($code >= 200 && $code < 300) {
        $status = is_array($json) && isset($json['status']) ? (string) $json['status'] : 'accepted';
        mz_sms_log('out', $to, $text, $status, $body);
        return is_array($json) ? $json : array('status' => $status);
    }

    $msg = is_array($json) && isset($json['message']) ? $json['message'] : ('HTTP ' . $code);
    mz_sms_log('out', $to, $text, 'error-' . $code, $body);
    return new WP_Error('api_error', 'خطای وب‌سرویس پیامک: ' . $msg);
}

/* ======================================================================
 * پیامک‌های خودکار — اتصال به فرم تماس (action از قالب)
 * ==================================================================== */

function mz_sms_on_contact($data) {
    $data = is_array($data) ? $data : array();

    // اعلان به مدیر
    if (mz_sms_get('notify_admin') === '1') {
        $admin = mz_sms_get('admin_phone');
        if ($admin !== '') {
            mz_sms_send($admin, mz_sms_fill_template(mz_sms_get('tpl_admin'), $data));
        }
    }

    // پاسخ خودکار به فرستنده
    if (mz_sms_get('auto_reply') === '1') {
        $reply_to = isset($data['phone']) ? mz_sms_normalize_phone($data['phone']) : '';
        if ($reply_to !== '') {
            mz_sms_send($reply_to, mz_sms_fill_template(mz_sms_get('tpl_reply'), $data));
        }
    }
}
add_action('mz_contact_received', 'mz_sms_on_contact');

/* ======================================================================
 * وب‌هوک‌های ورودی (امضاشده با X-Manooch-Signature)
 * ==================================================================== */

function mz_sms_verify_signature($raw, $signature) {
    $key = mz_sms_get('sign_key');
    if ($key === '' || $signature === '' || $raw === '') {
        return false;
    }
    $signature = trim($signature);
    if (stripos($signature, 'sha256=') === 0) {
        $signature = substr($signature, 7);
    }
    $expected = hash_hmac('sha256', $raw, $key);
    return hash_equals($expected, $signature);
}

function mz_sms_webhook_guard(WP_REST_Request $req) {
    $sig = (string) $req->get_header('x-manooch-signature');
    if (!mz_sms_verify_signature($req->get_body(), $sig)) {
        return new WP_Error('bad_signature', 'امضا نامعتبر است.', array('status' => 403));
    }
    return null;
}

function mz_sms_webhook_inbound(WP_REST_Request $req) {
    $guard = mz_sms_webhook_guard($req);
    if (is_wp_error($guard)) {
        return $guard;
    }
    $data = $req->get_json_params();
    if (!is_array($data)) {
        $data = array();
    }
    $from = isset($data['from']) ? (string) $data['from'] : (isset($data['sender']) ? (string) $data['sender'] : '');
    $text = isset($data['text']) ? (string) $data['text'] : (isset($data['message']) ? (string) $data['message'] : '');
    mz_sms_log('in', $from, $text, 'inbound', $req->get_body());
    return rest_ensure_response(array('ok' => true));
}

function mz_sms_webhook_event(WP_REST_Request $req) {
    $guard = mz_sms_webhook_guard($req);
    if (is_wp_error($guard)) {
        return $guard;
    }
    $event = sanitize_key($req->get_param('event'));
    $data  = $req->get_json_params();
    $text  = '';
    if (is_array($data)) {
        if (isset($data['text'])) {
            $text = (string) $data['text'];
        } elseif (isset($data['to'])) {
            $text = is_array($data['to']) ? implode(',', $data['to']) : (string) $data['to'];
        }
    }
    mz_sms_log('event', '', $text, 'event:' . $event, $req->get_body());
    return rest_ensure_response(array('ok' => true));
}

function mz_sms_register_routes() {
    register_rest_route('mahmood-sms/v1', '/status', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            return array(
                'ok'      => true,
                'version' => MZ_SMS_VERSION,
                'line'    => (bool) mz_sms_get('line'),
                'token'   => (bool) mz_sms_get('token'),
            );
        },
    ));
    register_rest_route('mahmood-sms/v1', '/inbound', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => 'mz_sms_webhook_inbound',
    ));
    register_rest_route('mahmood-sms/v1', '/events/(?P<event>[a-zA-Z0-9_-]+)', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => 'mz_sms_webhook_event',
    ));
}
add_action('rest_api_init', 'mz_sms_register_routes');

/* ======================================================================
 * صفحهٔ تنظیمات در پیشخوان
 * ==================================================================== */

function mz_sms_register_settings() {
    register_setting('mz_sms_group', 'mz_sms_options', 'mz_sms_sanitize');
}
add_action('admin_init', 'mz_sms_register_settings');

function mz_sms_menu() {
    add_options_page(
        'پیامک مانوچ',
        'پیامک مانوچ',
        'manage_options',
        'mz-sms',
        'mz_sms_settings_page'
    );
}
add_action('admin_menu', 'mz_sms_menu');

function mz_sms_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    mz_sms_ensure_table();
    global $wpdb;
    $test = get_transient('mz_sms_test_result');
    delete_transient('mz_sms_test_result');
    $log = $wpdb->get_results(
        "SELECT * FROM " . mz_sms_table() . " ORDER BY id DESC LIMIT 25",
        ARRAY_A
    );
    ?>
    <div class="wrap" dir="rtl">
        <h1>تنظیمات پیامک — وب‌سرویس مانوچ 📩</h1>

        <?php if (is_array($test)) : ?>
            <div class="notice <?php echo $test['ok'] ? 'notice-success' : 'notice-error'; ?>">
                <p><strong>ارسال تست:</strong> <?php echo esc_html($test['msg']); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('mz_sms_group'); ?>

            <h2>۱) اتصال به وب‌سرویس</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="mz_token">کلید وب‌سرویس (Token)</label></th>
                    <td>
                        <input type="text" class="regular-text ltr" id="mz_token" name="mz_sms_options[token]"
                               value="<?php echo esc_attr(mz_sms_get('token')); ?>" placeholder="mn_live_..." autocomplete="off">
                        <p class="description">از پنل مانوچ؛ با Bearer روی همهٔ درخواست‌ها ارسال می‌شود.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mz_line">خط پیامکی</label></th>
                    <td>
                        <input type="text" class="regular-text ltr" id="mz_line" name="mz_sms_options[line]"
                               value="<?php echo esc_attr(mz_sms_get('line')); ?>" placeholder="50002014251274">
                        <p class="description">شمارهٔ خطی که پیام‌ها با آن ارسال می‌شود (پیش‌فرض: خط نمونهٔ شما).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mz_sign">کلید امضای وب‌سرویس</label></th>
                    <td>
                        <input type="text" class="regular-text ltr" id="mz_sign" name="mz_sms_options[sign_key]"
                               value="<?php echo esc_attr(mz_sms_get('sign_key')); ?>" autocomplete="off">
                        <p class="description">برای راستی‌آزمایی پیام‌های بازگشتی (هدر <code>X-Manooch-Signature</code> = HMAC-SHA256 بدنهٔ خام).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mz_admin_phone">شمارهٔ مدیر (گیرندهٔ اعلان)</label></th>
                    <td>
                        <input type="text" class="regular-text ltr" id="mz_admin_phone" name="mz_sms_options[admin_phone]"
                               value="<?php echo esc_attr(mz_sms_get('admin_phone')); ?>" placeholder="0912..." dir="ltr">
                        <p class="description">پیامک اعلان‌های خودکار به این شماره ارسال می‌شود.</p>
                    </td>
                </tr>
            </table>

            <h2>۲) پیامک‌های خودکار</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">اعلان پیام جدید فرم تماس</th>
                    <td>
                        <label>
                            <input type="checkbox" name="mz_sms_options[notify_admin]" value="1"
                                <?php checked(mz_sms_get('notify_admin'), '1'); ?>>
                            برای شمارهٔ مدیر پیامک ارسال شود
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mz_tpl_admin">قالب اعلان مدیر</label></th>
                    <td>
                        <textarea name="mz_sms_options[tpl_admin]" id="mz_tpl_admin" rows="5" class="large-text code"><?php echo esc_textarea(mz_sms_get('tpl_admin')); ?></textarea>
                        <p class="description">متغیرها: <code>{name}</code> <code>{phone}</code> <code>{interest}</code> <code>{message}</code> <code>{site}</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">پاسخ خودکار به مشتری</th>
                    <td>
                        <label>
                            <input type="checkbox" name="mz_sms_options[auto_reply]" value="1"
                                <?php checked(mz_sms_get('auto_reply'), '1'); ?>>
                            به شمارهٔ فرم تماس، پیامک تشکر/دریافت ارسال شود
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mz_tpl_reply">قالب پاسخ خودکار</label></th>
                    <td>
                        <textarea name="mz_sms_options[tpl_reply]" id="mz_tpl_reply" rows="4" class="large-text code"><?php echo esc_textarea(mz_sms_get('tpl_reply')); ?></textarea>
                        <p class="description">همان متغیرها در دسترس‌اند.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('ذخیرهٔ تنظیمات'); ?>
        </form>

        <h2>۳) ارسال تست</h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('mz_sms_test'); ?>
            <input type="hidden" name="action" value="mz_sms_test">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="mz_test_to">شمارهٔ مقصد</label></th>
                    <td>
                        <input type="text" class="regular-text ltr" id="mz_test_to" name="test_to" placeholder="0912..." dir="ltr" required>
                        <p class="description">پیامک تست با متن ثابت ارسال می‌شود تا توکن و خط بررسی شود.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button('ارسال پیامک تست', 'secondary'); ?>
        </form>

        <h2>۴) آدرس‌های بازگشتی (برای تنظیم در پنل مانوچ)</h2>
        <ul style="list-style:disc; margin-right:20px;">
            <li>پیام ورودی: <code dir="ltr"><?php echo esc_url(home_url('/wp-json/mahmood-sms/v1/inbound')); ?></code></li>
            <li>رویدادها (تحویل/خوانده‌شدن): <code dir="ltr"><?php echo esc_url(home_url('/wp-json/mahmood-sms/v1/events/delivery')); ?></code></li>
        </ul>
        <p class="description">این آدرس‌ها با هدر <code>X-Manooch-Signature</code> راستی‌آزمایی می‌شوند؛ کلید امضا را در بخش۱ وارد کنید.</p>

        <h2>۵) آخرین پیامک‌ها (۲۵ مورد اخیر)</h2>
        <table class="widefat striped" style="max-width:1000px;">
            <thead>
                <tr><th>زمان</th><th>جهت</th><th>طرف مقابل</th><th>متن</th><th>وضعیت</th></tr>
            </thead>
            <tbody>
            <?php if (empty($log)) : ?>
                <tr><td colspan="5">هنوز پیامکی ثبت نشده است.</td></tr>
            <?php else : foreach ($log as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['created_at']); ?></td>
                    <td><?php
                        echo $row['direction'] === 'out' ? 'ارسال' : ($row['direction'] === 'in' ? 'دریافت' : 'رویداد');
                    ?></td>
                    <td dir="ltr"><?php echo esc_html((string) $row['peer']); ?></td>
                    <td><?php echo esc_html(mb_substr((string) $row['body'], 0, 120)); ?></td>
                    <td dir="ltr"><?php echo esc_html((string) $row['status']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/* ارسال تست */
add_action('admin_post_mz_sms_test', function () {
    if (!current_user_can('manage_options')) {
        wp_die('دسترسی غیرمجاز.');
    }
    check_admin_referer('mz_sms_test');
    $to   = isset($_POST['test_to']) ? sanitize_text_field(wp_unslash($_POST['test_to'])) : '';
    $norm = mz_sms_normalize_phone($to);
    if ($norm === '') {
        $result = array('ok' => 0, 'msg' => 'شمارهٔ مقصد معتبر نیست (مثال: 09121234567).');
    } else {
        $sent = mz_sms_send($norm, 'پیامک تست از سایت استاد محمود ظریف — اتصال وب‌سرویس مانوچ ✔');
        if (is_wp_error($sent)) {
            $result = array('ok' => 0, 'msg' => $sent->get_error_message());
        } else {
            $st = isset($sent['status']) ? $sent['status'] : 'accepted';
            $result = array('ok' => 1, 'msg' => 'ارسال شد — وضعیت: ' . $st . ' (شناسه: ' . (isset($sent['id']) ? $sent['id'] : '—') . ')');
        }
    }
    set_transient('mz_sms_test_result', $result, 60);
    wp_safe_redirect(add_query_arg(array('page' => 'mz-sms'), admin_url('options-general.php')));
    exit;
});
