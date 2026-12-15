<?php

declare(strict_types=1);

namespace PChess\Chess\Test;

use PChess\Chess\Piece;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PieceTest extends TestCase
{
    #[Test]
    public function pieceString(): void
    {
        $piece = new Piece('p', 'w');
        self::assertEquals('P', (string) $piece);
    }

    #[Test]
    public function json(): void
    {
        $piece = new Piece('p', 'w');
        self::assertEquals('"P"', \json_encode($piece, JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function invalidPieceType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid piece type');
        new Piece('z', 'w');
    }

    #[Test]
    public function invalidPieceColor(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid piece color');
        new Piece('p', 'y');
    }
}
