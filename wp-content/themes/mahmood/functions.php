<?php
/**
 * Mahmoud Zarif theme — functions
 *
 * تنظیمات تم، خروجی دارایی‌ها، متادیتای SEO، دستیابی به صفحات دوره،
 * اندپوینت REST فرم تماس (ذخیره در جدول contact_messages) و بخش Customizer.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('MZ_VERSION', '1.0.0');
define('MZ_URI', get_template_directory_uri());

/* ---------- راه‌اندازی تم ---------- */
function mahmood_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
}
add_action('after_setup_theme', 'mahmood_setup');

/* تیتر صفحهٔ اصلی — دقیقاً مانند سایت استاتیک تأییدشده
   (Yoast خودش قالب دیگری می‌سازد؛ فقط صفحهٔ اصلی را بازنویسی می‌کنیم) */
add_filter('pre_get_document_title', function ($title) {
    if (is_front_page()) {
        return 'استاد محمود ظریف | استراتژیست بازارهای مالی و دوره‌های تخصصی فارکس و طلا';
    }
    return $title;
}, 999);

/* نام برند: در همهٔ خروجی‌ها، تیترها و <title> صفحات */
add_filter('pre_option_blogname', function () {
    return 'استاد محمود ظریف';
});

/* ---------- خروجی استایل و اسکریپت‌ها ---------- */
function mahmood_assets() {
    wp_enqueue_style('mahmood-style', get_stylesheet_uri(), array(),
        (int) @filemtime(get_stylesheet_directory() . '/style.css') ?: MZ_VERSION);
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
        array(),
        '6.5.2'
    );
    wp_enqueue_script('mahmood-main', MZ_URI . '/js/main.js', array(),
        (int) @filemtime(get_template_directory() . '/js/main.js') ?: MZ_VERSION, true);
    wp_localize_script('mahmood-main', 'MZ_CFG', array(
        'restUrl' => esc_url_raw(rest_url('mahmood/v1/contact')),
        'home'    => esc_url_raw(home_url('/')),
    ));
}
add_action('wp_enqueue_scripts', 'mahmood_assets');

/* ---------- متادیتای SEO (توضیح، Open Graph، JSON-LD) ---------- */
function mahmood_head_meta() {
    $desc = 'استاد محمود ظریف؛ استراتژیست و متخصص بازارهای مالی با ۱۲ سال فعالیت در فارکس و تخصص ویژه در طلا (XAU/USD). دوره‌های آموزشی فارکس، معامله‌گری طلا و منتورشیپ خصوصی.';
    $og_title = 'استاد محمود ظریف | استراتژیست بازارهای مالی';
    $og_desc = '۱۲ سال فعالیت در فارکس | متخصص طلا | دوره‌های آموزشی معامله‌گری';
    $og_image = MZ_URI . '/assets/img/mahmood-portrait.jpg';
    ?>
  <meta name="description" content="<?php echo esc_attr($desc); ?>">
  <meta name="author" content="استاد محمود ظریف">
  <meta name="keywords" content="استاد محمود ظریف, بازارهای مالی, فارکس, طلا, XAU/USD, استراتژیست, دوره فارکس, دوره طلا, آموزش معامله‌گری">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fa_IR">
  <meta property="og:title" content="<?php echo esc_attr($og_title); ?>">
  <meta property="og:description" content="<?php echo esc_attr($og_desc); ?>">
  <meta property="og:image" content="<?php echo esc_url($og_image); ?>">
  <meta name="theme-color" content="#050607">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Person",
    "name": "استاد محمود ظریف",
    "jobTitle": "استراتژیست و متخصص بازارهای مالی",
    "knowsAbout": ["فارکس", "معاملات طلا", "XAU/USD", "تحلیل بازارهای مالی", "مدیریت ریسک"],
    "description": "۱۲ سال فعالیت حرفه‌ای در بازارهای مالی فارکس، تخصص ویژه در معاملات طلا و برگزاری دوره‌های آموزشی معامله‌گری."
  }
  </script>
    <?php
}
add_action('wp_head', 'mahmood_head_meta', 1);

/* ---------- لینک صفحات دوره ---------- */
function mahmood_course_url($slug) {
    $page = get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url('/#courses');
}

/* ---------- فرم تماس: جدول پیام‌ها ---------- */
function mahmood_contact_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'contact_messages';
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS {$table} (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        interest VARCHAR(120) DEFAULT NULL,
        message TEXT NOT NULL,
        ip VARCHAR(45) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_created (created_at),
        KEY idx_ip (ip)
    ) {$charset};";
    $wpdb->query($sql); // idempotent — IF NOT EXISTS
    return $table;
}

function mahmood_blen($s) {
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}

function mahmood_contact_response($payload, $status) {
    return new WP_REST_Response($payload, $status);
}

function mahmood_contact_handler($req) {
    global $wpdb;
    $table = mahmood_contact_table();

    $data = $req->get_json_params();
    if (!is_array($data)) {
        $data = array();
    }

    // honeypot: ربات‌ها فیلد پنهان را پر می‌کنند — پاسخ موفق بدون ذخیره
    if (!empty($data['website'])) {
        return mahmood_contact_response(array('ok' => true), 200);
    }

    $name     = trim(isset($data['name']) ? (string) $data['name'] : '');
    $phone    = trim(isset($data['phone']) ? (string) $data['phone'] : '');
    $interest = trim(isset($data['interest']) ? (string) $data['interest'] : '');
    $message  = trim(isset($data['message']) ? (string) $data['message'] : '');

    if (mahmood_blen($name) < 2 || mahmood_blen($name) > 100) {
        return mahmood_contact_response(array('ok' => false, 'error' => 'invalid_name'), 422);
    }
    if (mahmood_blen($message) < 2 || mahmood_blen($message) > 4000) {
        return mahmood_contact_response(array('ok' => false, 'error' => 'invalid_message'), 422);
    }
    if (mahmood_blen($interest) > 120) {
        $interest = '';
    }

    // تبدیل ارقام فارسی/عربی تلفن به لاتین و اعتبارسنجی
    $phone = str_replace(
        array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'),
        array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'),
        $phone
    );
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{5,20}$/', $phone)) {
        $phone = '';
    }

    $ip = $req->get_header('x-forwarded-for');
    if ($ip) {
        $ip = trim(explode(',', $ip)[0]);
    } else {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    }
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : '';

    // محدودیت ارسال: حداکثر ۵ پیام در ۱۰ دقیقه از هر IP
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE ip = %s AND created_at > (NOW() - INTERVAL 10 MINUTE)",
        $ip
    ));
    if ((int) $count >= 5) {
        return mahmood_contact_response(array('ok' => false, 'error' => 'rate_limited'), 429);
    }

    $inserted = $wpdb->insert($table, array(
        'name'       => $name,
        'phone'      => $phone !== '' ? $phone : null,
        'interest'   => $interest !== '' ? $interest : null,
        'message'    => $message,
        'ip'         => $ip,
        'user_agent' => $ua !== '' ? $ua : null,
    ));
    if ($inserted === false) {
        return mahmood_contact_response(array('ok' => false, 'error' => 'server_error'), 500);
    }

    // اتصال به پلاگین پیامک (mahmood-sms): اعلان مدیر + پاسخ خودکار
    do_action('mz_contact_received', array(
        'name'     => $name,
        'phone'    => $phone,
        'interest' => $interest,
        'message'  => $message,
    ));

    return mahmood_contact_response(array('ok' => true), 200);
}

function mahmood_register_routes() {
    register_rest_route('mahmood/v1', '/contact', array(
        'methods'             => 'POST',
        'callback'            => 'mahmood_contact_handler',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'mahmood_register_routes');

/* ---------- Customizer: اطلاعات تماس و متن هیرو ---------- */
function mz_info_fields() {
    return array(
        'mz_telegram_url'    => array('لینک تلگرام', 'url', 'https://t.me/mahmoodzarif'),
        'mz_telegram_handle' => array('آیدی تلگرام', 'text', '@mahmoodzarif'),
        'mz_instagram_url'   => array('لینک اینستاگرام', 'url', 'https://www.instagram.com/mahmoodzarif/'),
        'mz_instagram_handle'=> array('آیدی اینستاگرام', 'text', '@mahmoodzarif'),
        'mz_email'           => array('ایمیل', 'email', 'info@mahmoodzarif.com'),
        'mz_hero_lead'       => array('متن معرفی هیرو (HTML مجاز)', 'textarea',
            'با <strong>۱۲ سال فعالیت مستمر</strong> در بازار فارکس، تخصص اصلی من معاملهٔ <strong>طلا (XAU/USD)</strong> است؛ جایی که تجربه، انضباط و مدیریت ریسک به هم می‌رسند. حالا این تجربه را در قالب <strong>دوره‌های آموزشی</strong> در اختیار شما می‌گذارم.'),
    );
}

/* پیش‌فرض‌ها برای خروجی عادی سایت: get_theme_mod مقادیر add_setting را
   (که مال سفارشی‌ساز است) برنمی‌گرداند و فیلتر theme_mod_{$name} را روی
   پیش‌فرضِ false اعمال می‌کند — اینجا وقتی مقداری ذخیره نشده، مقدیر
   پیش‌فرضِ خودمان را می‌گذاریم و مقدار موجود را دست نمی‌زنیم. */
foreach (mz_info_fields() as $mz_id => $mz_f) {
    add_filter("theme_mod_{$mz_id}", function ($value) use ($mz_f) {
        return ($value === false || $value === '' || $value === null) ? $mz_f[2] : $value;
    });
}

function mahmood_customize($wp_customize) {
    $wp_customize->add_section('mz_info', array(
        'title'    => 'اطلاعات تماس و هدر سایت',
        'priority' => 30,
    ));

    $fields = mz_info_fields();

    $sanitizers = array(
        'url'     => 'esc_url_raw',
        'text'    => 'sanitize_text_field',
        'email'   => 'sanitize_email',
        'textarea'=> 'wp_kses_post',
    );

    foreach ($fields as $id => $f) {
        $wp_customize->add_setting($id, array(
            'default'           => $f[2],
            'sanitize_callback' => $sanitizers[$f[1]],
        ));
        $wp_customize->add_control($id, array(
            'label'   => $f[0],
            'section' => 'mz_info',
            'type'    => $f[1] === 'email' ? 'text' : $f[1],
        ));
    }
}
add_action('customize_register', 'mahmood_customize');
