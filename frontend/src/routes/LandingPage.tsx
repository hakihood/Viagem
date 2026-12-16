import {
  lazy,
  type ReactNode,
  type RefObject,
  Suspense,
  useCallback,
  useEffect,
  useRef,
  useState,
} from "react";
import { Link } from "react-router";
import { AdminLinks } from "../admin/AdminLinks";
import { formatDataDate, fetchDatasets } from "../datasets";
import { fetchMosaicFacts, type MosaicFacts } from "../landing/mosaic";
import { HEIGHT_EXAGGERATION } from "../landing/story";
import { useStillness } from "../landing/useStillness";
import { SceneBoundary } from "../terrain/SceneBoundary";
import { buttonClass, MapIcon } from "../ui/Button";
import { useFirstInput } from "../ui/useFirstInput";
import { downloadMap, warmUpMap } from "../map/warmMap";
import { loadMapPage } from "./loadMapPage";

// three.js is most of this page's JavaScript and loads only here and in the 3D preview of a parcel.
const LandingScene = lazy(async () => import("../landing/LandingScene"));

const whole = new Intl.NumberFormat("cs-CZ");

/** Calls back once the page is drawn and the browser has nothing else to do. */
function whenIdle(callback: () => void): () => void {
  if ("requestIdleCallback" in window) {
    const handle = requestIdleCallback(callback, { timeout: 3000 });
    return () => cancelIdleCallback(handle);
  }
  const timer = setTimeout(callback, 300);
  return () => clearTimeout(timer);
}

/** The facts of the mosaic, asked for only once the page itself is on the screen. */
function useMosaicFacts(): { facts: MosaicFacts | null; date: string | null } {
  const [facts, setFacts] = useState<MosaicFacts | null>(null);
  const [date, setDate] = useState<string | null>(null);
  useEffect(() => {
    const request = new AbortController();
    const cancel = whenIdle(() => {
      // Before the first import there is neither, and the page does without them.
      fetchMosaicFacts(request.signal).then(setFacts, () => undefined);
      fetchDatasets(request.signal).then(
        ({ ruian }) => setDate(ruian?.date ?? null),
        () => undefined,
      );
    });
    return () => {
      cancel();
      request.abort();
    };
  }, []);
  return { facts, date };
}

export function LandingPage() {
  const story = useRef<HTMLDivElement>(null);
  const still = useStillness();
  const { facts, date } = useMosaicFacts();
  // Building the scene holds up the main thread, so it starts once a person is on the page.
  const sceneWanted = useFirstInput();
  const [drawn, setDrawn] = useState(false);
  const onDrawn = useCallback(() => setDrawn(true), []);
  const lastStep = useRef<HTMLDivElement>(null);
  useMapAhead(drawn, lastStep);

  return (
    <main ref={story} className="relative">
      <AdminLinks className="fixed top-3 right-3 z-20" />
      {/* The scene stays in place while the story scrolls over it. */}
      <div
        aria-hidden="true"
        data-testid="landing-scene"
        data-drawn={drawn}
        className={`pointer-events-none fixed inset-0 transition-opacity duration-700 motion-reduce:transition-none ${drawn ? "" : "opacity-0"}`}
      >
        {facts !== null && sceneWanted && (
          <SceneBoundary>
            <Suspense>
              {/* A new scene when the wish for stillness changes, so it starts over from its first view. */}
              <LandingScene
                key={String(still)}
                bounds={facts.bounds}
                story={story}
                still={still}
                onDrawn={onDrawn}
              />
            </Suspense>
          </SceneBoundary>
        )}
      </div>

      <div className="relative">
        <Step first>
          <h1 className="text-[2.5rem] font-semibold text-balance sm:text-[3.25rem]">
            Mapa parcel okresu Jičín
          </h1>
          <p className="mt-4 text-xl">Všechny parcely okresu na jedné mapě.</p>
          <p className="mt-2 text-xl">Klepněte na parcelu a uvidíte její výměru a druh pozemku.</p>
        </Step>
        <Step>
          <h2 className="text-[2.125rem] font-semibold">
            {facts === null ? "Mozaika parcel" : `${whole.format(facts.parcels)} parcel`}
          </h2>
          <p className="mt-3 text-xl">
            Mozaika je nakreslená ze skutečných parcel. Barva ukazuje druh pozemku.
          </p>
          {facts !== null && (
            <p className="mt-2 text-xl">
              Počet obcí je {whole.format(facts.municipalities)}, katastrálních území{" "}
              {whole.format(facts.cadastralAreas)}.
            </p>
          )}
        </Step>
        <Step>
          <h2 className="text-[2.125rem] font-semibold">
            {facts === null
              ? "Zemědělská půda"
              : `Zemědělská půda tvoří ${Math.round((facts.farmlandArea / facts.area) * 100)} % výměry parcel`}
          </h2>
          <p className="mt-3 text-xl">
            Počítáme do ní ornou půdu, chmelnice, vinice, zahrady, ovocné sady a trvalé travní
            porosty.
          </p>
        </Step>
        <Step>
          <h2 className="text-[2.125rem] font-semibold">Kopce a údolí</h2>
          <p className="mt-3 text-xl">
            Terén vychází z výškového modelu ČÚZK. Výšky jsou tady {HEIGHT_EXAGGERATION}× zvětšené,
            aby kopce vynikly.
          </p>
          <p className="mt-2 text-xl">Na mapě si terén zapnete tlačítkem 3D.</p>
        </Step>
        <Step ref={lastStep}>
          <h2 className="text-[2.125rem] font-semibold">Vlastníte tu parcelu?</h2>
          <p className="mt-3 text-xl">Najděte ji na mapě a nabídněte ji Viagemu k prodeji.</p>
          <p className="mt-6 text-base">
            {date === null
              ? "Parcely ČÚZK, terén Mapterhorn."
              : `Parcely ČÚZK k ${formatDataDate(date)}, terén Mapterhorn.`}{" "}
            <Link to="/zdroje-dat" className="inline-flex min-h-11 items-center underline">
              Zdroje dat
            </Link>
          </p>
        </Step>
      </div>

      {/* The one button of the page, always within reach of a thumb. */}
      <div className="fixed inset-x-0 bottom-0 flex flex-col items-center gap-2 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:items-start sm:px-12 sm:pb-10">
        <Link
          to="/mapa"
          className={buttonClass("primary", "shadow-lg")}
          onPointerEnter={warmUpMap}
          onTouchStart={warmUpMap}
          onFocus={warmUpMap}
        >
          <MapIcon />
          Otevřít mapu
        </Link>
        {drawn && (
          <p className="text-xs">
            ČÚZK{date === null ? "" : `, ${date.slice(0, 4)}`} · © Mapterhorn
          </p>
        )}
      </div>
    </main>
  );
}

/**
 * Gets the map ready while the story is read. MapLibre is fetched once the scene is drawn,
 * which costs the screen nothing. The map is built once the last screen holds still, because
 * building it holds up the main thread and would stall the scene mid scroll.
 */
function useMapAhead(sceneDrawn: boolean, lastStep: RefObject<HTMLElement | null>) {
  useEffect(() => {
    if (sceneDrawn)
      return whenIdle(() => {
        downloadMap();
        void loadMapPage();
      });
    return undefined;
  }, [sceneDrawn]);
  useEffect(() => {
    const step = lastStep.current;
    if (step === null) return undefined;
    let inView = false;
    let timer: ReturnType<typeof setTimeout> | undefined;
    const settle = () => {
      clearTimeout(timer);
      if (inView) timer = setTimeout(warmUpMap, STILL_FOR_MS);
    };
    const observer = new IntersectionObserver(
      ([entry]) => {
        inView = entry?.isIntersecting ?? false;
        settle();
      },
      { threshold: 0.6 },
    );
    observer.observe(step);
    window.addEventListener("scroll", settle, { passive: true });
    return () => {
      observer.disconnect();
      window.removeEventListener("scroll", settle);
      clearTimeout(timer);
    };
  }, [lastStep]);
}

/** How long the page must not scroll before the map is built behind it. */
const STILL_FOR_MS = 400;

/** One screen of the story. Its text stays readable over the scene. */
function Step({
  children,
  first = false,
  ref,
}: {
  children: ReactNode;
  first?: boolean;
  ref?: RefObject<HTMLDivElement | null>;
}) {
  return (
    <section
      ref={ref}
      className={`flex h-svh flex-col p-4 sm:justify-center sm:px-12 ${first ? "pt-12 sm:pt-4" : "pt-8 sm:pt-4"}`}
    >
      {/* A soft patch of the page's colour behind the text, blurred so it has no edge. */}
      <div className="relative isolate max-w-lg p-1 before:absolute before:-inset-8 before:-z-10 before:rounded-[3rem] before:bg-paper/75 before:blur-2xl">
        {children}
      </div>
    </section>
  );
}
