import { Link } from "react-router";

export function LandingPage() {
  return (
    <main className="mx-auto flex min-h-full max-w-xl flex-col justify-center gap-6 p-6">
      <h1 className="text-3xl font-semibold">Mapa parcel okresu Jičín</h1>
      <p className="text-lg">Všechny parcely okresu na jedné mapě.</p>
      <Link
        to="/mapa"
        className="inline-flex min-h-11 items-center justify-center self-start rounded-full bg-ink px-6 text-lg font-medium text-paper"
      >
        Otevřít mapu
      </Link>
    </main>
  );
}
