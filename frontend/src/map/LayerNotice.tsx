interface LayerNoticeProps {
  label: string;
  onClose: () => void;
}

/** A quiet note that an optional layer did not load. The rest of the map keeps working. */
export function LayerNotice({ label, onClose }: LayerNoticeProps) {
  return (
    <output className="flex items-center gap-2 rounded-full bg-white/90 py-1 pr-1 pl-4 text-sm shadow">
      Vrstva {label} se teď nenačetla.
      <button type="button" aria-label="Zavřít" onClick={onClose} className="size-11 rounded-full">
        ×
      </button>
    </output>
  );
}
