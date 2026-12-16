import { type ReactNode, useCallback } from "react";

/** The head of every content of the right panel: the title, a line under it and the close button. */
export function PanelHeader({
  title,
  children,
  closeLabel,
  onClose,
}: {
  title: ReactNode;
  children?: ReactNode;
  closeLabel: string;
  onClose: () => void;
}) {
  return (
    <header className="flex items-start justify-between gap-2">
      <div className="min-w-0">
        <h2 className="text-xl font-semibold">{title}</h2>
        {children}
      </div>
      <button
        type="button"
        onClick={onClose}
        aria-label={closeLabel}
        className="-mt-1 -mr-2 flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-2xl hover:bg-black/10"
      >
        ×
      </button>
    </header>
  );
}

/**
 * Takes a parcel out of a list. Shows on hover of its row (the row needs the class "group"),
 * always on a touch screen, which cannot hover.
 */
export function RemoveParcelButton({
  id,
  number,
  onRemove,
}: {
  id: number;
  number: string;
  onRemove: (id: number) => void;
}) {
  const remove = useCallback(() => onRemove(id), [id, onRemove]);
  return (
    <button
      type="button"
      onClick={remove}
      aria-label={`Odebrat parcelu ${number}`}
      className="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl opacity-0 group-hover:opacity-100 hover:bg-black/10 focus-visible:opacity-100 [@media(hover:none)]:opacity-100"
    >
      ×
    </button>
  );
}
