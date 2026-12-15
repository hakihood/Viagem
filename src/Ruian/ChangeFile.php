<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DateTimeImmutable;
use Generator;
use UnexpectedValueException;

/**
 * A daily change file ST_ZKSH of the whole country: the parcels that changed that day,
 * whole and with their bonitované díly, and the ids of the prvky that ceased to exist.
 */
final readonly class ChangeFile
{
    /** TypPrvkuKod of a parcel among the zaniklé prvky. */
    private const string PARCEL = 'PA';

    public function __construct(
        private VfrFile $file,
    ) {}

    /**
     * @return DateTimeImmutable the day of the change file this one follows, from
     *     PredchoziSoubor in the header (FAQ VFR, question 29)
     */
    public function previousDay(): DateTimeImmutable
    {
        $name = $this->file->header()->get('PredchoziSoubor')->text();
        $day = DateTimeImmutable::createFromFormat('!Ymd', substr($name, offset: 0, length: 8));
        if ($day === false || VfrSource::changeFileName($day) !== $name) {
            throw new UnexpectedValueException(sprintf('PredchoziSoubor %s is not the name of a change file.', $name));
        }

        return $day;
    }

    /**
     * Parcels elsewhere are skipped before they are read. A few of them have no boundary
     * in the file, which a parcel we store must have.
     *
     * @param list<int> $cadastralAreas codes of the katastrální území to read the parcels of
     * @return Generator<int, RuianRow> the changed parcels there and their bonitované díly
     */
    public function parcels(array $cadastralAreas): Generator
    {
        $wanted = array_flip($cadastralAreas);
        foreach ($this->file->records() as $record) {
            if ($record->name() !== 'Parcela') {
                continue;
            }
            if (!array_key_exists((int) $record->get('KatastralniUzemi', 'Kod')->text(), $wanted)) {
                continue;
            }

            yield from RowMapper::rows($record);
        }
    }

    /**
     * @return list<int> the ids of the parcels that ceased to exist
     */
    public function deletedParcels(): array
    {
        $ids = [];
        foreach ($this->file->records() as $record) {
            if ($record->name() !== 'ZaniklyPrvek' || $record->get('TypPrvkuKod')->text() !== self::PARCEL) {
                continue;
            }

            $ids[] = (int) $record->get('PrvekId')->text();
        }

        return $ids;
    }
}
