<?php

declare(strict_types=1);

namespace PChess\Chess;

/**
 * Properties removed in 1.3, still readable and writable through magic methods. Deprecated.
 *
 * @property ?string             $position         use $hash instead
 * @property ?string             $previousPosition use $previousHash instead
 * @property string              $turn             use $before->turn instead
 * @property array<string, ?int> $kings            use $before->kings instead
 * @property array<string, int>  $castling         use $before->castling instead
 * @property ?int                $epSquare         use $before->epSquare instead
 * @property int                 $halfMoves        use $before->halfMoves instead
 * @property int                 $moveNumber       use $before->moveNumber instead
 *
 * @final
 */
class Entry implements \Stringable
{
    private const LEGACY_PROPERTIES = [
        'position' => 'hash',
        'previousPosition' => 'previousHash',
        'turn' => 'turn',
        'kings' => 'kings',
        'castling' => 'castling',
        'epSquare' => 'epSquare',
        'halfMoves' => 'halfMoves',
        'moveNumber' => 'moveNumber',
    ];

    /** state before the move (the board is shared, not copied) */
    public Position $before;

    /** board hash before the move */
    public ?string $previousHash;

    /** board hash after the move */
    public ?string $hash;

    /**
     * Signature: (Move $move, Position $before, ?string $previousHash = null, ?string $hash = null).
     *
     * The 1.2 signature is still accepted, deprecated:
     * (Move $move, ?string $position, array $kings, array $castling, ?int $epSquare, int $halfMoves, int $moveNumber).
     * $position is the board hash after the move. Only positional arguments are supported for it.
     *
     * @param Position|string|null            $before       Position, or the 1.2 $position hash
     * @param array<string, ?int>|string|null $previousHash hash, or the 1.2 $kings
     * @param array<string, int>|string|null  $hash         hash, or the 1.2 $castling
     */
    public function __construct(
        public Move $move,
        Position|string|null $before,
        array|string|null $previousHash = null,
        array|string|null $hash = null,
        ?int $epSquare = null,
        int $halfMoves = 0,
        int $moveNumber = 1,
    ) {
        if ($before instanceof Position) {
            if (\is_array($previousHash) || \is_array($hash)) {
                throw new \TypeError('Entry::__construct(): $previousHash and $hash must be of type ?string');
            }
            $this->before = $before;
            $this->previousHash = $previousHash;
            $this->hash = $hash;

            return;
        }

        @\trigger_error('Calling Entry::__construct() with the 1.2 signature is deprecated since p-chess/chess 1.3.1, pass a Position instead.', \E_USER_DEPRECATED);
        if (!\is_array($previousHash) || !\is_array($hash)) {
            throw new \TypeError('Entry::__construct(): with the 1.2 signature, $kings and $castling must be of type array');
        }
        /**
         * @var array<string, ?int> $previousHash
         * @var array<string, int>  $hash
         */
        // the board is never read when rewinding: only the scalar state is
        $this->before = new Position(new Board(), $move->turn, $previousHash, $hash, $epSquare, $halfMoves, $moveNumber);
        // as in 1.2, where the previous position started equal to the given one
        $this->previousHash = $before;
        $this->hash = $before;
    }

    public function __toString(): string
    {
        return (string) $this->move;
    }

    /**
     * By reference, as 1.2 code may call reset() or end() on these, or write into the arrays.
     */
    public function &__get(string $name): mixed
    {
        $target = self::legacyTarget($name);
        if ('hash' === $target) {
            return $this->hash;
        }
        if ('previousHash' === $target) {
            return $this->previousHash;
        }
        $before = $this->before;
        if ('turn' === $target) {
            return $before->turn;
        }
        if ('kings' === $target) {
            return $before->kings;
        }
        if ('castling' === $target) {
            return $before->castling;
        }
        if ('epSquare' === $target) {
            return $before->epSquare;
        }
        if ('halfMoves' === $target) {
            return $before->halfMoves;
        }

        return $before->moveNumber;
    }

    /**
     * Scalars are coerced as for a 1.2 caller without strict_types: '7' becomes 7.
     * A value that cannot be coerced throws a \TypeError, as in 1.2.
     */
    public function __set(string $name, mixed $value): void
    {
        $target = self::legacyTarget($name);
        switch ($target) {
            case 'hash':
                $this->hash = self::toString($name, $value, true);
                break;
            case 'previousHash':
                $this->previousHash = self::toString($name, $value, true);
                break;
            case 'turn':
                $this->before->turn = (string) self::toString($name, $value, false);
                break;
            case 'kings':
                $this->before->kings = $value; // @phpstan-ignore assign.propertyType
                break;
            case 'castling':
                $this->before->castling = $value; // @phpstan-ignore assign.propertyType
                break;
            case 'epSquare':
                $this->before->epSquare = self::toInt($name, $value, true);
                break;
            case 'halfMoves':
                $this->before->halfMoves = (int) self::toInt($name, $value, false);
                break;
            default:
                $this->before->moveNumber = (int) self::toInt($name, $value, false);
        }
    }

    public function __isset(string $name): bool
    {
        if (!isset(self::LEGACY_PROPERTIES[$name])) {
            return false;
        }

        return null !== @$this->__get($name);
    }

    private static function toInt(string $name, mixed $value, bool $nullable): ?int
    {
        if (\is_int($value) || (null === $value && $nullable)) {
            return $value;
        }
        if (\is_bool($value)) {
            return (int) $value;
        }
        if (\is_string($value) && \is_numeric($value)) {
            $value = +$value;
        }
        if (\is_int($value)) {
            return $value;
        }
        // (float) PHP_INT_MIN is exactly -2^63, so its negation is the first float past PHP_INT_MAX
        if (\is_float($value) && $value >= (float) \PHP_INT_MIN && $value < -(float) \PHP_INT_MIN) {
            if (\floor($value) !== $value) {
                @\trigger_error(\sprintf('Implicit conversion from float %s to int loses precision', \var_export($value, true)), \E_USER_DEPRECATED);
            }

            return (int) $value;
        }

        throw self::typeError($name, $nullable ? '?int' : 'int', $value);
    }

    private static function toString(string $name, mixed $value, bool $nullable): ?string
    {
        if (\is_string($value) || (null === $value && $nullable)) {
            return $value;
        }
        if (\is_int($value) || \is_float($value) || \is_bool($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        throw self::typeError($name, $nullable ? '?string' : 'string', $value);
    }

    private static function typeError(string $name, string $type, mixed $value): \TypeError
    {
        return new \TypeError(\sprintf('Cannot assign %s to property %s::$%s of type %s', \get_debug_type($value), self::class, $name, $type));
    }

    private static function legacyTarget(string $name): string
    {
        if (!isset(self::LEGACY_PROPERTIES[$name])) {
            throw new \Error(\sprintf('Undefined property: %s::$%s', self::class, $name));
        }
        $target = self::LEGACY_PROPERTIES[$name];
        $replacement = 'hash' === $target || 'previousHash' === $target ? $target : 'before->'.$target;
        @\trigger_error(\sprintf('Property Entry::$%s is deprecated since p-chess/chess 1.3.1, use $%s instead.', $name, $replacement), \E_USER_DEPRECATED);

        return $target;
    }
}
