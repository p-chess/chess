<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use Ergebnis\PHPUnit\SlowTestDetector\Attribute\MaximumDuration;
use PChess\Chess\Fen;
use PChess\Chess\Move;
use PChess\Chess\MoveGenerator;
use PChess\Chess\Position;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// source: https://www.chessprogramming.org/Perft_Results
final class PerftTest extends TestCase
{
    #[Test]
    #[DataProvider('provider')]
    public static function perftNodes(string $fen, int $expectedDepth1, int $expectedDepth2): void
    {
        self::assertSame($expectedDepth1, self::perft($fen, 1)['nodes']);
        self::assertSame($expectedDepth2, self::perft($fen, 2)['nodes']);
    }

    /**
     * @return array<string, array<int, int|string>>
     */
    public static function provider(): array
    {
        return [
            'initial position' => ['rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1', 20, 400],
            'Kiwipete' => ['r3k2r/p1ppqpb1/bn2pnp1/3PN3/1p2P3/2N2Q1p/PPPBBPPP/R3K2R w KQkq - 0 1', 48, 2039],
            'position 3' => ['8/2p5/3p4/KP5r/1R3p1k/8/4P1P1/8 w - - 0 1', 14, 191],
            'position 4' => ['r3k2r/Pppp1ppp/1b3nbN/nP6/BBP1P3/q4N2/Pp1P2PP/R2Q1RK1 w kq - 0 1', 6, 264],
            'position 5' => ['rnbq1k1r/pp1Pbppp/2p5/8/2B5/8/PPP1NnPP/RNBQK2R w KQ - 1 8', 44, 1486],
            // an alternative Perft given by Steven Edwards
            'Edwards' => ['r4rk1/1pp1qppp/p1np1n2/2b1p1B1/2B1P1b1/P1NP1N2/1PP1QPPP/R4RK1 w - - 0 10', 46, 2079],
            // tests that square '0' cannot be confused for the EP square when EP square is null
            'ep square' => ['8/RPP5/8/3k4/5Bp1/6Pp/P4P1P/5K2 w - - 1 42', 26, 149],
        ];
    }

    /**
     * @param array<string, int> $expected
     */
    #[Test]
    #[DataProvider('fullProvider')]
    #[MaximumDuration(3000)]
    public static function perftFull(string $fen, int $depth, array $expected): void
    {
        self::assertSame($expected, self::perft($fen, $depth, true));
    }

    /**
     * @return array<string, array{string, int, array<string, int>}>
     */
    public static function fullProvider(): array
    {
        $initial = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
        $kiwipete = 'r3k2r/p1ppqpb1/bn2pnp1/3PN3/1p2P3/2N2Q1p/PPPBBPPP/R3K2R w KQkq - 0 1';
        $position3 = '8/2p5/3p4/KP5r/1R3p1k/8/4P1P1/8 w - - 0 1';
        $position4 = 'r3k2r/Pppp1ppp/1b3nbN/nP6/BBP1P3/q4N2/Pp1P2PP/R2Q1RK1 w kq - 0 1';

        return [
            'initial position, depth 2' => [$initial, 2, self::counts(400, 0, 0, 0, 0, 0, 0)],
            'Kiwipete, depth 1' => [$kiwipete, 1, self::counts(48, 8, 0, 2, 0, 0, 0)],
            'Kiwipete, depth 2' => [$kiwipete, 2, self::counts(2039, 351, 1, 91, 0, 3, 0)],
            // slow (~100k nodes), but the only reference case with a checkmate
            'Kiwipete, depth 3' => [$kiwipete, 3, self::counts(97862, 17102, 45, 3162, 0, 993, 1)],
            'position 3, depth 1' => [$position3, 1, self::counts(14, 1, 0, 0, 0, 2, 0)],
            'position 3, depth 2' => [$position3, 2, self::counts(191, 14, 0, 0, 0, 10, 0)],
            'position 4, depth 1' => [$position4, 1, self::counts(6, 0, 0, 0, 0, 0, 0)],
            'position 4, depth 2' => [$position4, 2, self::counts(264, 87, 0, 6, 48, 10, 0)],
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function counts(int $nodes, int $captures, int $enPassants, int $castles, int $promotions, int $checks, int $checkmates): array
    {
        return \compact('nodes', 'captures', 'enPassants', 'castles', 'promotions', 'checks', 'checkmates');
    }

    /**
     * @return array<string, int>
     */
    private static function perft(string $fen, int $depth, bool $full = false): array
    {
        return self::countNodes(Fen::parse($fen), new MoveGenerator(), $depth, $full);
    }

    /**
     * @return array<string, int>
     */
    private static function countNodes(Position $position, MoveGenerator $generator, int $depth, bool $full): array
    {
        $nodes = 0;
        $captures = 0;
        $enPassants = 0;
        $castles = 0;
        $promotions = 0;
        $checks = 0;
        $checkmates = 0;

        $moves = $generator->generate($position, null, false);
        $color = $position->turn;
        foreach ($moves as $move) {
            $position->make($move);

            if (!$position->kingAttacked($color)) {
                if ($depth - 1 > 0) {
                    $children = self::countNodes($position, $generator, $depth - 1, $full);
                    $nodes += $children['nodes'];
                    $captures += $children['captures'];
                    $enPassants += $children['enPassants'];
                    $castles += $children['castles'];
                    $promotions += $children['promotions'];
                    $checks += $children['checks'];
                    $checkmates += $children['checkmates'];
                } elseif (!$full) {
                    // node-only fast path: skip leaf statistics (check detection is expensive)
                    ++$nodes;
                } else {
                    ++$nodes;
                    if (($move->flags & (Move::BITS['CAPTURE'] | Move::BITS['EP_CAPTURE'])) > 0) {
                        ++$captures;
                    }
                    if (($move->flags & Move::BITS['EP_CAPTURE']) > 0) {
                        ++$enPassants;
                    }
                    if (($move->flags & (Move::BITS['KSIDE_CASTLE'] | Move::BITS['QSIDE_CASTLE'])) > 0) {
                        ++$castles;
                    }
                    if (($move->flags & Move::BITS['PROMOTION']) > 0) {
                        ++$promotions;
                    }
                    if ($position->inCheck()) {
                        ++$checks;
                        if (\count($generator->generate($position)) === 0) {
                            ++$checkmates;
                        }
                    }
                }
            }
            $position->undo();
        }

        return \compact('nodes', 'captures', 'enPassants', 'castles', 'promotions', 'checks', 'checkmates');
    }
}
