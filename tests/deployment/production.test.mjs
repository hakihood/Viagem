/**
 * Checks the production profile (compose.yaml with compose.prod.yaml) as Docker Compose resolves it.
 * Run on the host: node --test tests/deployment
 */

import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { existsSync, readFileSync } from "node:fs";
import { devNull } from "node:os";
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
      devNull,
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

test("the scheduled RÚIAN jobs take the okres from one setting, okres Jičín by default", () => {
  const defaults = productionConfig({ DB_PASSWORD: "secret" }).config.services;
  assert.equal(defaults.app.environment.RUIAN_DISTRICT, "3604");
  assert.equal(defaults.scheduler.environment.RUIAN_DISTRICT, "3604");
  const other = productionConfig({ DB_PASSWORD: "secret", RUIAN_DISTRICT: "3603" }).config.services;
  assert.equal(other.scheduler.environment.RUIAN_DISTRICT, "3603");
  const crontab = readFileSync(join(ROOT, "docker/scheduler/crontab"), "utf8");
  assert.doesNotMatch(crontab, /--district/);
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

/**
 * The JSON config Caddy makes of a Caddyfile of the repository with the given variables,
 * in the app's base image, whose Caddy has the standard modules too.
 */
function adaptedCaddyfile(serverName, { file = "docker/Caddyfile", variables = {} } = {}) {
  const image = /^FROM (dunglas\/frankenphp:\S+) AS php-base$/m.exec(
    readFileSync(join(ROOT, "Dockerfile"), "utf8"),
  )[1];
  const environment = Object.entries({
    ...variables,
    ...(serverName === undefined ? {} : { SERVER_NAME: serverName }),
  }).flatMap(([name, value]) => ["-e", `${name}=${value}`]);
  // Docker would mount a missing file as a new empty directory.
  assert.ok(existsSync(join(ROOT, file)), `${file} is missing`);
  const result = spawnSync(
    "docker",
    [
      "run",
      "--rm",
      ...environment,
      "-v",
      `${join(ROOT, file)}:/etc/frankenphp/Caddyfile:ro`,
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

test("the Homebrew Caddyfile sends the API to PHP-FPM and serves the built frontend", () => {
  const server = Object.values(
    adaptedCaddyfile(undefined, {
      file: "deploy/homebrew/Caddyfile",
      variables: { APP_ROOT: "/opt/viagem" },
    }).apps.http.servers,
  )[0];
  const config = JSON.stringify(server);
  assert.deepEqual(server.listen, [":8080"]);
  assert.match(config, /"dial":"127\.0\.0\.1:9000"/);
  assert.match(config, /"root":"\/opt\/viagem\/public"/);
  assert.match(config, /"root":"\/opt\/viagem\/frontend\/dist"/);
});

test("the Homebrew Caddyfile serves HTTPS once a domain is set", () => {
  const server = Object.values(
    adaptedCaddyfile("parcely.example.cz", {
      file: "deploy/homebrew/Caddyfile",
      variables: { APP_ROOT: "/opt/viagem" },
    }).apps.http.servers,
  )[0];
  assert.deepEqual(server.listen, [":443"]);
});
