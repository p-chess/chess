<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Board;
use PChess\Chess\Piece;
use PHPUnit\Framework\TestCase;

final class BoardTest extends TestCase
{
    public function testOnlyPlayableSquaresAreWritable(): void
    {
        $board = new Board();
        $piece = new Piece(Piece::PAWN, Piece::WHITE);

        for ($offset = -300; $offset <= 300; ++$offset) {
            $board[$offset] = $piece;
        }

        $written = [];
        foreach ($board as $offset => $_) {
            $written[] = $offset;
        }
        \sort($written);

        $squares = \array_values(Board::SQUARES);
        \sort($squares);
        self::assertSame($squares, $written);
        self::assertSame(\count($squares), $board->version);
    }

    public function testNullOffsetIsIgnored(): void
    {
        $board = new Board();

        // "$board[] = $piece": a null offset must not end up as an empty-string key
        $board[] = new Piece(Piece::PAWN, Piece::WHITE);

        self::assertSame(0, $board->version);
        self::assertSame([], \iterator_to_array($board));
    }

    public function testVersionTracksWrites(): void
    {
        $board = new Board();
        self::assertSame(0, $board->version);

        $board[Board::SQUARES['e2']] = new Piece(Piece::PAWN, Piece::WHITE);
        self::assertSame(1, $board->version);

        unset($board[Board::SQUARES['e2']]);
        self::assertSame(2, $board->version);

        // out of range: nothing written, nothing bumped
        $board[200] = new Piece(Piece::PAWN, Piece::WHITE);
        self::assertSame(2, $board->version);
    }

    public function testPlaceDoesNotBumpVersion(): void
    {
        $board = new Board();
        $piece = new Piece(Piece::PAWN, Piece::WHITE);

        $board->place(Board::SQUARES['e2'], $piece);
        $board->place(200, $piece);

        self::assertSame($piece, $board[Board::SQUARES['e2']]);
        self::assertNull($board[200]);
        self::assertSame(0, $board->version);
    }
}
