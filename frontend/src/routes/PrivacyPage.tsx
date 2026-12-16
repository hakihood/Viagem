import type { ReactNode } from "react";
import { Link } from "react-router";

/**
 * How the app handles personal data. The quotes of the GDPR and the address of the
 * ÚOOÚ are listed with their sources in docs/zdroje-dat.md.
 */
export function PrivacyPage() {
  return (
    <main className="mx-auto flex max-w-2xl flex-col gap-6 p-6">
      <h1 className="text-3xl font-semibold">Ochrana osobních údajů</h1>
      <Section title="Kdo údaje zpracovává">
        <p>Viagem, IČO 04817320, Praha 8.</p>
      </Section>
      <Section title="Co ukládáme">
        <p>Jen to, co sami vyplníte v nabídce k prodeji:</p>
        <ul className="list-disc pl-5">
          <li>jméno,</li>
          <li>e-mail nebo telefon,</li>
          <li>vybrané parcely a případně váš spoluvlastnický podíl,</li>
          <li>čas odeslání a verzi textu souhlasu, který jste potvrdili.</li>
        </ul>
        <p>
          Kvůli ochraně před spamem používáme otisk vaší IP adresy (SHA-256), ne adresu samotnou.
          Platí hodinu. Smaže se nejpozději při nočním úklidu, tedy do 25 hodin od odeslání.
        </p>
      </Section>
      <Section title="Proč">
        <p>
          Abychom se na vaše parcely podívali a poslali vám konkrétní nabídku na výkup. Údaje nikomu
          dalšímu nepředáváme a e-maily z aplikace neposíláme.
        </p>
      </Section>
      <Section title="Na jakém základě">
        <p>
          Na základě vašeho souhlasu podle čl. 6 odst. 1 písm. a) obecného nařízení o ochraně
          osobních údajů (nařízení (EU) 2016/679): „subjekt údajů udělil souhlas se zpracováním
          svých osobních údajů pro jeden či více konkrétních účelů“.
        </p>
      </Section>
      <Section title="Jak dlouho">
        <p>
          Nejdéle 12 měsíců od odeslání. Pak nabídku aplikace sama smaže. Tuto lhůtu jsme stanovili
          my, zákon ji nepředepisuje.
        </p>
      </Section>
      <Section title="Vaše práva">
        <ul className="list-disc pl-5">
          <li>
            Souhlas můžete kdykoli odvolat (čl. 7 odst. 3). Stačí nabídku smazat soukromým odkazem,
            který jste dostali po odeslání.
          </li>
          <li>Můžete Viagem požádat o přístup k údajům (čl. 15) nebo o jejich výmaz (čl. 17).</li>
          <li>
            Můžete podat stížnost u dozorového úřadu (čl. 77). V Česku je to Úřad pro ochranu
            osobních údajů, Pplk. Sochora 27, 170 00 Praha 7,{" "}
            <a href="https://uoou.gov.cz" className="underline">
              uoou.gov.cz
            </a>
            .
          </li>
        </ul>
      </Section>
      <Section title="Cookies">
        <p>
          Veřejná část aplikace neukládá žádné cookies a nic neměří. Proto tu není ani lišta se
          souhlasem. Jedinou cookie dostane přihlášený admin Viagemu, aby zůstal přihlášený.
        </p>
      </Section>
      <Link to="/mapa" className="underline">
        Zpět na mapu
      </Link>
    </main>
  );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-2">
      <h2 className="text-xl font-semibold">{title}</h2>
      {children}
    </section>
  );
}
