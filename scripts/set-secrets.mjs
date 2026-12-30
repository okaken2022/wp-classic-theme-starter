#!/usr/bin/env node
/**
 * GitHub Actions の Secrets（FTP の接続情報）を .env.github からまとめて登録する
 *
 *   cp .env.github.example .env.github   # 値を入れる
 *   npm run secrets -- --dry-run         # 登録する名前だけ表示（値は出さない・GitHub にはつながない）
 *   npm run secrets                      # 登録して、成功したら .env.github を削除する
 *   npm run secrets -- --environments    # あわせて staging / production の Environments を作る
 *   npm run secrets -- --keep            # 登録後も .env.github を残す
 *
 * FTP の情報を手元に残さないため、すべて登録できたら .env.github を削除する（失敗があれば残す）。
 * 空の値は登録しない（本番の情報がまだ無いときは空欄でよい。決まったらもう一度ファイルを作って実行）。
 * 必要なもの: GitHub CLI（gh auth login 済み）。登録先はこのフォルダの git remote のリポジトリ。
 * 値は標準入力で gh に渡すので、コマンド履歴やプロセス一覧には残らない。
 */
import { spawnSync } from "node:child_process";
import { existsSync, readFileSync, rmSync } from "node:fs";
import { parseArgs } from "node:util";

const { values: args } = parseArgs({
  options: {
    "dry-run": { type: "boolean", default: false },
    environments: { type: "boolean", default: false },
    keep: { type: "boolean", default: false },
    file: { type: "string", default: ".env.github" },
  },
});

const KNOWN = [
  "FTP_SERVER_STAGING",
  "FTP_USERNAME_STAGING",
  "FTP_PASSWORD_STAGING",
  "FTP_SERVER_DIR_STAGING",
  "FTP_SERVER_PRODUCTION",
  "FTP_USERNAME_PRODUCTION",
  "FTP_PASSWORD_PRODUCTION",
  "FTP_SERVER_DIR_PRODUCTION",
];

/** KEY=VALUE 形式を読む（# でコメント、値は "..." / '...' で囲んでもよい） */
function parseEnvFile(path) {
  const result = {};
  readFileSync(path, "utf8")
    .split(/\r?\n/)
    .forEach((line, index) => {
      const trimmed = line.trim();
      if (!trimmed || trimmed.startsWith("#")) return;
      const match = trimmed.match(/^(?:export\s+)?([A-Z0-9_]+)\s*=\s*(.*)$/);
      if (!match) {
        console.error(`${path}:${index + 1} を読めません（KEY=VALUE の形にしてください）`);
        process.exit(1);
      }
      let value = match[2];
      const quoted = value.match(/^(["'])(.*)\1$/);
      value = quoted ? quoted[2] : value.replace(/\s+#.*$/, "").trim();
      result[match[1]] = value;
    });
  return result;
}

const gh = (ghArgs, options = {}) => spawnSync("gh", ghArgs, { encoding: "utf8", ...options });

if (!existsSync(args.file)) {
  console.error(`${args.file} がありません。テンプレートをコピーして値を入れてください:\n  cp .env.github.example ${args.file}`);
  process.exit(1);
}

const values = parseEnvFile(args.file);

const unknown = Object.keys(values).filter((name) => !KNOWN.includes(name));
if (unknown.length) {
  console.error(`知らない名前があります（打ち間違い？）: ${unknown.join(", ")}`);
  process.exit(1);
}

const toSet = KNOWN.filter((name) => values[name]);
const skipped = KNOWN.filter((name) => !values[name]);

if (args["dry-run"]) {
  console.log("dry-run：登録しません（GitHub にはつながず、登録する名前だけ表示）");
  toSet.forEach((name) => console.log(`  登録予定: ${name}`));
  skipped.forEach((name) => console.log(`  空欄のため未登録: ${name}`));
  process.exit(0);
}

if (gh(["--version"]).status !== 0) {
  console.error("GitHub CLI（gh）が見つかりません。インストールしてから gh auth login でログインしてください。");
  process.exit(1);
}
if (gh(["auth", "status"]).status !== 0) {
  console.error("GitHub CLI にログインしていません。gh auth login を実行してください。");
  process.exit(1);
}

const repo = gh(["repo", "view", "--json", "nameWithOwner", "--jq", ".nameWithOwner"]);
if (repo.status !== 0) {
  console.error("このフォルダの GitHub リポジトリが分かりません（git remote を確認してください）。\n" + repo.stderr);
  process.exit(1);
}
const repoName = repo.stdout.trim();
console.log(`登録先: ${repoName}`);

let failed = 0;
for (const name of toSet) {
  const result = gh(["secret", "set", name, "--repo", repoName], { input: values[name] });
  if (result.status === 0) {
    console.log(`  登録: ${name}`);
  } else {
    failed++;
    console.error(`  失敗: ${name}\n${result.stderr}`);
  }
}
skipped.forEach((name) => console.log(`  空欄のため未登録: ${name}`));

/* Environments（staging / production）を作る。production には自分を承認者に付ける */
if (args.environments) {
  const userId = gh(["api", "user", "--jq", ".id"]).stdout.trim();

  const staging = gh(["api", "-X", "PUT", `repos/${repoName}/environments/staging`]);
  console.log(staging.status === 0 ? "  Environment: staging を作成" : `  Environment staging の作成に失敗\n${staging.stderr}`);

  const production = gh(["api", "-X", "PUT", `repos/${repoName}/environments/production`, "--input", "-"], {
    input: JSON.stringify({ reviewers: [{ type: "User", id: Number(userId) }] }),
  });
  if (production.status === 0) {
    console.log("  Environment: production を作成（承認者: 自分）");
  } else {
    // 無料プランの非公開リポジトリでは承認者（Required reviewers）を付けられない
    const plain = gh(["api", "-X", "PUT", `repos/${repoName}/environments/production`]);
    console.log(
      plain.status === 0
        ? "  Environment: production を作成（承認者は付けられませんでした。プランが対応していない可能性があります）"
        : `  Environment production の作成に失敗\n${plain.stderr}`,
    );
  }
}

if (failed) {
  console.error(`\n${failed} 件失敗しました。${args.file} は残してあります。`);
  process.exit(1);
}

if (args.keep) {
  console.log(`\n完了。${args.file} は残しています（FTP の情報が入っているので、不要になったら削除してください）。`);
} else {
  rmSync(args.file);
  console.log(`\n完了。FTP の情報を手元に残さないため ${args.file} を削除しました。`);
}
console.log("GitHub の Settings > Secrets and variables > Actions で名前を確認できます。");
