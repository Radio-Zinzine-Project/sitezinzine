<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TwigHtmlReferenceTest extends TestCase
{
    public function testDifferenceReportsTheFirstChangedLineWithoutReplacingTheReference(): void
    {
        $reference = tempnam(sys_get_temp_dir(), 'zinzine-reference-');
        self::assertNotFalse($reference);
        $original = "<article>\n<p>Texte &amp; mémoire</p>\n</article>";

        try {
            self::assertSame(strlen($original), file_put_contents($reference, $original));
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('première ligne divergente 2');
            TwigHtmlReference::compare($reference, "<article>\n<p>Texte & mémoire</p>\n</article>", '/tmp/diagnostic.html');
        } finally {
            self::assertSame($original, file_get_contents($reference));
            unlink($reference);
        }
    }

    public function testMissingReferenceFailsWithoutCreatingAFile(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'zinzine-reference-');
        self::assertNotFalse($temporaryFile);
        $missing = $temporaryFile.'.html';

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Référence HTML absente ou illisible');
            TwigHtmlReference::compare($missing, '<p>Réponse</p>', '/tmp/diagnostic.html');
        } finally {
            self::assertFileDoesNotExist($missing);
            unlink($temporaryFile);
        }
    }
}
