import { useThree } from "@react-three/fiber";
import { useEffect, useMemo, useState } from "react";
import { CanvasTexture, ShaderMaterial, SRGBColorSpace } from "three";
import { OrbitControls } from "three/addons/controls/OrbitControls.js";
import { LAND_TYPES, UNKNOWN_LAND_TYPE_COLOR } from "../../map/landTypes";
import { mercatorX, metresPerUnit, readHeights } from "../../terrain/heights";
import { SceneCanvas } from "../../terrain/SceneCanvas";
import { type TerrainSurface, terrainSurface } from "../../terrain/surface";
import { TERRAIN_VERTEX_SHADER, terrainGeometry } from "../../terrain/terrainGeometry";
import { type Bounds, fetchParcelShape, type ParcelShape } from "../api";
import { contourInterval, heightRange, placeIn, previewBounds } from "./parcelTerrain";

/** Points of the surface along each side. */
const POINTS = 129;
/** How many times the preview stretches the heights, so that gentle slopes show. */
const EXAGGERATION = 2;
const TEXTURE_SIZE = 1024;
const CAMERA = { fov: 30, near: 0.05, far: 20 };

const whole = new Intl.NumberFormat("cs-CZ", { maximumFractionDigits: 0 });

const FRAGMENT_SHADER = /* glsl */ `
  uniform sampler2D land;
  uniform float contourSteps;
  varying vec2 place;
  varying float metres;
  varying float light;

  void main() {
    vec3 colour = texture2D(land, place).rgb * (0.4 + 0.75 * light);
    float steps = metres * contourSteps;
    float line = abs(fract(steps - 0.5) - 0.5) / max(fwidth(steps), 0.0001);
    colour *= mix(0.72, 1.0, smoothstep(0.4, 1.4, line));
    gl_FragColor = vec4(colour, 1.0);
    #include <colorspace_fragment>
  }
`;

interface Scene {
  /** One unit wide, with its heights in the same unit. */
  surface: TerrainSurface;
  image: OffscreenCanvas;
  /** Contour lines in one unit of height. */
  contourSteps: number;
  interval: number;
  lowest: number;
  highest: number;
}

function drawLand(shape: ParcelShape, bounds: Bounds, landType: number): OffscreenCanvas {
  const image = new OffscreenCanvas(TEXTURE_SIZE, TEXTURE_SIZE);
  const context = image.getContext("2d");
  if (context === null) throw new Error("The browser has no 2D canvas");
  context.fillStyle = "#e9e5db";
  context.fillRect(0, 0, TEXTURE_SIZE, TEXTURE_SIZE);
  context.beginPath();
  for (const ring of shape.coordinates) {
    for (const [index, point] of ring.entries()) {
      const [x, y] = placeIn(bounds, point);
      if (index === 0) context.moveTo(x * TEXTURE_SIZE, y * TEXTURE_SIZE);
      else context.lineTo(x * TEXTURE_SIZE, y * TEXTURE_SIZE);
    }
    context.closePath();
  }
  context.fillStyle =
    LAND_TYPES.find(({ code }) => code === landType)?.color ?? UNKNOWN_LAND_TYPE_COLOR;
  context.fill("evenodd");
  context.strokeStyle = "#1f2933";
  context.lineWidth = 5;
  context.lineJoin = "round";
  context.stroke();
  return image;
}

async function loadScene(id: number, landType: number, signal: AbortSignal): Promise<Scene> {
  const shape = await fetchParcelShape(id, signal);
  const bounds = previewBounds(shape);
  const grid = await readHeights(bounds, POINTS, POINTS, signal);
  const { lowest, highest } = heightRange(grid, bounds, shape);

  const [west, south, east, north] = bounds;
  const width = (mercatorX(east) - mercatorX(west)) * metresPerUnit((south + north) / 2);
  const least = grid.heights.reduce((value, height) => Math.min(value, height), Infinity);
  const most = grid.heights.reduce((value, height) => Math.max(value, height), -Infinity);
  const interval = contourInterval(most - least);
  // From a whole contour line, so the lines lie at round heights above the sea.
  const base = Math.floor(least / interval) * interval;
  return {
    surface: terrainSurface(
      { ...grid, heights: grid.heights.map((height) => height / width) },
      1,
      1,
      base / width,
    ),
    image: drawLand(shape, bounds, landType),
    contourSteps: width / interval,
    interval,
    lowest,
    highest,
  };
}

interface ParcelPreviewProps {
  parcelId: number;
  /** The code of its druh pozemku, for its colour. */
  landType: number;
}

/**
 * The shape of one parcel on our terrain, which the visitor can turn around. three.js and the
 * terrain load only when the visitor opens it.
 */
export default function ParcelPreview({ parcelId, landType }: ParcelPreviewProps) {
  const [scene, setScene] = useState<Scene | "failed" | null>(null);
  useEffect(() => {
    const request = new AbortController();
    loadScene(parcelId, landType, request.signal).then(setScene, () => {
      if (!request.signal.aborted) setScene("failed");
    });
    return () => request.abort();
  }, [parcelId, landType]);

  if (scene === null) return <output>Načítám terén…</output>;
  if (scene === "failed") return <output>Terén se nepodařilo načíst.</output>;
  return (
    <>
      <figure
        aria-label="Parcela na terénu ve 3D"
        className="h-64 cursor-grab overflow-hidden rounded-xl bg-paper"
      >
        <SceneCanvas camera={CAMERA}>
          <Land scene={scene} />
        </SceneCanvas>
      </figure>
      <p className="mt-2">{heightText(scene)}</p>
      <p className="mt-1 text-sm text-black/60">
        Tažením náhled otočíte. Výšky jsou v něm {EXAGGERATION}× zvětšené, vrstevnice po{" "}
        {scene.interval} m. Údaje jsou přibližné, z modelu terénu DMR 4G od ČÚZK přes Mapterhorn.
      </p>
    </>
  );
}

function heightText({ lowest, highest }: Scene): string {
  const from = whole.format(lowest);
  const to = whole.format(highest);
  return from === to
    ? `Parcela leží asi ${from} m n. m.`
    : `Parcela leží asi ${from} až ${to} m n. m.`;
}

function Land({ scene }: { scene: Scene }) {
  const { camera, gl, invalidate } = useThree();
  const geometry = useMemo(() => terrainGeometry(scene.surface), [scene]);
  const material = useMemo(() => {
    const texture = new CanvasTexture(scene.image);
    texture.colorSpace = SRGBColorSpace;
    texture.flipY = false;
    texture.anisotropy = 8;
    return new ShaderMaterial({
      vertexShader: TERRAIN_VERTEX_SHADER,
      fragmentShader: FRAGMENT_SHADER,
      uniforms: {
        land: { value: texture },
        rise: { value: EXAGGERATION },
        contourSteps: { value: scene.contourSteps },
      },
    });
  }, [scene]);

  useEffect(
    () => () => {
      geometry.dispose();
      material.uniforms["land"]?.value.dispose();
      material.dispose();
    },
    [geometry, material],
  );

  useEffect(() => {
    camera.position.set(0, 1.25, 1.7);
    const controls = new OrbitControls(camera, gl.domElement);
    // Scrolling belongs to the sheet around the preview.
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.minPolarAngle = 0.1;
    controls.maxPolarAngle = 1.45;
    const draw = () => invalidate();
    controls.addEventListener("change", draw);
    controls.update();
    invalidate();
    return () => {
      controls.removeEventListener("change", draw);
      controls.dispose();
    };
  }, [camera, gl, invalidate]);

  return <mesh geometry={geometry} material={material} />;
}
