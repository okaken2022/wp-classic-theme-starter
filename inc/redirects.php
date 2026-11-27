<?php
/**
 * 旧サイトの URL → 新しい URL への 301 リダイレクト
 *
 * - 新しいサイトで 404 になる URL だけを対象にする（今あるページの URL は奪わない）
 * - 旧サイトの URL 一覧は、旧サイトの sitemap.xml・Search Console の「ページ」・GA4 の上位ページから作る
 * - 使わない案件では配列を空のままにしておけばよい（何もしない）
 *
 * キーは「先頭・末尾の / を除き、デコードした小文字のパス」。日本語の URL もそのまま書ける。
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 完全一致：旧パス => 新しいパス
 *
 * @return array<string, string>
 */
function starter_theme_redirect_map() {
    return array(
        // 'profile'            => '/company/',
        // 'blog/2024/hello'    => '/news/hello/',
        // 'post/夏季休業のお知らせ' => '/news/summer-holidays/',
    );
}

/**
 * 前方一致：旧パスの先頭 => 新しいパス（完全一致に無かったものに使う）
 *
 * @return array<string, string>
 */
function starter_theme_redirect_prefix_map() {
    return array(
        // 'post/' => '/news/', // 移行しなかった旧ブログ記事はお知らせ一覧へ
    );
}

function starter_theme_legacy_redirect() {
    if (!is_404()) {
        return;
    }

    $path = wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
    if (!is_string($path)) {
        return;
    }
    $key = mb_strtolower(trim(rawurldecode($path), '/'), 'UTF-8');
    if ('' === $key) {
        return;
    }

    $to  = null;
    $map = array();
    foreach (starter_theme_redirect_map() as $from => $dest) {
        $map[mb_strtolower(trim($from, '/'), 'UTF-8')] = $dest;
    }

    if (isset($map[$key])) {
        $to = $map[$key];
    } else {
        foreach (starter_theme_redirect_prefix_map() as $prefix => $dest) {
            $prefix = mb_strtolower(ltrim($prefix, '/'), 'UTF-8');
            if ('' !== $prefix && 0 === strpos($key, $prefix)) {
                $to = $dest;
                break;
            }
        }
    }

    if (null !== $to) {
        wp_safe_redirect(home_url($to), 301);
        exit;
    }
}
add_action('template_redirect', 'starter_theme_legacy_redirect');
