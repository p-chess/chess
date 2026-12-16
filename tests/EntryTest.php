<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Board;
use PChess\Chess\Chess;
use PChess\Chess\Entry;
use PChess\Chess\History;
use PChess\Chess\Move;
use PChess\Chess\Piece;
use PChess\Chess\Position;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\WithoutErrorHandler;
use PHPUnit\Framework\TestCase;

final class EntryTest extends TestCase
{
    #[Test]
    #[WithoutErrorHandler]
    public function legacyConstructorBuildsPosition(): void
    {
        $move = new Move('w', 0, new Piece('p', 'w'), 100, 68);
        $entry = new Entry($move, 'abc', ['w' => 116, 'b' => 4], ['w' => 96, 'b' => 96], 84, 0, 1);

        self::assertSame('w', $entry->before->turn);
        self::assertSame(['w' => 116, 'b' => 4], $entry->before->kings);
        self::assertSame(['w' => 96, 'b' => 96], $entry->before->castling);
        self::assertSame(84, $entry->before->epSquare);
        self::assertSame(0, $entry->before->halfMoves);
        self::assertSame(1, $entry->before->moveNumber);
        self::assertSame('abc', $entry->hash);
        self::assertSame('abc', $entry->previousHash);
    }

    #[Test]
    #[WithoutErrorHandler]
    public function legacyConstructorIsDeprecated(): void
    {
        $messages = [];
        \set_error_handler(static function (int $errno, string $errstr) use (&$messages): bool {
            $messages[] = $errstr;

            return true;
        }, \E_USER_DEPRECATED);
        try {
            new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), null, [], [], null, 0, 1);
        } finally {
            \restore_error_handler();
        }
        self::assertCount(1, $messages);
        self::assertStringContainsString('1.2 signature is deprecated', $messages[0]);
    }

    #[Test]
    public function legacyConstructorNeedsArrays(): void
    {
        $this->expectException(\TypeError::class);
        @new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), 'abc', 'def');
    }

    #[Test]
    public function newConstructorRefusesArrays(): void
    {
        $this->expectException(\TypeError::class);
        new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()), []);
    }

    #[Test]
    #[WithoutErrorHandler]
    public function legacyPropertiesAreReadable(): void
    {
        $chess = new Chess();
        $chess->move('e4');
        $entry = $chess->getHistory()->get(0);

        self::assertSame($entry->hash, @$entry->position);
        self::assertSame($entry->previousHash, @$entry->previousPosition);
        self::assertSame('w', @$entry->turn);
        self::assertSame($entry->before->kings, @$entry->kings);
        self::assertSame($entry->before->castling, @$entry->castling);
        self::assertNull(@$entry->epSquare);
        self::assertSame(0, @$entry->halfMoves);
        self::assertSame(1, @$entry->moveNumber);
        self::assertTrue(isset($entry->position));
        self::assertFalse(isset($entry->epSquare));
        self::assertFalse(isset($entry->nope)); // @phpstan-ignore property.notFound
    }

    #[Test]
    #[WithoutErrorHandler]
    public function legacyPropertiesAreWritable(): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()));
        @$entry->position = 'xyz';
        @$entry->halfMoves = 7;
        self::assertSame('xyz', $entry->hash);
        self::assertSame(7, $entry->before->halfMoves);
    }

    /**
     * In 1.2 these were typed properties: a caller without strict_types had its scalars coerced.
     */
    #[Test]
    #[WithoutErrorHandler]
    public function legacyScalarWritesCoerceForNonStrictCaller(): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()));
        // eval() code does not inherit strict_types from this file
        eval('@$entry->halfMoves = "7"; @$entry->moveNumber = 3.0; @$entry->epSquare = " 84"; @$entry->position = 12; @$entry->turn = new class { public function __toString(): string { return "b"; } };');
        self::assertSame(7, $entry->before->halfMoves);
        self::assertSame(3, $entry->before->moveNumber);
        self::assertSame(84, $entry->before->epSquare);
        self::assertSame('12', $entry->hash);
        self::assertSame('b', $entry->before->turn);
        eval('@$entry->epSquare = null; @$entry->position = null;');
        self::assertNull($entry->before->epSquare);
        self::assertNull($entry->hash);
    }

    /**
     * As PHP does: truncated, with a precision loss deprecation.
     */
    #[Test]
    #[WithoutErrorHandler]
    public function legacyFractionalWritesTruncate(): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()));
        $messages = [];
        \set_error_handler(static function (int $errno, string $errstr) use (&$messages): bool {
            $messages[] = $errstr;

            return true;
        }, \E_USER_DEPRECATED);
        try {
            $entry->__set('moveNumber', 1.5);
            $entry->__set('halfMoves', '2.5');
        } finally {
            \restore_error_handler();
        }
        self::assertSame(1, $entry->before->moveNumber);
        self::assertSame(2, $entry->before->halfMoves);
        self::assertContains('Implicit conversion from float 1.5 to int loses precision', $messages);
        self::assertContains('Implicit conversion from float 2.5 to int loses precision', $messages);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function uncoercibleLegacyWrites(): iterable
    {
        yield 'non numeric string' => ['halfMoves', 'seven'];
        yield 'float past PHP_INT_MAX' => ['moveNumber', (float) \PHP_INT_MAX];
        yield 'infinite float' => ['moveNumber', \INF];
        yield 'null in non nullable int' => ['halfMoves', null];
        yield 'null in non nullable string' => ['turn', null];
        yield 'array in string' => ['position', []];
        yield 'array in int' => ['epSquare', []];
    }

    #[Test]
    #[WithoutErrorHandler]
    #[DataProvider('uncoercibleLegacyWrites')]
    public function legacyScalarWritesRefuseWhatPhpRefuses(string $property, mixed $value): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()));
        $this->expectException(\TypeError::class);
        @$entry->__set($property, $value);
    }

    #[Test]
    #[WithoutErrorHandler]
    public function legacyArraysAreReferences(): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board(), 'w', ['w' => 116, 'b' => 4]));
        $level = \error_reporting(\E_ALL & ~\E_USER_DEPRECATED);
        try {
            self::assertSame(116, \reset($entry->kings));
            self::assertSame(4, \end($entry->kings));
            $entry->kings['w'] = 117;
        } finally {
            \error_reporting($level);
        }
        self::assertSame(117, $entry->before->kings['w']);
    }

    #[Test]
    public function unknownPropertyFails(): void
    {
        $entry = new Entry(new Move('w', 0, new Piece('p', 'w'), 100, 68), new Position(new Board()));
        $this->expectException(\Error::class);
        self::assertNull($entry->nope); // @phpstan-ignore property.notFound
    }

    /**
     * Same round trip as chess-bundle's Mover: entries rebuilt from the 1.2 fields must still undo.
     */
    #[Test]
    #[WithoutErrorHandler]
    public function legacyRoundTripUndoes(): void
    {
        $chess = new Chess();
        $chess->move('e4');
        $chess->move('e5');
        $chess->move('Nf3');
        $entries = [];
        foreach ($chess->getHistory()->getEntries() as $old) {
            $entries[] = @new Entry(
                $old->move,
                @$old->position,
                @$old->kings,
                @$old->castling,
                @$old->epSquare,
                @$old->halfMoves,
                @$old->moveNumber,
            );
        }
        $restored = new Chess($chess->fen(), new History($entries));
        self::assertNotNull($restored->undo());
        self::assertNotNull($restored->undo());
        $chess->undo();
        $chess->undo();
        self::assertSame($chess->fen(), $restored->fen());
    }
}
