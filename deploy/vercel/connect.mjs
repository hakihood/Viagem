// Signs in to Vercel, links this folder to the project viagem and hands over the database
// password from ~/.viagem/supabase.env. The password is never printed.
//
//   node deploy/vercel/connect.mjs
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { homedir } from "node:os";
import { join } from "node:path";

const scope = "dai-duongs-projects-b0caac18";
const settings = readFileSync(join(homedir(), ".viagem", "supabase.env"), "utf8");
const password = /^DB_PASSWORD=(.+)$/m.exec(settings)?.[1];
if (!password) {
  throw new Error("DB_PASSWORD is missing in ~/.viagem/supabase.env");
}

function vercel(args, input) {
  const { status } = spawnSync(`npx --yes vercel@latest ${args}`, {
    shell: true,
    input,
    stdio: [input === undefined ? "inherit" : "pipe", "inherit", "inherit"],
  });
  if (status !== 0) {
    throw new Error(`vercel ${args} failed`);
  }
}

if (spawnSync("npx --yes vercel@latest whoami", { shell: true }).status !== 0) {
  vercel("login");
}
vercel(`link --yes --scope ${scope} --project viagem`);
vercel(`env add DB_PASSWORD --environment production --sensitive --force --yes --scope ${scope}`, password);
console.log("\nHotovo. Aplikace je připravená k nasazení.");
