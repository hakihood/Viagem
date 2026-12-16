import { useFrame, useThree } from "@react-three/fiber";
import { type RefObject, useEffect, useMemo, useRef, useState } from "react";
import {
  type BufferGeometry,
  Color,
  DataTexture,
  LinearFilter,
  LinearMipmapLinearFilter,
  MathUtils,
  type Mesh,
  PerspectiveCamera,
  ShaderMaterial,
  SRGBColorSpace,
} from "three";
import type { Bounds } from "../parcels/api";
import { SceneCanvas } from "../terrain/SceneCanvas";
import { TERRAIN_VERTEX_SHADER, terrainGeometry } from "../terrain/terrainGeometry";
import type { Land } from "./land";
import type { LandAnswer } from "./landWorker";
import { PAPER } from "./mosaic";
import { HEIGHT_EXAGGERATION, progressOf, storyAt } from "./story";

const FIELD_OF_VIEW = 30;
/** Below this difference in story steps the camera has arrived. */
const ARRIVED = 0.0005;

const FRAGMENT_SHADER = /* glsl */ `
  uniform sampler2D mosaic;
  uniform vec4 okres;
  uniform vec3 paper;
  uniform vec3 page;
  uniform float reveal;
  uniform float farmland;
  varying vec2 place;
  varying float light;

  void main() {
    vec2 inOkres = (place - okres.xy) / okres.zw;
    vec4 parcel = texture2D(mosaic, inOkres);
    // The mosaic unrolls from the west.
    float shown = step(0.0, inOkres.x) * step(inOkres.x, min(1.0, reveal))
      * step(0.0, inOkres.y) * step(inOkres.y, 1.0);
    vec3 colour = mix(paper, parcel.rgb, shown);
    // Farmland keeps its colour and turns a little warmer, the rest fades into the paper.
    vec3 warm = mix(colour, vec3(0.80, 0.50, 0.10), 0.35);
    vec3 highlighted = mix(mix(colour, paper, 0.8), warm, parcel.a);
    colour = mix(colour, highlighted, farmland * shown);
    colour *= 0.42 + 0.72 * light;
    // The land dissolves into the page towards the edges of the scene.
    vec2 edge = smoothstep(vec2(0.0), vec2(0.11, 0.2), min(place, 1.0 - place));
    gl_FragColor = vec4(mix(page, colour, edge.x * edge.y), 1.0);
    #include <colorspace_fragment>
  }
`;

function useLand(bounds: Bounds): Land | null {
  const [land, setLand] = useState<Land | null>(null);
  useEffect(() => {
    const worker = new Worker(new URL("./landWorker.ts", import.meta.url), { type: "module" });
    // Without the files there is no answer and the page stays as it is, only without the scene.
    worker.addEventListener("message", (event: MessageEvent<LandAnswer>) => {
      setLand(event.data);
      worker.terminate();
    });
    // oxlint-disable-next-line unicorn/require-post-message-target-origin -- a worker has no origin
    worker.postMessage(bounds);
    return () => worker.terminate();
  }, [bounds]);
  return land;
}

interface LandingSceneProps {
  /** The territory the mosaic covers. */
  bounds: Bounds;
  /** The element that scrolls past while the story is told. */
  story: RefObject<HTMLElement | null>;
  /** Draws the first view once and never moves, for visitors who asked for reduced motion. */
  still: boolean;
  /** Called after the first frame is on the screen. */
  onDrawn: () => void;
}

/**
 * The okres Jičín in 3D: our terrain with the mosaic of real parcels on it. Scrolling moves the
 * camera. Frames are drawn only while something moves and the scene is on the screen.
 */
export default function LandingScene({ bounds, story, still, onDrawn }: LandingSceneProps) {
  const land = useLand(bounds);
  if (land === null) return null;
  return (
    <SceneCanvas camera={CAMERA}>
      <Okres land={land} story={story} still={still} onDrawn={onDrawn} />
    </SceneCanvas>
  );
}

const CAMERA = { fov: FIELD_OF_VIEW, near: 0.5, far: 1000 };

interface OkresProps extends Omit<LandingSceneProps, "bounds"> {
  land: Land;
}

function Okres({ land, story, still, onDrawn }: OkresProps) {
  const invalidate = useThree((state) => state.invalidate);

  const geometry = useMemo(() => terrainGeometry(land.surface), [land]);

  const material = useMemo(() => {
    const { mosaic } = land;
    const texture = new DataTexture(mosaic.data, mosaic.width, mosaic.height);
    texture.colorSpace = SRGBColorSpace;
    texture.generateMipmaps = true;
    texture.minFilter = LinearMipmapLinearFilter;
    texture.magFilter = LinearFilter;
    texture.anisotropy = 8;
    texture.needsUpdate = true;

    return new ShaderMaterial({
      vertexShader: TERRAIN_VERTEX_SHADER,
      fragmentShader: FRAGMENT_SHADER,
      uniforms: {
        mosaic: { value: texture },
        okres: { value: land.okres },
        paper: { value: new Color(PAPER) },
        page: { value: new Color("#f5f3ee") },
        rise: { value: 0 },
        reveal: { value: 0 },
        farmland: { value: 0 },
      },
    });
  }, [land]);

  useEffect(
    () => () => {
      geometry.dispose();
      material.uniforms["mosaic"]?.value.dispose();
      material.dispose();
    },
    [geometry, material],
  );

  // What moves: the opening, from 0 to 1, and the place in the story.
  const mesh = useRef<Mesh<BufferGeometry, ShaderMaterial>>(null);
  const motionRef = useRef({ opening: 0, progress: 0, visible: true, drawn: false });

  useEffect(() => {
    const motion = motionRef.current;
    const element = story.current;
    if (element === null || still) {
      invalidate();
      return undefined;
    }
    const redraw = () => {
      if (motion.visible) invalidate();
    };
    const observer = new IntersectionObserver(([entry]) => {
      motion.visible = entry?.isIntersecting ?? true;
      redraw();
    });
    observer.observe(element);
    window.addEventListener("scroll", redraw, { passive: true });
    return () => {
      observer.disconnect();
      window.removeEventListener("scroll", redraw);
    };
  }, [story, still, invalidate]);

  useFrame(({ camera, size }, delta) => {
    const motion = motionRef.current;
    // The clock stands still between frames drawn on demand, so a first step can be long.
    const step = Math.min(delta, 1 / 20);
    const goal =
      still || story.current === null
        ? 0
        : progressOf(story.current.getBoundingClientRect(), window.innerHeight);
    motion.opening = still ? 1 : Math.min(1, motion.opening + step / 1.8);
    motion.progress = still ? 0 : MathUtils.damp(motion.progress, goal, 6, step);
    const arrived = Math.abs(motion.progress - goal) < ARRIVED;
    if (arrived) motion.progress = goal;

    const view = storyAt(motion.progress);
    const opened = 1 - (1 - motion.opening) ** 3;
    const uniforms = mesh.current?.material.uniforms ?? {};
    if (uniforms["rise"] !== undefined) uniforms["rise"].value = opened * HEIGHT_EXAGGERATION;
    if (uniforms["reveal"] !== undefined) uniforms["reveal"].value = opened * 1.01;
    if (uniforms["farmland"] !== undefined) uniforms["farmland"].value = view.farmland;

    if (camera instanceof PerspectiveCamera) {
      placeCamera(camera, view, land, size.width / size.height);
    }
    if (!motion.drawn) {
      motion.drawn = true;
      onDrawn();
    }
    if (motion.visible && (!arrived || motion.opening < 1)) invalidate();
  });

  return <mesh ref={mesh} geometry={geometry} material={material} frustumCulled={false} />;
}

/** Text lies over the left part of a wide screen and the upper part of a narrow one. */
const WIDE_SCREEN = 1.1;

function placeCamera(
  camera: PerspectiveCamera,
  view: ReturnType<typeof storyAt>,
  { width, depth }: Pick<Land, "width" | "depth">,
  aspect: number,
): void {
  const wide = aspect > WIDE_SCREEN;
  const heading = MathUtils.degToRad(view.heading);
  const tilt = MathUtils.degToRad(view.tilt);
  const halfAngle = Math.tan(MathUtils.degToRad(FIELD_OF_VIEW / 2));
  // Far enough for the okres to fit into the part of the screen without text.
  const fitted = width / (2 * halfAngle * aspect * (wide ? 0.62 : 0.94));
  const distance = fitted * view.distance;

  const x = (view.east * width) / 2;
  const z = (-view.north * depth) / 2;
  camera.position.set(
    x + Math.sin(heading) * Math.cos(tilt) * distance,
    Math.sin(tilt) * distance,
    z + Math.cos(heading) * Math.cos(tilt) * distance,
  );
  camera.lookAt(x, 0, z);
  // The same view, pushed aside for the text.
  camera.aspect = aspect;
  camera.setViewOffset(aspect, 1, wide ? -0.17 * aspect : 0, wide ? 0 : -0.16, aspect, 1);
  camera.updateProjectionMatrix();
}
