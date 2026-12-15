<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use InvalidArgumentException;

/**
 * One SQL migration file named <YYYYMMDDHHMMSS>_<name>.sql. The file name without
 * the extension is its version, so versions sort in the order they must run.
 */
final readonly class Migration
{
    private const string FILE_NAME = '/^\d{14}_[a-z0-9_]+\.sql$/';

    private function __construct(
        public string $version,
        public string $path,
    ) {}

    public static function fromFile(string $path): self
    {
        $fileName = basename($path);
        if (preg_match(self::FILE_NAME, $fileName) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Migration %s must be named <YYYYMMDDHHMMSS>_<lowercase_name>.sql.',
                $path,
            ));
        }

        return new self(basename($fileName, suffix: '.sql'), $path);
    }

    public function sql(): string
    {
        $sql = file_get_contents($this->path);
        if ($sql === false) {
            throw new InvalidArgumentException(sprintf('Cannot read migration %s.', $this->path));
        }

        return $sql;
    }
}
