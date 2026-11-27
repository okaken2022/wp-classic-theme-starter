# SEO・計測

テーマに入れてあるものと、公開前に各環境で行うことをまとめる。
タイトル・説明文・OGP・canonical は **SEO SIMPLE PACK** に任せ、テーマでは出力しない（二重に出さないため）。

| 部品 | 場所 | 使わないとき |
|---|---|---|
| FAQ 構造化データ | `inc/seo.php` の `starter_theme_faq_jsonld()` | 呼ばなければ何も出ない |
| 本番の noindex 警告 | `inc/seo.php`（管理画面のお知らせ） | 本番のホスト名が空なら出ない |
| GA4 とイベント | `inc/analytics.php`、`js/main.js` | 測定 ID か本番のホスト名が空なら出ない |
| 旧 URL の 301 | `inc/redirects.php` | 配列が空なら何もしない |

## 見出し（h タグ）のルール

| タグ | 使い方 |
|---|---|
| `h1` | **1 ページに 1 つ**。そのページのメインキーワードを含める（例：「ホームページ制作」）。下層ページは `template-parts/page-head` が出力する |
| `h2` | ページの大きなセクションの見出し（`section-title` パーツなど） |
| `h3` | `h2` の中の小見出し。`h2` を飛ばして `h3` を使わない |
| `h4` | 最小限。カードの中の見出しなどで、どうしても必要なときだけ |

- 見た目の大きさで選ばない。大きさは Sass のクラスで変える（`.sectionTitle` などに `h2`/`p` どちらでも付けられるようにする）
- 英字の飾り見出し（「ABOUT」など）は `h` タグにしない。`<p>` や `<span>` にして、日本語の見出しを `h2` にする
- トップページの `h1` はサイト名＋主要サービス（例：「〇〇市のホームページ制作 株式会社〇〇」）。ロゴを `h1` にするのはトップだけ

## タイトル・説明文

SEO SIMPLE PACK で設定する（プラグインを入れたら「SEO PACK > 一般設定」でタイトルの区切り文字・形式を決め、各ページの編集画面の下にある「SEO SIMPLE PACK 設定」で個別に入れる）。

| 項目 | 目安 | 書き方 |
|---|---|---|
| タイトル | 全角 30 文字前後（検索結果で切れない長さ） | 「メインキーワード＋ページの内容｜サイト名」。キーワードは前に寄せる。全ページで別の文言にする |
| 説明文（description） | 全角 80〜120 文字 | そのページで何が分かるか・誰向けか・強み。キーワードを自然に 1〜2 回。全ページで別の文言にする |
| OGP 画像 | 1200×630px | 「SEO PACK > OGP 設定」で共通の画像を入れ、主要ページは個別に |

- 20 ページ以上ある案件は、ページ一覧（URL・タイトル・説明文・メインキーワード）を表で作って、先方に確認してもらってから入れる
- お知らせ一覧・タグ一覧など、中身の薄いアーカイブは SEO SIMPLE PACK で noindex にしてよい
- テーマの `add_theme_support('title-tag')` は残す（SEO SIMPLE PACK が `<title>` を書き換えるのに使う）。`header.php` に `<title>` や `<meta name="description">` を直書きしない

## FAQ 構造化データ

画面に Q&A を表示しているページで使う。**画面に表示している内容と同じもの**を渡す（画面に無い Q&A を構造化データだけに書くのはガイドライン違反）。

```php
<?php
$faq = array(
    array('q' => '費用はどのくらいですか？', 'a' => '20 ページ程度のコーポレートサイトで〇〇万円からです。'),
    array('q' => '公開までの期間は？', 'a' => 'お打ち合わせから 2〜3 か月が目安です。'),
);
?>
<section class="l-section" id="faq">
  <?php get_template_part('template-parts/section-title', null, array('en' => 'FAQ', 'ja' => 'よくあるご質問')); ?>
  <?php foreach ($faq as $item) : ?>
    <details>
      <summary><?php echo esc_html($item['q']); ?></summary>
      <p><?php echo esc_html($item['a']); ?></p>
    </details>
  <?php endforeach; ?>
</section>
<?php starter_theme_faq_jsonld($faq); ?>
```

- 回答の HTML タグは取り除かれる（プレーンテキストで渡す）
- 公開後に [リッチリザルト テスト](https://search.google.com/test/rich-results) で URL を確認する

## GA4

1. 管理画面「設定 > 一般」の「計測（テーマ）」に入力する
   - **本番のホスト名**：`www.example.co.jp`（www の有無も本番と一致させる。URL を貼ってもホスト名だけが保存される）
   - **GA4 測定 ID**：`G-XXXXXXXXXX`
2. 本番のホストで表示したときだけ gtag が出る。テスト環境・Local・ログイン中の編集者／管理者は計測しない
3. 送るイベント（`js/main.js`）

| イベント | きっかけ | GA4 での設定 |
|---|---|---|
| `generate_lead` | Contact Form 7 の送信完了 | **キーイベントに設定する** |
| `phone_click` | `tel:` リンクのタップ | 電話の問い合わせが多い業種ならキーイベントに |
| `email_click` | `mailto:` リンクのクリック | 必要ならキーイベントに |

イベントは一度発生しないと GA4 の管理画面（管理 > イベント）に出てこない。公開後に自分で 1 回送信・タップしてから、キーイベントに設定する（テスト送信は GA4 の DebugView か「リアルタイム」で確認）。

### 送信完了ページへの移動

Contact Form 7 のショートコードを `data-thanks-url` 付きの要素で囲むと、`generate_lead` を送ってから完了ページへ移動する。GA が読み込めない環境（広告ブロックなど）でも 1.2 秒で必ず移動する。

```php
<div data-thanks-url="<?php echo starter_theme_page_url('contact/thanks'); ?>">
  <?php echo do_shortcode('[contact-form-7 id="xxxx" title="お問い合わせ"]'); ?>
</div>
```

完了ページは SEO SIMPLE PACK で noindex にする。

## 旧 URL の 301 リダイレクト

リニューアルで URL が変わるときは `inc/redirects.php` に書く。新しいサイトで **404 になる URL だけ**が対象なので、今あるページを誤って転送することはない。

```php
function starter_theme_redirect_map() {
    return array(
        'profile'              => '/company/',
        'post/夏季休業のお知らせ' => '/news/summer-holidays/',
    );
}

function starter_theme_redirect_prefix_map() {
    return array(
        'post/' => '/news/', // 移行しなかった旧ブログ記事はお知らせ一覧へ
    );
}
```

- キーは先頭・末尾の `/` なし。日本語のままでよい（デコード・小文字にしてから比べる）
- 旧 URL の一覧は、旧サイトの sitemap.xml、Search Console の「ページ」「リンク」、GA4 の上位ページから作る。被リンクの多い URL・アクセスの多い URL を優先する
- 該当ページが無いものはトップではなく**内容の近いページ**へ。どうしても無いものだけトップへ
- 公開後、主要な旧 URL を `curl -I https://www.example.co.jp/profile` で開き、`301` と `Location` を確認する
- ドメインごと変わる場合は、旧ドメイン側のサーバー（.htaccess）で新ドメインへ 301 する（テーマでは扱えない）

## 公開前チェックリスト

### 本番サーバー

- [ ] **http → https、www あり／なしの統一を 301 で**：4 通り（`http://example.co.jp` `http://www.` `https://example.co.jp` `https://www.`）がすべて 1 つに 301 で集まること。`curl -I` で確認。サーバーの「SSL 設定」「常時 SSL 化」と .htaccess で行う
- [ ] 「設定 > 一般」の WordPress アドレス・サイトアドレスが、統一した URL（https・www の有無）と一致している
- [ ] **noindex を解除**：「設定 > 表示設定」の「検索エンジンがサイトをインデックスしないようにする」を外す（本番のホスト名を入れておくと、付いたままなら管理画面に赤い警告が出る）。SEO SIMPLE PACK で全体を noindex にしていないかも確認
- [ ] **本番ドメインの配下にテスト環境・サブドメイン用のフォルダが見えないか**：`https://www.example.co.jp/test.example.co.jp/` のように、サブドメインのフォルダがメインのドメインのパスで開けてしまうと、重複コンテンツとしてインデックスされる。開けたら .htaccess で 404/403 にするか、フォルダの置き場所を分ける
- [ ] **旧 URL の転送**：`inc/redirects.php` の主要な URL を `curl -I` で確認

### 検索エンジン

- [ ] **Search Console** にドメインプロパティ（DNS の TXT レコード）で登録する。旧サイトのプロパティがあればそのまま使う
- [ ] **sitemap を送信**：Search Console の「サイトマップ」に `https://www.example.co.jp/wp-sitemap.xml`（SEO SIMPLE PACK ではなく WordPress 標準のもの。XML Sitemap 系のプラグインを入れた場合はそのプラグインの URL）
- [ ] 主要ページを Search Console の「URL 検査」でインデックス登録をリクエストする

### 計測

- [ ] **GA4**：「設定 > 一般」に本番のホスト名と測定 ID を入れ、ログアウトした状態（またはシークレットウィンドウ）で本番を開いて「リアルタイム」に出ることを確認
- [ ] **キーイベント**：テスト送信・電話タップをしてイベントを発生させ、`generate_lead`（と必要なら `phone_click`）をキーイベントに設定
- [ ] GA4 と Search Console をリンクする（GA4 の管理 > サービス間のリンク設定）
- [ ] GA4 のデータ保持期間を 14 か月にする（管理 > データの収集と修正 > データ保持）

### 表示・共有

- [ ] **タイトル・説明文**：全ページ別の文言になっている（ページ一覧の表と突き合わせる）
- [ ] **OGP**：共通の OGP 画像を設定し、[Facebook のシェアデバッガー](https://developers.facebook.com/tools/debug/) や X の投稿画面でプレビューを確認
- [ ] **ファビコン**：「外観 > カスタマイズ > サイト基本情報 > サイトアイコン」に 512×512px 以上の正方形の画像（apple-touch-icon も兼ねる）
- [ ] FAQ を載せたページを[リッチリザルト テスト](https://search.google.com/test/rich-results)で確認
- [ ] 各ページの `h1` が 1 つで、メインキーワードを含んでいる

### テスト環境

- [ ] **noindex**：「設定 > 表示設定」で「インデックスしないようにする」に✓（本番から移行し直したときに外れていないか）
- [ ] **Basic 認証**：サーバーの管理画面でかける（[SECURITY.md](./SECURITY.md)）。noindex だけでは外から見られてしまう
- [ ] 「設定 > 一般」の本番のホスト名が本番のもののまま（テスト環境のホスト名を入れると計測が混ざる）
