<?php

declare(strict_types=1);

namespace Viagem\Ruian;

/**
 * Whether a sync starts from the data we have or from a fresh full import.
 */
enum SyncMode
{
    /** The nightly run: change files since the day of the data. */
    case Changes;

    /** The monthly run: the files of every obec first, then the change files since. */
    case AfterFullImport;
}
