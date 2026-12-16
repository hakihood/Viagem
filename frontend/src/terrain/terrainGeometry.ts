import { BufferAttribute, BufferGeometry } from "three";
import type { TerrainSurface } from "./surface";

export function terrainGeometry(surface: TerrainSurface): BufferGeometry {
  const geometry = new BufferGeometry();
  geometry.setAttribute("position", new BufferAttribute(surface.position, 3));
  geometry.setAttribute("uv", new BufferAttribute(surface.uv, 2));
  geometry.setAttribute("height", new BufferAttribute(surface.height, 1));
  geometry.setAttribute("slope", new BufferAttribute(surface.slope, 2));
  geometry.setIndex(new BufferAttribute(surface.index, 1));
  return geometry;
}

/** Lifts the surface of terrainSurface by `rise` and lights it from the north west, as maps do. */
export const TERRAIN_VERTEX_SHADER = /* glsl */ `
  attribute float height;
  attribute vec2 slope;
  uniform float rise;
  varying vec2 place;
  varying float metres;
  varying float light;

  void main() {
    place = uv;
    metres = height;
    vec3 normal = normalize(vec3(-slope.x * rise, 1.0, -slope.y * rise));
    light = dot(normal, normalize(vec3(-1.0, 1.4, -1.0)));
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position.x, height * rise, position.z, 1.0);
  }
`;
