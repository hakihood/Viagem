/** The map page's code, fetched once and shared by the router and the landing page that fetches it ahead. */
let loading: ReturnType<typeof load> | null = null;

async function load() {
  return import("./MapPage");
}

export async function loadMapPage(): ReturnType<typeof load> {
  loading ??= load();
  return loading;
}
