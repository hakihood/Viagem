import { Link } from "react-router";

export function NotFoundPage() {
  return (
    <main className="mx-auto flex min-h-full max-w-xl flex-col justify-center gap-4 p-6">
      <h1 className="text-2xl font-semibold">Stránka neexistuje</h1>
      <Link to="/" className="underline">
        Zpět na úvod
      </Link>
    </main>
  );
}
