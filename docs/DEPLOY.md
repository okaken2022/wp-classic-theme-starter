# デプロイ

`.github/workflows/deploy.yml`

| きっかけ | 動き |
|---|---|
| Pull Request | ビルドと lint のみ |
| `main` への push | ビルド・lint → **Staging** に FTP デプロイ |
| Actions 画面の Run workflow で `production` を選ぶ | ビルド・lint → **Production** に FTP デプロイ |

lint かビルドが失敗したらデプロイしない。

## Secrets

Settings > Secrets and variables > Actions に登録する。手で入れる代わりに、コマンドでまとめて登録できる。

### コマンドで登録する（おすすめ）

最初の 1 回だけ GitHub CLI（gh）を入れてログインする。[公式のリリース](https://github.com/cli/cli/releases/latest)の `gh_*_macOS_universal.pkg` を入れるのが早い（`brew install gh` は古い macOS だとソースからのビルドになり時間がかかる）。

```bash
gh auth login
```

案件ごとに、テーマフォルダで次の順に行う。

1. `.env.github` に FTP の情報を入れる。`/init-theme` を実行すると空のファイルができている。無いときはひな形から作る

   ```bash
   cp .env.github.example .env.github
   ```

2. **空欄のままの行を消す**（空の値で登録・上書きされるのを防ぐため。本番が未定なら `*_PRODUCTION` の 4 行を消す）
3. ターミナルで登録する（`リポジトリ名` は案件のものに変える）

   ```bash
   gh secret set -f .env.github -R okaken2022/リポジトリ名
   ```

4. 登録された名前を確認する（値は表示されない）

   ```bash
   gh secret list -R okaken2022/リポジトリ名
   ```

5. **`.env.github` を削除する**。git とデプロイの対象からは外してあるが、WPvivid などでテーマフォルダごと移行すると、FTP の情報がサーバーに上がってしまう

本番の情報があとで決まったら、`.env.github` を作り直して本番の 4 行だけ入れ、同じ手順で登録する。書いていない項目は GitHub 側にそのまま残る。

値の入力はユーザーが行う（Claude Code は `.env.github` を読まない設定）。

#### npm run secrets を使う場合

同じ `.env.github` を読み、空欄の除外と登録後のファイル削除まで自動で行う。登録先は、そのフォルダの git remote のリポジトリ。

```bash
npm run secrets -- --dry-run         # 登録する名前の確認（値は表示しない）
npm run secrets -- --environments    # 登録。Environments（staging / production）も作る
```

- `--keep` を付けると、登録後も `.env.github` を残す
- `--environments` は production の承認者（Required reviewers）に自分を付ける。無料プランの非公開リポジトリでは付けられないので、そのときは承認なしで作られる

### 名前と値の例

| 名前 | 例 |
|---|---|
| `FTP_SERVER_STAGING` | `sv0000.xserver.jp` |
| `FTP_USERNAME_STAGING` | |
| `FTP_PASSWORD_STAGING` | |
| `FTP_SERVER_DIR_STAGING` | `/example.com/public_html/test.example.com/wp-content/themes/my_theme/` |
| `FTP_SERVER_PRODUCTION` | |
| `FTP_USERNAME_PRODUCTION` | |
| `FTP_PASSWORD_PRODUCTION` | |
| `FTP_SERVER_DIR_PRODUCTION` | `/example.com/public_html/wp-content/themes/my_theme/` |

`*_SERVER_DIR_*` の末尾の `/` は自動で補う。

## Environments

Settings > Environments に `staging` と `production` を作る。`production` に **Required reviewers** を付けると、本番デプロイの前に承認が必要になる。

## サーバーに上げないもの

`sass/`、`docs/`、`scripts/`、`.claude/`、`.github/`、`_private/`、`*.md`、`*.pdf`、`*.map`、`package*.json` など。一覧は workflow の `exclude` にある。

公開しない資料を追加するときは `_private/` に置く。新しい種類のファイルを除外したいときは `exclude` に追記する。

## 初回デプロイの注意

FTP-Deploy-Action は、サーバー上の `.ftp-deploy-sync-state.json` を見て差分だけを送る。初回はすべてのファイルを送るため時間がかかる。既存のテーマに上書きする場合は、先にサーバー側のバックアップを取る。
