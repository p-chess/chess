<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Board;
use PChess\Chess\Chess;
use PChess\Chess\Fen;
use PChess\Chess\Move;
use PChess\Chess\MoveGenerator;
use PChess\Chess\Piece;
use PChess\Chess\Position;
use PChess\Chess\ZobristHasher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PositionTest extends TestCase
{
    #[Test]
    public function sharedHasherViaConstructor(): void
    {
        $hasher = new ZobristHasher();
        $a = self::withHasher(Fen::parse(Board::DEFAULT_POSITION), $hasher);
        $b = self::withHasher(Fen::parse(Board::DEFAULT_POSITION), $hasher);

        self::assertSameHashAfterE4($a, $b);
    }

    #[Test]
    public function sharedHasherViaUseHasher(): void
    {
        $hasher = new ZobristHasher();
        $a = Fen::parse(Board::DEFAULT_POSITION);
        $b = Fen::parse(Board::DEFAULT_POSITION);
        $a->useHasher($hasher);
        $b->useHasher($hasher);

        self::assertSameHashAfterE4($a, $b);
    }

    #[Test]
    public function hashFollowsDirectBoardWrites(): void
    {
        $chess = new Chess();
        $chess->moves(); // fills the move cache, keyed by hash
        $before = $chess->hash();

        $chess->board[Board::SQUARES['e2']] = null;

        $expected = new Chess('rnbqkbnr/pppppppp/8/8/8/8/PPPP1PPP/RNBQKBNR w KQkq - 0 1');
        self::assertNotSame($before, $chess->hash());
        self::assertSame($expected->hash(), $chess->hash());
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function hashFollowsDirectBoardUnset(): void
    {
        $chess = new Chess();
        $chess->moves();

        unset($chess->board[Board::SQUARES['e2']]);

        $expected = new Chess('rnbqkbnr/pppppppp/8/8/8/8/PPPP1PPP/RNBQKBNR w KQkq - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function undoRebuildsHashAfterDirectBoardWrite(): void
    {
        $chess = new Chess();
        $chess->move('e4');

        // the saved hash of the position before e4 no longer matches the board
        $chess->board[Board::SQUARES['e7']] = null;
        $chess->undo();

        $expected = new Chess('rnbqkbnr/pppp1ppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function undoRebuildsHashOfOlderRecordsAfterDirectBoardWrite(): void
    {
        $chess = new Chess();
        $chess->move('e4');
        $chess->move('e5');

        $chess->board[Board::SQUARES['a7']] = null;
        $chess->undo();
        $chess->undo();

        $expected = new Chess('rnbqkbnr/1ppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function makeKeepsTheHashIncrementalAfterItsOwnBoardWrites(): void
    {
        $position = Fen::parse(Board::DEFAULT_POSITION);
        $position->make(self::e4($position));

        self::assertSame(
            Fen::parse('rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq - 0 1')->hash(),
            $position->hash(),
        );
    }

    #[Test]
    public function kingSquareFollowsDirectBoardWrites(): void
    {
        $chess = new Chess('4r2k/8/8/8/8/8/4R3/4K3 w - - 0 1');
        $chess->moves();

        $chess->board[Board::SQUARES['d1']] = $chess->board[Board::SQUARES['e1']];
        $chess->board[Board::SQUARES['e1']] = null;

        $expected = new Chess('4r2k/8/8/8/8/8/4R3/3K4 w - - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertContains('Rf2', \array_map(static fn (Move $move): string => (string) $move->san, $chess->moves()));
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function movesFollowDirectKingRemoval(): void
    {
        $chess = new Chess('4r2k/8/8/8/8/8/4R3/4K3 w - - 0 1');
        $chess->moves();

        $chess->board[Board::SQUARES['e1']] = null;

        $expected = new Chess('4r2k/8/8/8/8/8/4R3/8 w - - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function inCheckFollowsDirectKingMove(): void
    {
        $chess = new Chess('4r2k/8/8/8/8/8/8/3K4 w - - 0 1');
        self::assertFalse($chess->inCheck());

        $chess->board[Board::SQUARES['e1']] = $chess->board[Board::SQUARES['d1']];
        $chess->board[Board::SQUARES['d1']] = null;

        self::assertTrue($chess->inCheck());
    }

    #[Test]
    public function undoRefreshesKingSquareAfterDirectKingMove(): void
    {
        $chess = new Chess('4r2k/8/8/8/8/8/4R3/4K3 w - - 0 1');
        $chess->move('Ra2');

        $chess->board[Board::SQUARES['d1']] = $chess->board[Board::SQUARES['e1']];
        $chess->board[Board::SQUARES['e1']] = null;
        $chess->undo();

        $expected = new Chess('4r2k/8/8/8/8/8/4R3/3K4 w - - 0 1');
        self::assertSame($expected->hash(), $chess->hash());
        self::assertContains('Rf2', \array_map(static fn (Move $move): string => (string) $move->san, $chess->moves()));
        self::assertCount(\count($expected->moves()), $chess->moves());
    }

    #[Test]
    public function hashLeavesPieceOnOccupiedEpTarget(): void
    {
        $chess = new Chess('4k3/8/8/3pP3/8/8/8/4K3 w - d6 0 1');
        $chess->put(new Piece(Piece::KNIGHT, Piece::WHITE), 'd6');
        $hash = $chess->hash();

        self::assertNotNull($chess->get('d6'));
        self::assertSame(Fen::parse('4k3/8/3N4/3pP3/8/8/8/4K3 w - - 0 1')->hash(), $hash);
    }

    #[Test]
    public function putAcceptsKingAfterDirectKingRemoval(): void
    {
        $chess = new Chess();
        $chess->board[Board::SQUARES['e1']] = null;

        self::assertTrue($chess->put(new Piece(Piece::KING, Piece::WHITE), 'd3'));
    }

    private static function withHasher(Position $position, ZobristHasher $hasher): Position
    {
        return new Position(
            $position->board,
            $position->turn,
            $position->kings,
            $position->castling,
            $position->epSquare,
            $position->halfMoves,
            $position->moveNumber,
            $hasher,
        );
    }

    private static function assertSameHashAfterE4(Position $a, Position $b): void
    {
        // picked first: generating moves runs make/undo, which would resync the hasher
        $moveA = self::e4($a);
        $moveB = self::e4($b);
        $a->hash();
        $b->hash();
        $a->make($moveA);
        $b->make($moveB);

        $expected = Fen::parse('rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq - 0 1')->hash();
        self::assertSame($expected, $a->hash());
        self::assertSame($expected, $b->hash());
    }

    private static function e4(Position $position): Move
    {
        foreach ((new MoveGenerator())->generate($position) as $move) {
            if ($move->from === 'e2' && $move->to === 'e4') {
                return $move;
            }
        }

        self::fail('e2-e4 not generated');
    }
}
