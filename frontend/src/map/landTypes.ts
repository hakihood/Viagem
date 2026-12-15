/**
 * Druhy pozemku as the ČÚZK code list SC_D_POZEMKU names them, with their colour on the map.
 * The source is in docs/zdroje-dat.md. Code 8, an older trvalý travní porost, is no longer valid.
 */
interface LandType {
  code: number;
  name: string;
  color: string;
}

export const LAND_TYPES: readonly [LandType, ...LandType[]] = [
  { code: 2, name: "orná půda", color: "#ead9a8" },
  { code: 3, name: "chmelnice", color: "#c3c76f" },
  { code: 4, name: "vinice", color: "#b99cc4" },
  { code: 5, name: "zahrada", color: "#b5d99c" },
  { code: 6, name: "ovocný sad", color: "#8fc47f" },
  { code: 7, name: "trvalý travní porost", color: "#d3e6b1" },
  { code: 10, name: "lesní pozemek", color: "#7ba678" },
  { code: 11, name: "vodní plocha", color: "#93c3de" },
  { code: 13, name: "zastavěná plocha a nádvoří", color: "#d99a86" },
  { code: 14, name: "ostatní plocha", color: "#cdc8be" },
];

/** The colour of a code we do not know yet. */
export const UNKNOWN_LAND_TYPE_COLOR = "#ffffff";
