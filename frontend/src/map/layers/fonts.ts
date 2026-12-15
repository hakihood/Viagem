/**
 * Fonts for map labels. MapLibre draws text from glyph files, which we serve ourselves from
 * public/fonts, so the map needs no outside service. Only the Latin ranges are there,
 * enough for Czech names and parcel numbers.
 */
export const GLYPHS = "/fonts/{fontstack}/{range}.pbf";

export const REGULAR = ["Noto Sans Regular"];
export const MEDIUM = ["Noto Sans Medium"];
