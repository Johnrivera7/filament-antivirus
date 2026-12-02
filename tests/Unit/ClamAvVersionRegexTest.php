<?php

declare(strict_types=1);

namespace JohnRivera7\FilamentAntivirus\Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regresión: el patrón con delimitador / y «.» dentro de la clase de caracteres
 * provoca «preg_match(): Unknown modifier '-'» al leer la versión de ClamAV.
 */
final class ClamAvVersionRegexTest extends TestCase
{
    private const PATRON = '#ClamAV [\d.]+(?:/\d+)?#';

    /** @return array<string, array{string, string}> */
    public static function salidasVersion(): array
    {
        return [
            'simple' => ['ClamAV 1.5.4', 'ClamAV 1.5.4'],
            'con firma' => ['ClamAV 1.0.0/12345', 'ClamAV 1.0.0/12345'],
            'con warning de clamd' => [
                "WARNING: VERSION command disabled in clamd, printing the local version.\nClamAV 1.5.4",
                'ClamAV 1.5.4',
            ],
        ];
    }

    #[DataProvider('salidasVersion')]
    public function test_el_patron_de_version_no_lanza_y_extrae_clamav(string $salida, string $esperado): void
    {
        set_error_handler(static fn (int $n, string $s): bool => throw new ErrorException($s));

        try {
            $this->assertSame(1, preg_match(self::PATRON, $salida, $matches));
            $this->assertSame($esperado, $matches[0]);
        } finally {
            restore_error_handler();
        }
    }

    public function test_el_patron_anterior_rompe_con_unknown_modifier(): void
    {
        set_error_handler(static fn (int $n, string $s): bool => throw new ErrorException($s));

        try {
            $this->expectException(ErrorException::class);
            $this->expectExceptionMessage('Unknown modifier');
            preg_match('/ClamAV[\s\d./A-Za-z]+/', 'ClamAV 1.5.4', $matches);
        } finally {
            restore_error_handler();
        }
    }
}
