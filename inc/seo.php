<?php
/**
 * SEO まわりの部品（docs/SEO.md）
 *
 * タイトル・説明文・OGP・canonical は SEO SIMPLE PACK に任せ、テーマでは出力しない。
 * ここに置くのは、プラグインでは入れにくいものだけ。
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * FAQPage の構造化データ（JSON-LD）を出力する
 *
 * 画面に表示している Q&A と同じ内容を渡すこと（画面に無い Q&A を構造化データだけに書かない）。
 *
 *   $faq = array(
 *       array('q' => '費用はどのくらいですか？', 'a' => '20 ページ程度で〇〇万円からです。'),
 *   );
 *   // 画面の Q&A を $faq から出力したあと
 *   starter_theme_faq_jsonld($faq);
 *
 * @param array<int, array{q: string, a: string}> $items
 */
function starter_theme_faq_jsonld($items) {
    $entities = array();
    foreach ((array) $items as $item) {
        $question = isset($item['q']) ? trim(wp_strip_all_tags((string) $item['q'])) : '';
        $answer   = isset($item['a']) ? trim(wp_strip_all_tags((string) $item['a'])) : '';
        if ('' === $question || '' === $answer) {
            continue;
        }
        $entities[] = array(
            '@type'          => 'Question',
            'name'           => $question,
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text'  => $answer,
            ),
        );
    }
    if (!$entities) {
        return;
    }

    $json = wp_json_encode(
        array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $entities,
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
    );

    // JSON_HEX_TAG で < > をエスケープ済みのため </script> で抜けられない
    echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * 本番なのに「検索エンジンがサイトをインデックスしないようにする」が付いたままなら管理画面で知らせる
 * （テスト環境から移行したときの付け忘れ・外し忘れ対策）
 */
function starter_theme_noindex_notice() {
    if (!current_user_can('manage_options') || !starter_theme_is_production() || '0' !== (string) get_option('blog_public')) {
        return;
    }
    printf(
        '<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
        esc_html('本番サイトが検索エンジンにインデックスされない設定になっています。'),
        esc_url(admin_url('options-reading.php')),
        esc_html('設定 > 表示設定 で外してください')
    );
}
add_action('admin_notices', 'starter_theme_noindex_notice');
