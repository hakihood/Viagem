declare module "virtual:maplibre-url" {
  /** The URL of MapLibre's own file in a build, null during development. */
  const url: string | null;
  export default url;
}
