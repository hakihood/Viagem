import { useCallback, useEffect, useState } from "react";
import { type AdminSessionState, fetchSession } from "./api";

const LOGGED_OUT: AdminSessionState = { username: null, csrfToken: null, demoCredentials: null };

/**
 * The admin session as the server knows it. Null while it loads. Reload it after a
 * login or a logout.
 */
export function useAdminSession(): {
  session: AdminSessionState | null;
  reload: () => void;
} {
  const [session, setSession] = useState<AdminSessionState | null>(null);

  const reload = useCallback(() => {
    fetchSession().then(setSession, () => setSession(LOGGED_OUT));
  }, []);

  useEffect(reload, [reload]);

  return { session, reload };
}
