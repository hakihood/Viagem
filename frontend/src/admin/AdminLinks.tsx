import { useCallback } from "react";
import { Link } from "react-router";
import { type AdminSessionState, logOut } from "./api";
import { useAdminSession } from "./useAdminSession";
import { buttonClass } from "../ui/Button";

/**
 * The admin's links: "Admin" while logged out, "Dashboard" and "Odhlásit se" once logged in.
 * Positioned by the caller.
 */
export function AdminLinks(props: { className?: string }) {
  const auth = useAdminSession();
  return <AdminLinksFor {...props} {...auth} />;
}

/** The same links for a page that already holds the session. */
export function AdminLinksFor({
  className = "",
  session,
  reload,
}: {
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
  // Buttons with a background stay readable over the map and over the landing pictures.
  const link = buttonClass("secondary");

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
