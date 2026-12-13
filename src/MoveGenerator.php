<?php

declare(strict_types=1);

namespace PChess\Chess;

/**
 * Generates moves for the side to move.
 *
 * Legality is checked by playing each pseudo-legal move on the position
 * and taking it back. The position is read, never copied:
 * in-place make/undo is what keeps generation fast.
 */
final class MoveGenerator
{
    private const SECOND_RANK = [Piece::BLACK => Board::RANK_7, Piece::WHITE => Board::RANK_2];

    /** @var array<string, array<int, Move>> */
    private array $cache = [];

    /**
     * @return array<int, Move>
     */
    public function generate(Position $position, ?int $square = null, bool $legal = true): array
    {
        // the hash drops an ep square with no legal capture, but pseudo-legal moves still include that capture
        $cacheKey = $position->hash().'|'.($square === null ? 'all' : (string) $square).'|'
            .($legal ? '1' : '0|'.($position->epSquare ?? '-'));
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $moves = self::pseudoLegal($position, $square);
        if ($legal) {
            $moves = self::filterLegal($position, $moves);
        }

        return $this->cache[$cacheKey] = $moves;
    }

    /**
     * All moves, including those that leave the king in check.
     *
     * @return array<int, Move>
     */
    private static function pseudoLegal(Position $position, ?int $square): array
    {
        $moves = [];
        $board = $position->board;
        $us = $position->turn;
        $them = $us === Piece::WHITE ? Piece::BLACK : Piece::WHITE;

        if (null !== $square) {
            $firstSquare = $lastSquare = $square;
            $singleSquare = true;
        } else {
            $firstSquare = Board::SQUARES['a8'];
            $lastSquare = Board::SQUARES['h1'];
            $singleSquare = false;
        }

        for ($i = $firstSquare; $i <= $lastSquare; ++$i) {
            if (($i & 0x88) > 0) {
                $i += 7;
                continue;
            } // check edge of board

            $piece = $board[$i];
            if ($piece === null || $piece->getColor() !== $us) {
                continue;
            }

            if ($piece->isPawn()) {
                // single square, non-capturing
                $to = $i + Piece::PAWN_OFFSETS[$us][0];
                if ($board[$to] === null) {
                    self::addMove($us, $board, $moves, $i, $to, Move::BITS['NORMAL']);

                    // double square
                    $to = $i + Piece::PAWN_OFFSETS[$us][1];
                    if (self::SECOND_RANK[$us] === Board::rank($i) && $board[$to] === null) {
                        self::addMove($us, $board, $moves, $i, $to, Move::BITS['BIG_PAWN']);
                    }
                }

                // pawn captures
                for ($j = 2; $j < 4; ++$j) {
                    $to = $i + Piece::PAWN_OFFSETS[$us][$j];
                    if (($to & 0x88) > 0) {
                        continue;
                    }
                    if ($board[$to] !== null) {
                        if ($board[$to]->getColor() === $them) {
                            self::addMove($us, $board, $moves, $i, $to, Move::BITS['CAPTURE']);
                        }
                    } elseif ($to === $position->epSquare) {
                        self::addMove($us, $board, $moves, $i, $to, Move::BITS['EP_CAPTURE']);
                    }
                }
            } else {
                foreach (Piece::OFFSETS[$piece->getType()] as $offset) {
                    $to = $i;

                    while (true) {
                        $to += $offset;
                        if (($to & 0x88) > 0) {
                            break;
                        }

                        if ($board[$to] === null) {
                            self::addMove($us, $board, $moves, $i, $to, Move::BITS['NORMAL']);
                        } else {
                            if ($board[$to]->getColor() === $us) {
                                break;
                            }
                            self::addMove($us, $board, $moves, $i, $to, Move::BITS['CAPTURE']);
                            break;
                        }

                        if ($piece->isKnight() || $piece->isKing()) {
                            break;
                        }
                    }
                }
            }
        }

        // castling
        // a) we're generating all moves
        // b) we're doing single square move generation on king's square
        $king = $position->kings[$us];
        if (!$singleSquare || $lastSquare === $king) {
            if (($position->castling[$us] & Move::BITS['KSIDE_CASTLE']) > 0) {
                \assert(null !== $king);
                $castlingTo = $king + 2;

                if (
                    self::isOwnRook($board[Board::ROOKS[$us][1]['square']], $us) &&
                    $board[$king + 1] === null &&
                    $board[$castlingTo] === null &&
                    !$board->isAttacked($them, $king) &&
                    !$board->isAttacked($them, $king + 1) &&
                    !$board->isAttacked($them, $castlingTo)
                ) {
                    self::addMove($us, $board, $moves, $king, $castlingTo, Move::BITS['KSIDE_CASTLE']);
                }
            }

            if (($position->castling[$us] & Move::BITS['QSIDE_CASTLE']) > 0) {
                \assert(null !== $king);
                $castlingTo = $king - 2;

                if (
                    self::isOwnRook($board[Board::ROOKS[$us][0]['square']], $us) &&
                    $board[$king - 1] === null &&
                    $board[$king - 2] === null && // $castlingTo
                    $board[$king - 3] === null && // col "b", next to rook
                    !$board->isAttacked($them, $king) &&
                    !$board->isAttacked($them, $king - 1) &&
                    !$board->isAttacked($them, $castlingTo)
                ) {
                    self::addMove($us, $board, $moves, $king, $castlingTo, Move::BITS['QSIDE_CASTLE']);
                }
            }
        }

        return $moves;
    }

    /**
     * A castling right alone is not enough: the right can be stale after remove() or a direct board write.
     */
    private static function isOwnRook(?Piece $piece, string $us): bool
    {
        return $piece !== null && $piece->getType() === Piece::ROOK && $piece->getColor() === $us;
    }

    /**
     * Drops moves that leave our king attacked.
     *
     * @param array<int, Move> $moves
     *
     * @return array<int, Move>
     */
    private static function filterLegal(Position $position, array $moves): array
    {
        $us = $position->turn;

        $legalMoves = [];
        foreach ($moves as $move) {
            $position->make($move);
            if (!$position->kingAttacked($us)) {
                $legalMoves[] = $move;
            }
            $position->undo();
        }

        return $legalMoves;
    }

    /**
     * @param array<Move> $moves
     */
    private static function addMove(string $turn, Board $board, array &$moves, int $from, int $to, int $flags): void
    {
        // if pawn promotion
        if ($board[$from] !== null && $board[$from]->isPawn() && (Board::rank($to) === Board::RANK_8 || Board::rank($to) === Board::RANK_1)) {
            foreach ([Piece::QUEEN, Piece::ROOK, Piece::BISHOP, Piece::KNIGHT] as $promotionPiece) {
                $moves[] = Move::buildMove($turn, $board, $from, $to, $flags, $promotionPiece);
            }
        } else {
            $moves[] = Move::buildMove($turn, $board, $from, $to, $flags);
        }
    }
}
