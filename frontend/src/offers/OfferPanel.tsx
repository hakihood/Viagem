import { type ChangeEvent, type FormEvent, type ReactNode, useCallback, useState } from "react";
import { Link } from "react-router";
import { PanelHeader, RemoveParcelButton } from "../map/PanelParts";
import { deletionLink, submitOffer, type OfferContact, type SubmitResult } from "./api";
import { CONSENT_TEXT } from "./consent";
import { isReadyToSend, type OfferSelection, parseShare, totalArea } from "./offerSelection";

const squareMetres = new Intl.NumberFormat("cs-CZ");

function formatArea(area: number): string {
  return `${squareMetres.format(area)} m²`;
}

const FIELD_ERRORS: Record<string, string> = {
  parcels: "Některou z parcel neznáme. Vyberte parcely znovu.",
  share: "Podíl zapište zlomkem, například 1/4.",
  name: "Vyplňte jméno.",
  email: "E-mail nevypadá správně.",
  phone: "Telefon nevypadá správně.",
  contact: "Vyplňte e-mail nebo telefon.",
  consent: "Bez souhlasu nabídku poslat nejde.",
};

const TOO_MANY = "Z tohoto připojení přišlo hodně nabídek. Zkuste to prosím za hodinu.";
const FAILED = "Nabídku se nepodařilo odeslat. Zkuste to prosím znovu.";

const buttonClass =
  "flex min-h-11 cursor-pointer items-center justify-center rounded-full bg-ink px-6 font-medium text-paper hover:bg-ink/85 disabled:cursor-default disabled:opacity-40";
const secondaryClass =
  "flex min-h-11 cursor-pointer items-center justify-center rounded-full px-6 underline hover:bg-black/5";

interface OfferPanelProps {
  selection: OfferSelection;
  onShareChange: (id: number, share: string) => void;
  onRemove: (id: number) => void;
  /** Ends the selection mode. */
  onClose: () => void;
  /** Called once the offer is sent, so the map stops selecting. */
  onSent: () => void;
}

/**
 * The nabídka k prodeji in the right panel: the selected parcels with their výměra
 * and podíl, then the contact and consent, then the confirmation with the private link.
 */
export function OfferPanel({
  selection,
  onShareChange,
  onRemove,
  onClose,
  onSent,
}: OfferPanelProps) {
  const [step, setStep] = useState<"parcels" | "contact">("parcels");
  const [token, setToken] = useState<string | null>(null);
  const toContact = useCallback(() => setStep("contact"), []);
  const toParcels = useCallback(() => setStep("parcels"), []);
  const sent = useCallback(
    (deletionToken: string) => {
      setToken(deletionToken);
      onSent();
    },
    [onSent],
  );

  if (token !== null) return <Confirmation token={token} onClose={onClose} />;

  return (
    <article aria-label="Nabídka k prodeji" className="flex flex-col gap-4">
      <PanelHeader title="Nabídka k prodeji" closeLabel="Zrušit nabídku" onClose={onClose}>
        <p className="text-sm text-black/60">
          {step === "parcels"
            ? "Klepnutím do mapy vyberte své parcely. Druhým klepnutím parcelu z výběru odeberete."
            : "Kontakt, na kterém vám Viagem pošle nabídku."}
        </p>
      </PanelHeader>
      {step === "parcels" ? (
        <SelectedParcels
          selection={selection}
          onShareChange={onShareChange}
          onRemove={onRemove}
          onNext={toContact}
        />
      ) : (
        <ContactForm selection={selection} onBack={toParcels} onSent={sent} />
      )}
    </article>
  );
}

function SelectedParcels({
  selection,
  onShareChange,
  onRemove,
  onNext,
}: {
  selection: OfferSelection;
  onShareChange: (id: number, share: string) => void;
  onRemove: (id: number) => void;
  onNext: () => void;
}) {
  const changeShare = useCallback(
    (event: ChangeEvent<HTMLInputElement>) =>
      onShareChange(Number(event.target.dataset["parcel"]), event.target.value),
    [onShareChange],
  );
  return (
    <>
      {selection.length === 0 ? (
        <p>Zatím nemáte vybranou žádnou parcelu.</p>
      ) : (
        <ul aria-label="Vybrané parcely" className="flex flex-col gap-3">
          {selection.map((parcel) => {
            const valid = parseShare(parcel.share).valid;
            const inputId = `share-${parcel.id}`;
            return (
              <li key={parcel.id} className="group flex flex-wrap items-end justify-between gap-2">
                <div className="flex-1">
                  <span className="block font-semibold">{parcel.number}</span>
                  <span className="text-sm">{formatArea(parcel.area)}</span>
                </div>
                <div className="flex flex-col">
                  <label htmlFor={inputId} className="text-sm">
                    Podíl {parcel.number}
                  </label>
                  <input
                    id={inputId}
                    value={parcel.share}
                    data-parcel={parcel.id}
                    onChange={changeShare}
                    placeholder="celá parcela"
                    inputMode="numeric"
                    aria-invalid={!valid}
                    aria-describedby={valid ? undefined : `${inputId}-error`}
                    className="min-h-11 w-36 rounded-lg border border-black/20 bg-white px-3"
                  />
                  {!valid && (
                    <span id={`${inputId}-error`} className="text-sm text-red-700">
                      {FIELD_ERRORS["share"]}
                    </span>
                  )}
                </div>
                <RemoveParcelButton id={parcel.id} number={parcel.number} onRemove={onRemove} />
              </li>
            );
          })}
        </ul>
      )}
      {selection.length > 0 && (
        <p>
          Celkem {selection.length} {selection.length === 1 ? "parcela" : "parcel"},{" "}
          {formatArea(totalArea(selection))}
        </p>
      )}
      <p className="text-sm text-black/60">
        Vlastníte jen spoluvlastnický podíl? Zapište ho zlomkem, například 1/4. Prázdné pole znamená
        celou parcelu.
      </p>
      <button
        type="button"
        onClick={onNext}
        disabled={!isReadyToSend(selection)}
        className={buttonClass}
      >
        Pokračovat
      </button>
    </>
  );
}

function ContactForm({
  selection,
  onBack,
  onSent,
}: {
  selection: OfferSelection;
  onBack: () => void;
  onSent: (token: string) => void;
}) {
  const [contact, setContact] = useState<OfferContact>({
    name: "",
    email: "",
    phone: "",
    website: "",
  });
  const [errors, setErrors] = useState<string[]>([]);
  const [sending, setSending] = useState(false);

  const change = useCallback((event: ChangeEvent<HTMLInputElement>) => {
    const { name, value } = event.target;
    setContact((current) => ({ ...current, [name]: value }));
  }, []);

  const send = useCallback(
    (event: FormEvent) => {
      event.preventDefault();
      setSending(true);
      const parcels = selection.map((parcel) => {
        const parsed = parseShare(parcel.share);
        return { id: parcel.id, share: parsed.valid ? parsed.share : parcel.share };
      });
      void submitOffer(parcels, contact)
        .catch((): SubmitResult => ({ ok: false, reason: "failed" }))
        .then((result) => {
          setSending(false);
          if (result.ok) onSent(result.deletionToken);
          else if (result.reason === "invalid") setErrors(result.fields);
          else if (result.reason === "too_many") setErrors([TOO_MANY]);
          else setErrors([FAILED]);
        });
    },
    [selection, contact, onSent],
  );

  return (
    <form onSubmit={send} className="flex flex-col gap-3">
      <Field label="Jméno" htmlFor="offer-name">
        <input
          id="offer-name"
          value={contact.name}
          name="name"
          onChange={change}
          required
          autoComplete="name"
          className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
        />
      </Field>
      <Field label="E-mail" htmlFor="offer-email">
        <input
          id="offer-email"
          type="email"
          value={contact.email}
          name="email"
          onChange={change}
          autoComplete="email"
          className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
        />
      </Field>
      <Field label="Telefon" htmlFor="offer-phone">
        <input
          id="offer-phone"
          type="tel"
          value={contact.phone}
          name="phone"
          onChange={change}
          autoComplete="tel"
          className="min-h-11 rounded-lg border border-black/20 bg-white px-3"
        />
      </Field>
      <p className="text-sm text-black/60">Stačí e-mail, nebo telefon.</p>
      {/* The honeypot: hidden from people and screen readers, filled in only by bots. */}
      <div aria-hidden="true" className="absolute -left-[9999px] h-px w-px overflow-hidden">
        <label htmlFor="offer-website">Web</label>
        <input
          id="offer-website"
          tabIndex={-1}
          autoComplete="off"
          value={contact.website}
          name="website"
          onChange={change}
        />
      </div>
      <label className="flex min-h-11 items-start gap-3">
        <input type="checkbox" required className="mt-1 size-5 shrink-0 cursor-pointer" />
        <span>
          {CONSENT_TEXT}{" "}
          <Link
            to="/ochrana-osobnich-udaju"
            target="_blank"
            className="cursor-pointer underline hover:text-black/70"
          >
            Jak s údaji zacházíme
          </Link>
        </span>
      </label>
      {errors.length > 0 && (
        <ul role="alert" className="text-red-700">
          {errors.map((error) => (
            <li key={error}>{FIELD_ERRORS[error] ?? error}</li>
          ))}
        </ul>
      )}
      <button type="submit" disabled={sending} className={buttonClass}>
        Odeslat nabídku
      </button>
      <button type="button" onClick={onBack} className={secondaryClass}>
        Zpět k parcelám
      </button>
    </form>
  );
}

function Field({
  label,
  htmlFor,
  children,
}: {
  label: string;
  htmlFor: string;
  children: ReactNode;
}) {
  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={htmlFor}>{label}</label>
      {children}
    </div>
  );
}

function Confirmation({ token, onClose }: { token: string; onClose: () => void }) {
  const link = deletionLink(window.location.origin, token);
  const [copied, setCopied] = useState(false);
  const copy = useCallback(() => {
    void navigator.clipboard.writeText(link).then(() => setCopied(true));
  }, [link]);
  return (
    <article aria-label="Nabídka odeslána" className="flex flex-col gap-4">
      <h2 className="text-xl font-semibold">Děkujeme, nabídka je odeslaná</h2>
      <p>
        Viagem se na vaše parcely podívá a ozve se vám s konkrétní nabídkou. Cenu neurčuje automat,
        nabídku připraví člověk.
      </p>
      <div className="flex flex-col gap-2 rounded-lg bg-black/5 p-3">
        <p>Tímto soukromým odkazem nabídku kdykoli smažete. Uložte si ho, zobrazíme ho jen teď.</p>
        <a href={link} className="cursor-pointer break-all underline hover:text-black/70">
          {link}
        </a>
        <button type="button" onClick={copy} className={secondaryClass}>
          {copied ? "Odkaz zkopírován" : "Zkopírovat odkaz"}
        </button>
      </div>
      <button type="button" onClick={onClose} className={buttonClass}>
        Zpět na mapu
      </button>
    </article>
  );
}
