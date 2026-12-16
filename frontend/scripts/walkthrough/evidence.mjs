/**
 * Commits screenshots to the pr-evidence branch, which holds nothing but screenshots, so the
 * images of a pull request never enter the history of the app. Works with git plumbing and its
 * own index, so the checked out branch, its index and its files stay as they are. Pushing the
 * branch is left to the caller.
 */

import { execFileSync } from "node:child_process";
import { mkdtempSync, rmSync } from "node:fs";
import { tmpdir } from "node:os";
import { basename, join } from "node:path";

const BRANCH = "pr-evidence";

/**
 * @param {{ cwd: string, repository: string, directory: string, files: string[] }} options
 *   repository is owner/name on GitHub, directory the folder on the branch, files local paths.
 * @returns {{ commit: string, urls: Record<string, string> }} the new commit of the branch and
 *   a link to every file by its name, pinned to that commit.
 */
export function publishEvidence({ cwd, repository, directory, files }) {
  const scratch = mkdtempSync(join(tmpdir(), "pr-evidence-"));
  const environment = { ...process.env, GIT_INDEX_FILE: join(scratch, "index") };
  const git = (...parameters) =>
    execFileSync("git", parameters, { cwd, env: environment, encoding: "utf8" }).trim();
  const tip = (reference) => {
    try {
      return git("rev-parse", "--verify", "--quiet", `${reference}^{commit}`);
    } catch {
      return null;
    }
  };

  try {
    // The branch may so far exist only on GitHub.
    const parent = tip(`refs/heads/${BRANCH}`) ?? tip(`refs/remotes/origin/${BRANCH}`);
    git("read-tree", parent ?? "--empty");
    for (const file of files) {
      const blob = git("hash-object", "-w", file);
      git("update-index", "--add", "--cacheinfo", `100644,${blob},${directory}/${basename(file)}`);
    }
    const tree = git("write-tree");
    const message = `Screenshots for ${directory}`;
    const commit = git("commit-tree", tree, ...(parent ? ["-p", parent] : []), "-m", message);
    git("update-ref", `refs/heads/${BRANCH}`, commit, ...(parent ? [parent] : []));
    const urls = Object.fromEntries(
      files.map((file) => [
        basename(file),
        `https://github.com/${repository}/blob/${commit}/${directory}/${basename(file)}?raw=true`,
      ]),
    );
    return { commit, urls };
  } finally {
    rmSync(scratch, { recursive: true, force: true });
  }
}

/**
 * The screenshots of a walkthrough as a Markdown table for the pull request: one row per step,
 * desktop next to mobile.
 * @param {{ step: string, caption: string, screen: string, file: string }[]} shots
 * @param {Record<string, string>} urls the link of every file by its name
 */
export function screenshotGallery(shots, urls) {
  const steps = [...new Map(shots.map((shot) => [shot.step, shot.caption])).entries()];
  const image = (step, screen, width) => {
    const shot = shots.find((candidate) => candidate.step === step && candidate.screen === screen);
    return shot ? `<img src="${urls[shot.file]}" width="${width}">` : "";
  };
  return [
    "| Step | Desktop | Mobile |",
    "|---|---|---|",
    ...steps.map(
      ([step, caption]) =>
        `| ${caption} | ${image(step, "desktop", 480)} | ${image(step, "mobile", 160)} |`,
    ),
  ].join("\n");
}
