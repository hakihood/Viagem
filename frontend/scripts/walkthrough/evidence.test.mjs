import { execFileSync } from "node:child_process";
import { mkdtempSync, readFileSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { beforeEach, expect, test } from "vitest";
import { publishEvidence, screenshotGallery } from "./evidence.mjs";

let repository = "";
let screenshots = "";

const git = (...parameters) =>
  execFileSync("git", parameters, { cwd: repository, encoding: "utf8" }).trim();

beforeEach(() => {
  repository = mkdtempSync(join(tmpdir(), "evidence-repo-"));
  git("init", "--quiet", "--initial-branch=feature");
  git("config", "user.email", "walkthrough@example.com");
  git("config", "user.name", "Walkthrough");
  writeFileSync(join(repository, "app.txt"), "the app\n");
  git("add", "app.txt");
  git("commit", "--quiet", "-m", "The app");
  screenshots = mkdtempSync(join(tmpdir(), "evidence-shots-"));
  writeFileSync(join(screenshots, "map-desktop.png"), "first screenshot");
  writeFileSync(join(screenshots, "map-mobile.png"), "second screenshot");
});

const publish = (directory) =>
  publishEvidence({
    cwd: repository,
    repository: "owner/Repo",
    directory,
    files: ["map-desktop.png", "map-mobile.png"].map((name) => join(screenshots, name)),
  });

test("puts the screenshots on pr-evidence and links them by commit", () => {
  const { commit, urls } = publish("pr-15/head");

  expect(git("rev-parse", "pr-evidence")).toBe(commit);
  expect(git("show", `${commit}:pr-15/head/map-desktop.png`)).toBe("first screenshot");
  expect(urls).toEqual({
    "map-desktop.png": `https://github.com/owner/Repo/blob/${commit}/pr-15/head/map-desktop.png?raw=true`,
    "map-mobile.png": `https://github.com/owner/Repo/blob/${commit}/pr-15/head/map-mobile.png?raw=true`,
  });
});

test("leaves the branch, the index and the files of the checkout alone", () => {
  writeFileSync(join(repository, "app.txt"), "an unstaged change\n");
  const before = git("status", "--porcelain");

  publish("pr-15/head");

  expect(git("branch", "--show-current")).toBe("feature");
  expect(git("status", "--porcelain")).toBe(before);
  expect(readFileSync(join(repository, "app.txt"), "utf8")).toBe("an unstaged change\n");
});

test("keeps only screenshots on pr-evidence, none of the app's history", () => {
  const { commit } = publish("pr-15/head");

  expect(git("ls-tree", "-r", "--name-only", commit).split("\n")).toEqual([
    "pr-15/head/map-desktop.png",
    "pr-15/head/map-mobile.png",
  ]);
  expect(git("rev-list", "--count", commit)).toBe("1");
});

test("lays the screenshots out as a table, desktop next to mobile, in the order of the steps", () => {
  // The first two steps of a real run of run.mjs, as walkthrough.json lists them.
  const shots = [
    { step: "landing", caption: "Landing page", screen: "desktop", file: "landing-desktop.png" },
    { step: "map", caption: "The map of the okres", screen: "desktop", file: "map-desktop.png" },
    { step: "landing", caption: "Landing page", screen: "mobile", file: "landing-mobile.png" },
    { step: "map", caption: "The map of the okres", screen: "mobile", file: "map-mobile.png" },
  ];
  const urls = Object.fromEntries(shots.map(({ file }) => [file, `https://example.com/${file}`]));

  expect(screenshotGallery(shots, urls).split("\n")).toEqual([
    "| Step | Desktop | Mobile |",
    "|---|---|---|",
    '| Landing page | <img src="https://example.com/landing-desktop.png" width="480"> | <img src="https://example.com/landing-mobile.png" width="160"> |',
    '| The map of the okres | <img src="https://example.com/map-desktop.png" width="480"> | <img src="https://example.com/map-mobile.png" width="160"> |',
  ]);
});

test("adds to the screenshots already there", () => {
  const first = publish("pr-15/base");
  const second = publish("pr-15/head");

  expect(git("rev-parse", `${second.commit}^`)).toBe(first.commit);
  expect(git("ls-tree", "-r", "--name-only", second.commit).split("\n")).toHaveLength(4);
});
