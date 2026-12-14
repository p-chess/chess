<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Chess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MiscTest extends TestCase
{
    #[Test]
    public function historySAN(): void
    {
        $chess = new Chess();
        $moves = ['e4','e6','d4','d5','Nc3','Nf6','Bg5','dxe4','Nxe4','Be7','Bxf6','gxf6','g3','f5','Nc3','Bf6'];

        foreach ($moves as $move) {
            self::assertNotNull($chess->move($move), $move);
        }
    }

    #[Test]
    public function cachedGeneratedMovesHasSAN(): void
    {
        $chess = new Chess();
        // double call to moves method needed to enable caching
        $chess->moves();
        $moves = $chess->moves();
        foreach ($moves as $move) {
            self::assertNotNull($move->san);
        }
    }

    #[Test]
    public function hashIsCurrentAfterLoad(): void
    {
        $chess = new Chess();
        self::assertSame(
            (new Chess())->hash(),
            $chess->hash(),
            'hash must be deterministic for the same position',
        );

        $fen = 'r1bqkbnr/pppp1ppp/2n5/4p3/4P3/5N2/PPPP1PPP/RNBQKB1R w KQkq - 2 3';
        $chess2 = new Chess($fen);
        self::assertSame(
            (new Chess($fen))->hash(),
            $chess2->hash(),
            'hash must be deterministic for loaded FEN positions',
        );

        $sameBoardDifferentTurn = '8/8/8/8/8/8/8/K6k b - - 0 1';
        self::assertNotSame(
            (new Chess('8/8/8/8/8/8/8/K6k w - - 0 1'))->hash(),
            (new Chess($sameBoardDifferentTurn))->hash(),
            'hash must include side-to-move state',
        );
    }

    #[Test]
    public function incrementalHashMatchesRebuildAfterMoveAndUndo(): void
    {
        // Regular moves + castling
        $chess = new Chess();
        $moves = ['e4', 'e5', 'Nf3', 'Nc6', 'Bc4', 'Bc5', 'O-O', 'Nf6'];

        foreach ($moves as $san) {
            self::assertNotNull($chess->move($san), "move $san must be valid");
            $rebuilt = (new Chess($chess->fen()))->hash();
            self::assertSame($rebuilt, $chess->hash(), "hash drift after move $san");
        }

        foreach (\array_reverse($moves) as $san) {
            $chess->undo();
            $rebuilt = (new Chess($chess->fen()))->hash();
            self::assertSame($rebuilt, $chess->hash(), "hash drift after undo of $san");
        }

        // En passant scenario
        $epChess = new Chess('rnbqkbnr/ppp1pppp/8/3pP3/8/8/PPPP1PPP/RNBQKBNR w KQkq d6 0 3');
        $hashBeforeEp = $epChess->hash();
        $rebuilt = (new Chess($epChess->fen()))->hash();
        self::assertSame($rebuilt, $hashBeforeEp, 'hash must be correct for position with available EP');

        $epChess->move('exd6'); // en passant capture
        $rebuilt = (new Chess($epChess->fen()))->hash();
        self::assertSame($rebuilt, $epChess->hash(), 'hash drift after en passant capture');

        $epChess->undo();
        $rebuilt = (new Chess($epChess->fen()))->hash();
        self::assertSame($rebuilt, $epChess->hash(), 'hash drift after undo of en passant');
    }

    #[Test]
    public function hashIgnoresEpSquareWhenCaptureLeavesKingInCheck(): void
    {
        $chess = new Chess('8/8/8/8/R3p2k/8/3P4/4K3 w - - 0 1');
        $chess->move('d4'); // exd3 is illegal: e4 is pinned by Ra4
        $withoutEp = new Chess('8/8/8/8/R2Pp2k/8/8/4K3 b - - 0 1');

        self::assertSame($withoutEp->hash(), $chess->hash());
        self::assertSame((new Chess($chess->fen()))->hash(), $chess->hash(), 'incremental and rebuilt hash must match');
    }

    #[Test]
    public function hashKeepsEpSquareWhenCaptureIsLegal(): void
    {
        $chess = new Chess('8/8/8/8/4p2k/8/3P4/R3K3 w - - 0 1');
        $chess->move('d4');
        $withoutEp = new Chess('8/8/8/8/3Pp2k/8/8/R3K3 b - - 0 1');

        self::assertNotSame($withoutEp->hash(), $chess->hash());
        self::assertSame((new Chess($chess->fen()))->hash(), $chess->hash(), 'incremental and rebuilt hash must match');
    }

    #[Test]
    public function threefoldRepetitionIgnoresIllegalEpCapture(): void
    {
        $chess = new Chess('8/8/8/8/R3p2k/8/3P4/4K3 w - - 0 1');
        foreach (['d4', 'Kh5', 'Ke2', 'Kh4', 'Ke1', 'Kh5', 'Ke2', 'Kh4', 'Ke1'] as $move) {
            self::assertNotNull($chess->move($move), $move);
        }

        self::assertTrue($chess->inThreefoldRepetition());
    }
}
