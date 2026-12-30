---
name: init-theme
description: このスターターから新規案件のテーマを立ち上げる（テーマ名・プレフィックスの一括置換、配色トークン、Local の URL、デプロイ設定）。テンプレートから作った直後に一度だけ使う。
disable-model-invocation: true
---

# 新規案件の初期化

## 1. ユーザーに聞く（まとめて 1 回で）

- サイト名（例: 株式会社サンプル）
- テーマのスラッグ（英小文字とアンダースコア。例: `sample_corp`）。テーマフォルダ名と関数プレフィックスになる
- Local のサイト URL（Local アプリでサイトを開いたときにブラウザに表示される URL。例: `http://sample-corp.local`、localhost モードなら `http://localhost:10010`）
- メインカラー・アクセントカラー（分からなければ後回しでよい）

## 2. 置換スクリプトを実行

```bash
node scripts/init-theme.mjs --name "<サイト名>" --slug <slug>
```

`starter_theme` / `starter-theme` / `STARTER_THEME` / `Starter Theme` がまとめて置き換わる。README.md の 1 行目のタイトルと `package.json` の `description` もサイト名で書き換わる（このスキルのフォルダと `scripts/init-theme.mjs` は置換しない）。実行後に `grep -rn "starter" --exclude-dir=node_modules --exclude-dir=init-theme --exclude=init-theme.mjs .` で取り残しがないか確認する。

## 3. 個別に設定する

- `.claude/launch.json` の `url` を Local のサイト URL にする。Local アプリでサイトの **Open site** を押したときの URL をそのまま使う。Local が **localhost モード**だと `http://localhost:<port>` になり、`*.local` のドメインは使えない（ポートはサイトごとに違う）
- `sass/abstracts/_variables.scss` の `$color-primary` / `$color-accent` などを更新する
- `inc/setup.php` の `starter_theme_nav_items()`（置換後のプレフィックス）をサイトマップに合わせる
- `inc/enqueue.php` の Google Fonts をデザインのフォントに合わせ、`$font-family-*` も揃える

## 4. ビルドして確認

```bash
npm ci
npm run build
npm run lint
```

## 5. ユーザーに残りの作業を伝える

- Claude Code は**テーマのフォルダを開いて**使う（親フォルダで開くと `.claude/settings.json` の hooks や skills が読み込まれない）

- Local の `wp-content/themes/<slug>/` にこのリポジトリを置き、管理画面でテーマを有効化する
- FTP 自動デプロイの登録：作成済みの `.env.github` に FTP の情報を入れ、空欄の行を消し、ターミナルで `gh secret set -f .env.github -R okaken2022/<リポジトリ名>` を実行する（リポジトリ名は `git remote` で調べ、実際の名前を入れたコマンドを伝える。要 `gh auth login`）。登録できたら `.env.github` を削除する。値の入力はユーザーが行い、Claude は `.env.github` を読まない
- テスト環境・本番では `docs/SECURITY.md` の「テスト環境・本番で行うこと（移行後）」を実施する
