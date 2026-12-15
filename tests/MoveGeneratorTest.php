<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Board;
use PChess\Chess\Chess;
use PChess\Chess\Fen;
use PChess\Chess\Move;
use PChess\Chess\MoveGenerator;
use PChess\Chess\Piece;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoveGeneratorTest extends TestCase
{
    #[Test]
    #[DataProvider('pseudoLegalProvider')]
    public function pseudoLegal(string $fen, ?string $square, int $expected): void
    {
        $position = Fen::parse($fen);
        $moves = (new MoveGenerator())->generate($position, null === $square ? null : Board::SQUARES[$square], false);

        self::assertCount($expected, $moves);
    }

    /**
     * @return array<string, array{string, ?string, int}>
     */
    public static function pseudoLegalProvider(): array
    {
        return [
            'initial' => [Board::DEFAULT_POSITION, null, 20],
            'single square' => [Board::DEFAULT_POSITION, 'g1', 2],
            'empty square' => [Board::DEFAULT_POSITION, 'e4', 0],
            'castling both sides' => ['r3k2r/8/8/8/8/8/8/R3K2R w KQkq - 0 1', 'e1', 7],
            'promotion' => ['8/P7/8/8/8/8/8/k1K5 w - - 0 1', 'a7', 4],
            'en passant' => ['k7/8/8/3pP3/8/8/8/K7 w - d6 0 1', 'e5', 2],
            // the pinned rook may still leave the e-file
            'pinned piece' => ['4r2k/8/8/8/8/8/4R3/4K3 w - - 0 1', null, 17],
        ];
    }

    #[Test]
    public function legalFiltersAndRestoresPosition(): void
    {
        $fen = '4r2k/8/8/8/8/8/4R3/4K3 w - - 0 1';
        $position = Fen::parse($fen);
        $generator = new MoveGenerator();

        $moves = $generator->generate($position);

        // rook stays on the e-file (6), king has 4 squares
        self::assertCount(10, $moves);
        foreach ($moves as $move) {
            if ($move->piece->getType() === Piece::ROOK) {
                self::assertSame('e', $move->to[0]);
            }
        }
        // every make was undone
        self::assertSame($fen, Fen::serialize($position));
        self::assertSame(Fen::parse($fen)->hash(), $position->hash());
        self::assertNull($position->undo());

        // same position: served from cache, same Move instances
        self::assertSame($moves, $generator->generate($position));
    }

    #[Test]
    public function pseudoLegalCacheSeparatesIllegalEpSquare(): void
    {
        // exd3 is illegal (e4 pinned by Ra4), so both positions hash the same
        $withEp = '8/8/8/8/R2Pp2k/8/8/4K3 b - d3 0 1';
        $withoutEp = '8/8/8/8/R2Pp2k/8/8/4K3 b - - 0 1';
        self::assertSame(Fen::parse($withEp)->hash(), Fen::parse($withoutEp)->hash());

        // both call orders: the first call fills the cache the second one reads
        foreach ([true, false] as $epFirst) {
            $generator = new MoveGenerator();
            if ($epFirst) {
                self::assertCount(2, $generator->generate(Fen::parse($withEp), Board::SQUARES['e4'], false), 'e3 and exd3');
                self::assertCount(1, $generator->generate(Fen::parse($withoutEp), Board::SQUARES['e4'], false), 'e3 only');
            } else {
                self::assertCount(1, $generator->generate(Fen::parse($withoutEp), Board::SQUARES['e4'], false), 'e3 only');
                self::assertCount(2, $generator->generate(Fen::parse($withEp), Board::SQUARES['e4'], false), 'e3 and exd3');
            }
        }
    }

    /**
     * @param list<string> $expected castling destinations, as algebraic squares
     */
    #[Test]
    #[DataProvider('castlingRookProvider')]
    public function castlingNeedsOurRookOnTheCornerSquare(string $fen, array $expected): void
    {
        $position = Fen::parse($fen);

        $castling = [];
        foreach ((new MoveGenerator())->generate($position) as $move) {
            if (($move->flags & (Move::BITS['KSIDE_CASTLE'] | Move::BITS['QSIDE_CASTLE'])) > 0) {
                $castling[] = $move->to;
            }
        }

        self::assertSame($expected, $castling);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function castlingRookProvider(): array
    {
        return [
            // control: rights match the board
            'rook on h1' => ['4k3/8/8/8/8/8/8/4K2R w K - 0 1', ['g1']],
            'rook on a1' => ['4k3/8/8/8/8/8/8/R3K3 w Q - 0 1', ['c1']],
            'rook on h8' => ['4k2r/8/8/8/8/8/8/4K3 b k - 0 1', ['g8']],
            'rook on a8' => ['r3k3/8/8/8/8/8/8/4K3 b q - 0 1', ['c8']],

            // stale rights: corner is empty
            'h1 empty' => ['4k3/8/8/8/8/8/8/4K3 w K - 0 1', []],
            'a1 empty' => ['4k3/8/8/8/8/8/8/4K3 w Q - 0 1', []],
            'h8 empty' => ['4k3/8/8/8/8/8/8/4K3 b k - 0 1', []],
            'a8 empty' => ['4k3/8/8/8/8/8/8/4K3 b q - 0 1', []],

            // corner holds something other than our rook, not attacking the path
            'own knight on h1' => ['4k3/8/8/8/8/8/8/4K2N w K - 0 1', []],
            'own bishop on a1' => ['4k3/8/8/8/8/8/8/B3K3 w Q - 0 1', []],
            'enemy knight on h1' => ['4k3/8/8/8/8/8/8/4K2n w K - 0 1', []],
            'enemy knight on a8' => ['N3k3/8/8/8/8/8/8/4K3 b q - 0 1', []],
        ];
    }

    #[Test]
    public function castlingAfterRemovingTheRook(): void
    {
        $chess = new Chess('r3k2r/8/8/8/8/8/8/R3K2R w KQkq - 0 1');
        $chess->remove('h1');

        self::assertNull($chess->move('O-O'));
        self::assertNotNull($chess->move('O-O-O'));
        self::assertSame('r3k2r/8/8/8/8/8/8/2KR4 b kq - 1 1', $chess->fen());
    }
}
