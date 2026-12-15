/**
 * Checks the production profile (compose.yaml with compose.prod.yaml) as Docker Compose resolves it.
 * Run on the host: node --test tests/deployment
 */

import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { test } from "node:test";
import { fileURLToPath } from "node:url";

const ROOT = join(dirname(fileURLToPath(import.meta.url)), "../..");

/** Resolves the production profile with the given variables and nothing from the shell or .env. */
function productionConfig(variables) {
  const result = spawnSync(
    "docker",
    [
      "compose",
      "--env-file",
      "/dev/null",
      "-f",
      "compose.yaml",
      "-f",
      "compose.prod.yaml",
      "config",
      "--format",
      "json",
    ],
    {
      cwd: ROOT,
      encoding: "utf8",
      env: { PATH: process.env.PATH, HOME: process.env.HOME, ...variables },
    },
  );
  return {
    ok: result.status === 0,
    stderr: result.stderr,
    config: result.status === 0 ? JSON.parse(result.stdout) : null,
  };
}

test("production never runs in demo mode, even when the environment asks for it", () => {
  const { config } = productionConfig({ DB_PASSWORD: "secret", APP_DEMO: "1" });
  assert.equal(config.services.app.environment.APP_DEMO, "0");
  assert.equal(config.services.scheduler.environment.APP_DEMO, "0");
});

test("production refuses to start without its own database password", () => {
  const { ok, stderr } = productionConfig({});
  assert.equal(ok, false);
  assert.match(stderr, /DB_PASSWORD/);
});

test("with a domain the app publishes HTTPS and serves that domain", () => {
  const { config } = productionConfig({ DB_PASSWORD: "secret", DOMAIN: "parcely.example.cz" });
  const app = config.services.app;
  assert.equal(app.environment.SERVER_NAME, "parcely.example.cz");
  assert.deepEqual(
    app.ports.map(({ published, target, protocol }) => `${published}:${target}/${protocol}`),
    ["80:80/tcp", "443:443/tcp", "443:443/udp"],
  );
  // Caddy keeps the certificates in /data of the container.
  assert.ok(app.volumes.some(({ source, target }) => source === "caddy-data" && target === "/data"));
});

/** The JSON config Caddy makes of docker/Caddyfile with the given SERVER_NAME, in the app's base image. */
function adaptedCaddyfile(serverName) {
  const image = /^FROM (dunglas\/frankenphp:\S+) AS php-base$/m.exec(
    readFileSync(join(ROOT, "Dockerfile"), "utf8"),
  )[1];
  const environment = serverName === undefined ? [] : ["-e", `SERVER_NAME=${serverName}`];
  const result = spawnSync(
    "docker",
    [
      "run",
      "--rm",
      ...environment,
      "-v",
      `${join(ROOT, "docker/Caddyfile")}:/etc/frankenphp/Caddyfile:ro`,
      image,
      "frankenphp",
      "adapt",
      "--config",
      "/etc/frankenphp/Caddyfile",
    ],
    { encoding: "utf8" },
  );
  assert.equal(result.status, 0, result.stderr);
  return JSON.parse(result.stdout);
}

test("Caddy serves the domain over HTTPS with an automatic certificate", () => {
  const server = Object.values(adaptedCaddyfile("parcely.example.cz").apps.http.servers)[0];
  assert.deepEqual(server.listen, [":443"]);
  assert.deepEqual(server.routes[0].match, [{ host: ["parcely.example.cz"] }]);
  // No tls block and no automatic_https switch: Caddy gets the certificate itself.
  assert.equal(server.automatic_https, undefined);
});

test("Caddy answers plain HTTP on port 80 without a domain, as in development", () => {
  const server = Object.values(adaptedCaddyfile(undefined).apps.http.servers)[0];
  assert.deepEqual(server.listen, [":80"]);
});
