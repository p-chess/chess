<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use Imagine\Image\AbstractImagine;
use Imagine\Image\ImagineInterface;
use PChess\Chess\Board;
use PChess\Chess\Chess;
use PChess\Chess\Entry;
use PChess\Chess\History;
use PChess\Chess\Move;
use PChess\Chess\Output;
use PChess\Chess\Piece;
use PChess\Chess\Position;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConstructorTest extends TestCase
{
    #[Test]
    public function defaultPosition(): void
    {
        $a = new Chess();
        $b = new Chess();
        $output = new Output\AsciiOutput();
        self::assertEquals($output->render($a), $output->render($b));
    }

    #[Test]
    public function invalidFen(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Chess('an invalid fen string');
    }

    #[Test]
    public function buildWithHistory(): void
    {
        $move = new Move('w', 0, new Piece('p', 'w'), 100, 68);
        $history = new History();
        $entry = new Entry($move, new Position(new Board(), 'w', ['w' => 116, 'b' => 4], ['w' => 96, 'b' => 96]));
        $history->add($entry);
        $chess = new Chess('rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3 0 1', $history);
        self::assertCount(1, $chess->getHistory()->getEntries());
    }

    #[Test]
    public function undoWithHistoryKeepsLiveBoard(): void
    {
        $move = new Move('w', 0, new Piece('p', 'w'), 100, 68);
        $history = new History();
        $history->add(new Entry($move, new Position(new Board(), 'w', ['w' => 116, 'b' => 4], ['w' => 96, 'b' => 96])));
        $chess = new Chess('rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3 0 1', $history);
        self::assertNotNull($chess->undo());
        self::assertNotNull($chess->move('e4'));
        self::assertSame($chess->board, $chess->getHistory()->get(0)->before->board);
    }

    #[Test]
    public function unicodeOutput(): void
    {
        $chess = new Chess();
        $output = new Output\UnicodeOutput();
        self::assertStringContainsString('♙ ', $output->render($chess));
    }

    #[Test]
    public function reversedOutput(): void
    {
        $chess = new Chess();
        $output = new Output\AsciiOutput();
        self::assertStringStartsWith('   +---+---+---+---+---+---+---+---+
 8', $output->render($chess));
        $chess->board->reverse();
        self::assertStringStartsWith('   +---+---+---+---+---+---+---+---+
 1', $output->render($chess));
    }

    #[Test]
    #[RequiresMethod(ImagineInterface::class, 'create')]
    public function imagineOutputWithWrongSize(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Size must be multiple of 8, 47 given.');
        new Output\ImagineOutput(self::getImagine(), 'fakedir', 47);
    }

    #[Test]
    #[RequiresPhpExtension('gd')]
    public function imagineOutput(): void
    {
        $dir = __DIR__.'/../resources/';
        if (!\is_dir($dir)) {
            self::markTestSkipped('No resources dir found.');
        }
        $chess = new Chess();
        $output = new Output\ImagineOutput(self::getImagine(), $dir, 400, false);
        self::assertNotEmpty($output->render($chess));
        $chess->board->reverse();
        self::assertNotEmpty($output->render($chess));
    }

    #[Test]
    public function htmlOutput(): void
    {
        $chess = new Chess();
        $output = new HtmlOutputStub();
        self::assertNotEmpty($output->render($chess));
    }

    #[Test]
    public function svgOutput(): void
    {
        $chess = new Chess();
        $output = new Output\SvgOutput();
        self::assertStringStartsWith('<svg', $output->render($chess));
    }

    private static function getImagine(): AbstractImagine
    {
        if (\extension_loaded('gd')) {
            return new \Imagine\Gd\Imagine();
        }
        if (\class_exists('Gmagick')) {
            return new \Imagine\Imagick\Imagine();
        }
        self::markTestSkipped('No GD nor Imagick installed.');
    }
}
