<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Test\Unit\Plugin\Magento\Framework\View\Page;

use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\View\Page\Title as Subject;
use PHPUnit\Framework\TestCase;
use Stringable;
use Yireo\TranslatableTitle\Phrase\TitlePhrase;
use Yireo\TranslatableTitle\Plugin\Magento\Framework\View\Page\Title;

class TitleTest extends TestCase
{
    private ?RendererInterface $originalRenderer = null;

    protected function setUp(): void
    {
        $this->originalRenderer = Phrase::getRenderer();
    }

    protected function tearDown(): void
    {
        if ($this->originalRenderer instanceof RendererInterface) {
            Phrase::setRenderer($this->originalRenderer);
        }
    }

    public function testPlainStringBecomesTitlePhrase(): void
    {
        $result = (new Title())->beforeSet($this->getSubject(), 'Foobar');
        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertInstanceOf(TitlePhrase::class, $result[0]);
        $this->assertSame('Foobar', $result[0]->getText());
        $this->assertSame([], $result[0]->getArguments());
    }

    public function testZeroStringIsKept(): void
    {
        $result = (new Title())->beforeSet($this->getSubject(), '0');
        $this->assertIsArray($result);
        $this->assertSame('0', $result[0]->getText());
    }

    public function testWhitespaceStringIsWrapped(): void
    {
        $result = (new Title())->beforeSet($this->getSubject(), ' ');
        $this->assertIsArray($result);
        $this->assertSame(' ', $result[0]->getText());
    }

    public function testPlaceholderCharactersAreRenderedAsIs(): void
    {
        $renderer = $this->createMock(RendererInterface::class);
        $renderer->method('render')->willReturnCallback(
            fn (array $source, array $arguments) => end($source)
        );
        Phrase::setRenderer($renderer);

        $result = (new Title())->beforeSet($this->getSubject(), '50% off %1');
        $this->assertIsArray($result);
        $this->assertSame('50% off %1', $result[0]->getText());
        $this->assertSame('50% off %1', $result[0]->render());
    }

    public function testPhraseIsLeftUntouched(): void
    {
        $this->assertNull((new Title())->beforeSet($this->getSubject(), new Phrase('Foobar')));
    }

    /**
     * @dataProvider getNonTranslatableValues
     */
    public function testNonTranslatableValuesAreLeftUntouched(mixed $value): void
    {
        $this->assertNull((new Title())->beforeSet($this->getSubject(), $value));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function getNonTranslatableValues(): array
    {
        return [
            'empty string' => [''],
            'null' => [null],
            'integer' => [42],
            'array' => [['Foobar']],
            'stringable' => [new class implements Stringable {
                public function __toString(): string
                {
                    return 'Foobar';
                }
            }],
        ];
    }

    public function testShortHeadingOfTitlePhraseIsReturnedAsText(): void
    {
        $result = (new Title())->afterGetShortHeading($this->getSubject(), new TitlePhrase('Foobar'));
        $this->assertSame('Foobar', $result);
    }

    public function testShortHeadingOfRegularPhraseIsLeftUntouched(): void
    {
        $phrase = new Phrase('Foobar');
        $this->assertSame($phrase, (new Title())->afterGetShortHeading($this->getSubject(), $phrase));
    }

    /**
     * @dataProvider getNonPhraseHeadings
     */
    public function testShortHeadingOfNonPhraseIsLeftUntouched(mixed $value): void
    {
        $this->assertSame($value, (new Title())->afterGetShortHeading($this->getSubject(), $value));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function getNonPhraseHeadings(): array
    {
        return [
            'string' => ['Foobar'],
            'null' => [null],
            'false' => [false],
        ];
    }

    private function getSubject(): Subject
    {
        return $this->createMock(Subject::class);
    }
}
