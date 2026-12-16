<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Slugger;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SluggerTest extends TestCase
{
    #[TestDox('Transformă diacriticele românești')]
    public function testSlugifyReplacesRomanianDiacritics(): void
    {
        // Arrange: ș și ț apar atât cu virgulă, cât și cu sedilă
        $title = 'Ținutul Pădurilor: Ediția Specială Îşi Âţ';

        // Act
        $slug = Slugger::slugify($title);

        // Assert
        $this->assertSame('tinutul-padurilor-editia-speciala-isi-at', $slug);
    }

    #[TestDox('Înlocuiește semnele de punctuație cu o singură cratimă')]
    public function testSlugifyCollapsesPunctuationIntoOneHyphen(): void
    {
        // Arrange
        $title = '  Dâmbovița 2089 -- (Ediție!!!) ';

        // Act
        $slug = Slugger::slugify($title);

        // Assert
        $this->assertSame('dambovita-2089-editie', $slug);
    }

    #[TestDox('Întoarce șir gol pentru un text fără litere sau cifre')]
    public function testSlugifyReturnsEmptyStringWithoutLettersOrDigits(): void
    {
        // Arrange
        $text = '!!! ... ???';

        // Act
        $slug = Slugger::slugify($text);

        // Assert
        $this->assertSame('', $slug);
    }
}
