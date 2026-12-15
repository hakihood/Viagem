import { createRoot, extend } from "@react-three/fiber";
import { type ReactNode, useLayoutEffect, useRef, useState } from "react";
import { Mesh } from "three";

// Only what our scenes use as elements. The Canvas of React Three Fiber registers all of
// three.js, so the browser would download all of it.
extend({ Mesh });

interface SceneCanvasProps {
  children: ReactNode;
  /**
   * The vertical field of view in degrees, and the nearest and farthest distance drawn.
   * Must keep its identity between renders.
   */
  camera: { fov: number; near: number; far: number };
}

/**
 * A three.js scene that fills its parent. It draws a frame only when one is asked for with
 * invalidate(), so a still scene costs nothing. Leaving it disposes the renderer and frees the
 * WebGL context. Without WebGL it throws, for the SceneBoundary around it.
 */
export function SceneCanvas({ children, camera }: SceneCanvasProps) {
  const container = useRef<HTMLDivElement>(null);
  const root = useRef<ReturnType<typeof createRoot>>(null);
  const [error, setError] = useState<Error | null>(null);
  if (error !== null) throw error;

  useLayoutEffect(() => {
    const parent = container.current;
    if (parent === null) return undefined;
    // A canvas gives its WebGL context once, so every mount makes its own canvas.
    const canvas = document.createElement("canvas");
    canvas.className = "block size-full";
    parent.append(canvas);
    const created = createRoot(canvas);

    const configure = () => {
      const { width, height, top, left } = parent.getBoundingClientRect();
      created
        .configure({
          flat: true,
          frameloop: "demand",
          dpr: [1, 2],
          camera,
          size: { width, height, top, left },
        })
        .catch((reason: unknown) =>
          setError(reason instanceof Error ? reason : new Error("The scene cannot be drawn")),
        );
    };
    configure();
    const resize = new ResizeObserver(configure);
    resize.observe(parent);
    root.current = created;
    return () => {
      root.current = null;
      resize.disconnect();
      created.unmount();
      canvas.remove();
    };
  }, [camera]);

  // After the effect above, so the first children go into a configured root.
  useLayoutEffect(() => {
    root.current?.render(children);
  }, [children]);

  return <div ref={container} className="size-full" />;
}
