<?php

declare(strict_types=1);

namespace App\Tests\Support;

use RuntimeException;

final class TwigHtmlReference
{
    private static ?string $diagnosticsDirectory = null;

    public static function check(string $scenario, string $html): void
    {
        $mode = getenv('TWIG_HTML_REFERENCES');
        if ($mode === false || $mode === '') {
            return;
        }
        if (!in_array($mode, ['generate', 'compare'], true)) {
            throw new RuntimeException('TWIG_HTML_REFERENCES doit valoir generate ou compare.');
        }

        $reference = dirname(__DIR__)."/Fixtures/twig-html/$scenario.html";
        $actual = self::diagnosticsDirectory()."/$scenario.actual.html";
        if (file_put_contents($actual, $html) !== strlen($html)) {
            throw new RuntimeException("Écriture du diagnostic impossible : $actual");
        }

        if ($mode === 'compare') {
            self::compare($reference, $html, $actual);
            return;
        }

        $file = @fopen($reference, 'xb');
        if ($file === false) {
            throw new RuntimeException("Création exclusive impossible : $reference. Une référence existante n’est jamais remplacée.");
        }
        try {
            if (fwrite($file, $html) !== strlen($html)) {
                throw new RuntimeException("Écriture incomplète : $reference. HTML brut : $actual");
            }
        } finally {
            fclose($file);
        }
    }

    public static function compare(string $reference, string $html, string $actual): void
    {
        $expected = is_file($reference) ? file_get_contents($reference) : false;
        if ($expected === false) {
            throw new RuntimeException("Référence HTML absente ou illisible : $reference. HTML brut : $actual");
        }
        if ($html === $expected) {
            return;
        }

        $expectedLines = explode("\n", $expected);
        $actualLines = explode("\n", $html);
        $line = 0;
        while (isset($expectedLines[$line], $actualLines[$line]) && $expectedLines[$line] === $actualLines[$line]) {
            ++$line;
        }
        $expectedLine = $expectedLines[$line] ?? '⟨fin du fichier⟩';
        $actualLine = $actualLines[$line] ?? '⟨fin du fichier⟩';

        throw new RuntimeException(sprintf(
            "Référence HTML différente : %s, première ligne divergente %d.\nAttendu : %s\nObtenu  : %s\nHTML brut : %s",
            $reference,
            $line + 1,
            mb_strimwidth($expectedLine, 0, 220, '…', 'UTF-8'),
            mb_strimwidth($actualLine, 0, 220, '…', 'UTF-8'),
            $actual
        ));
    }

    private static function diagnosticsDirectory(): string
    {
        if (self::$diagnosticsDirectory === null) {
            $directory = sys_get_temp_dir().'/zinzine-twig-html-'.bin2hex(random_bytes(8));
            if (!mkdir($directory, 0700)) {
                throw new RuntimeException("Création du répertoire de diagnostic impossible : $directory");
            }
            self::$diagnosticsDirectory = $directory;
        }

        return self::$diagnosticsDirectory;
    }
}
