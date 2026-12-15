import { createContext } from "react";

/**
 * The CSRF token of the admin logged in on the map, null for the public. With it the parcel
 * detail adds the admin part.
 */
export const AdminContext = createContext<string | null>(null);
