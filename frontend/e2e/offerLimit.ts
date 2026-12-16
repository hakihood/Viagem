import { execFileSync } from "node:child_process";

/**
 * Forgets the recorded offer attempts, so a rerun of the saleOffer journey does not hit the
 * limit of 5 offers per IP address and hour. The app keeps its limit and has no way to reset it
 * over HTTP: this deletes the rows in the database of the Compose stack the journeys run
 * against (COMPOSE_PROJECT_NAME selects it), as the `e2e:data` script reaches the stack.
 */
export function resetOfferLimit(): void {
  const project = process.env.COMPOSE_PROJECT_NAME;
  if (project === undefined || project === "" || project === "viagem") {
    throw new Error(
      "resetOfferLimit deletes rows in a Compose stack. Set COMPOSE_PROJECT_NAME to your own " +
        "test stack, it must not be unset or the default stack viagem.",
    );
  }
  execFileSync(
    "docker",
    [
      "compose",
      "exec",
      "-T",
      "db",
      "sh",
      "-c",
      'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "DELETE FROM sale_offer_attempt"',
    ],
    { stdio: "pipe" },
  );
}
