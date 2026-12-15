/** Sends JSON to an admin endpoint that changes something, with the session's CSRF token. */
export async function postJson(
  url: string,
  body: unknown,
  csrfToken: string,
  method: "POST" | "PUT" = "POST",
): Promise<Response> {
  return fetch(url, {
    method,
    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
    body: JSON.stringify(body),
  });
}

/** Our own API, so a light check of the shape is enough to catch a wrong endpoint. */
export async function readJson<T>(
  response: Response,
  isExpected: (value: unknown) => value is T,
): Promise<T> {
  if (!response.ok) throw new Error(`${response.url} answered ${response.status}`);
  const body: unknown = await response.json();
  if (!isExpected(body)) throw new Error(`${response.url} answered with an unknown shape`);
  return body;
}

/** Saves an answer of the server as a file, under the name the server gives it. */
export async function saveFile(response: Response): Promise<void> {
  if (!response.ok) throw new Error(`${response.url} answered ${response.status}`);
  const name = /filename="([^"]+)"/.exec(response.headers.get("Content-Disposition") ?? "")?.[1];
  const url = URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = name ?? "parcely";
  link.click();
  // The browser reads the file after the click, so its address has to live a little longer.
  setTimeout(() => URL.revokeObjectURL(url), 60_000);
}
