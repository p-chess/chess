<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Chess;
use PChess\Chess\Piece;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PiecePlacementTest extends TestCase
{
    #[Test]
    public function all(): void
    {
        $chess = new Chess('8/8/8/8/8/8/8/8 w KQkq - 0 1');

        self::assertNull($chess->get('a1'));
        self::assertNull($chess->get('a2'));
        self::assertNull($chess->get('e4'));
        self::assertNull($chess->get('g8'));

        $piece = new Piece(Piece::QUEEN, Piece::WHITE);
        $chess->put($piece, 'e4');
        self::assertSame($chess->get('e4'), $piece);

        $piece = new Piece(Piece::KING, Piece::BLACK);
        $chess->put($piece, 'd3');
        self::assertSame($chess->get('d3'), $piece);

        $chess->remove('d3');
        self::assertNull($chess->get('d3'));

        $chess->remove('d3');
        self::assertNull($chess->get('d3'));
    }

    #[Test]
    public function cannotPutMoreThanOneKing(): void
    {
        $chess = new Chess();
        self::assertFalse($chess->put(new Piece(Piece::KING, Piece::WHITE), 'e4'));
    }

    #[Test]
    public function removePieceWithHistory(): void
    {
        $chess = new Chess();
        $chess->move('e4');
        self::assertTrue($chess->remove('e2'));
    }

    #[Test]
    public function putRefreshesMoves(): void
    {
        $chess = new Chess('k7/8/8/8/8/8/8/7K w - - 0 1');
        self::assertCount(3, $chess->moves());
        $chess->put(new Piece(Piece::ROOK, Piece::WHITE), 'd4');
        self::assertCount(17, $chess->moves());
        $chess->remove('d4');
        self::assertCount(3, $chess->moves());
    }

    #[Test]
    public function undoAfterPutRefreshesMoves(): void
    {
        $chess = new Chess('k7/8/8/8/8/8/8/7K w - - 0 1');
        self::assertCount(3, $chess->moves());
        $chess->move('Kg1');
        $chess->put(new Piece(Piece::ROOK, Piece::WHITE), 'd4');
        $chess->undo();
        self::assertCount(17, $chess->moves());
    }
}
