<?php
/**
 * Google アナリティクス 4（GA4）
 *
 * 使い方（docs/SEO.md「GA4」）
 * - 「設定 > 一般」の「GA4 測定 ID」と「本番のホスト名」を入れる。どちらかが空なら何も出力しない
 * - 本番のホストで表示したときだけ gtag を出す（テスト環境・Local のアクセスを混ぜない）
 * - ログイン中の編集者・管理者（edit_posts 権限）のアクセスは計測しない
 *
 * 送るイベント（送信処理は js/main.js。gtag が無ければ何もしない）
 * - generate_lead：Contact Form 7 の送信完了 → GA4 で「キーイベント」に設定する
 * - phone_click  ：電話番号（tel:）のタップ
 * - email_click  ：メールアドレス（mailto:）のクリック
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * GA4 の測定 ID（形式が正しくなければ空文字）
 */
function starter_theme_ga4_id() {
    $id = strtoupper(trim((string) get_option('starter_theme_ga4_id', '')));
    return preg_match('/^G-[A-Z0-9]+$/', $id) ? $id : '';
}

/**
 * このアクセスを計測するか
 */
function starter_theme_ga4_should_track() {
    if ('' === starter_theme_ga4_id() || is_admin() || current_user_can('edit_posts')) {
        return false;
    }
    return starter_theme_is_production();
}

/**
 * gtag の読み込み（<head> のできるだけ上）
 */
function starter_theme_ga4_tag() {
    if (!starter_theme_ga4_should_track()) {
        return;
    }
    $id = starter_theme_ga4_id();
    ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($id); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '<?php echo esc_js($id); ?>');
</script>
    <?php
}
add_action('wp_head', 'starter_theme_ga4_tag', 1);

/* ---------------------------------------------------------------------
 * 「設定 > 一般」に入力欄を追加
 * ------------------------------------------------------------------- */
function starter_theme_sanitize_ga4_id($value) {
    $value = strtoupper(trim((string) $value));
    return preg_match('/^G-[A-Z0-9]+$/', $value) ? $value : '';
}

// https://www.example.co.jp/ と貼り付けられてもホスト名だけにする
function starter_theme_sanitize_host($value) {
    $value = strtolower(trim((string) $value));
    if ('' === $value) {
        return '';
    }
    $host = wp_parse_url(false === strpos($value, '//') ? '//' . $value : $value, PHP_URL_HOST);
    return is_string($host) ? $host : '';
}

function starter_theme_register_analytics_settings() {
    register_setting('general', 'starter_theme_ga4_id', array(
        'type'              => 'string',
        'sanitize_callback' => 'starter_theme_sanitize_ga4_id',
        'default'           => '',
    ));
    register_setting('general', 'starter_theme_production_host', array(
        'type'              => 'string',
        'sanitize_callback' => 'starter_theme_sanitize_host',
        'default'           => '',
    ));

    add_settings_section('starter_theme_analytics', '計測（テーマ）', '__return_false', 'general');

    add_settings_field('starter_theme_production_host', '本番のホスト名', 'starter_theme_render_production_host_field', 'general', 'starter_theme_analytics', array('label_for' => 'starter_theme_production_host'));
    add_settings_field('starter_theme_ga4_id', 'GA4 測定 ID', 'starter_theme_render_ga4_id_field', 'general', 'starter_theme_analytics', array('label_for' => 'starter_theme_ga4_id'));
}
add_action('admin_init', 'starter_theme_register_analytics_settings');

function starter_theme_render_production_host_field() {
    printf(
        '<input type="text" id="starter_theme_production_host" name="starter_theme_production_host" value="%s" class="regular-text" placeholder="www.example.co.jp"><p class="description">%s</p>',
        esc_attr(starter_theme_production_host()),
        esc_html('このホスト名で表示したときだけ GA4 を出します（テスト環境・Local では出しません）。www の有無も一致させてください。')
    );
}

function starter_theme_render_ga4_id_field() {
    printf(
        '<input type="text" id="starter_theme_ga4_id" name="starter_theme_ga4_id" value="%s" class="regular-text" placeholder="G-XXXXXXXXXX"><p class="description">%s</p>',
        esc_attr((string) get_option('starter_theme_ga4_id', '')),
        esc_html('Google アナリティクスの測定 ID。ログイン中の編集者・管理者のアクセスは計測しません。空欄なら何も出力しません。')
    );
}
