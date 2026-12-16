/** What raises the parcels in the 3D view. The price is for the admin only (ADR 0004). */
export type ParcelHeights = "none" | "area" | "price";

/** How many times the 3D map stretches the heights of the terrain. */
export const TERRAIN_EXAGGERATION = 1.5;

/** From this zoom on the parcels are raised. Farther away there are too many of them. */
export const HEIGHTS_FROM_ZOOM = 14;
