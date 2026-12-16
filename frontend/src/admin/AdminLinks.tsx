import { useCallback } from "react";
import { Link } from "react-router";
import { type AdminSessionState, logOut } from "./api";
import { useAdminSession } from "./useAdminSession";

/**
 * The admin's links: "Admin" while logged out, "Dashboard" and "Odhlásit se" once logged in.
 * Positioned by the caller. The tone fits the background.
 */
export function AdminLinks(props: { tone: Tone; className?: string }) {
  const auth = useAdminSession();
  return <AdminLinksFor {...props} {...auth} />;
}

type Tone = "map" | "landing" | "page";

/** The same links for a page that already holds the session. */
export function AdminLinksFor({
  tone,
  className = "",
  session,
  reload,
}: {
  tone: Tone;
  className?: string;
  session: AdminSessionState | null;
  reload: () => void;
}) {
  const csrfToken = session?.csrfToken ?? null;
  const loggedIn = session?.username != null && csrfToken !== null;
  const logout = useCallback(() => {
    if (csrfToken !== null) void logOut(csrfToken).then(reload, reload);
  }, [csrfToken, reload]);

  if (session === null) return null;
  const look =
    tone === "map"
      ? "font-semibold text-ink [text-shadow:0_0_6px_white,0_0_3px_white]"
      : tone === "landing"
        ? "text-black/50 hover:text-black/80"
        : "";
  const link = `min-h-11 content-center px-2 underline-offset-2 hover:underline ${look}`;

  return (
    <nav aria-label="Administrace" className={`flex items-center gap-2 ${className}`}>
      {loggedIn ? (
        <>
          <Link to="/admin" className={link}>
            Dashboard
          </Link>
          <button type="button" onClick={logout} className={link}>
            Odhlásit se
          </button>
        </>
      ) : (
        <Link to="/admin" className={link}>
          Admin
        </Link>
      )}
    </nav>
  );
}
