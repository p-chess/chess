# Chess

The `\Pchess\Chess\Chess` class is the main class of Chess library.
It represents a chess game.

> [!NOTE]
> Since 1.4 the class is marked `@final`. It will become `final` in 2.0, and its protected members will become private.
> Use composition instead of extending it: `position()` exposes the state a subclass used to read from `$position`,
> and [`MoveGenerator::generate()`](move_generator.md) covers `generateMoves()`.

## Main method

### `__construct(?string $fen, ?History $history)`

This is the main method. If you invoke it without arguments, you simply get an instance of the class.
If you decide to start a game from a particular position, you can pass it as the first argument,
in [FEN](https://en.wikipedia.org/wiki/Forsyth%E2%80%93Edwards_Notation) notation.
Also, you can pass a [`\Pchess\Chess\History`](history.md) object (which is supposed to be consistent
with the first argument, even if no check is performed).
  
## Move-related

### `move(string|array $sanOrArray): ?Move`

The main method used to move a piece from a starting position to an ending position.
You can provide such information as a string in [SAN](https://en.wikipedia.org/wiki/Algebraic_notation_(chess))
notation (e.g. "Nxb7") or as an array with `from` and `to` keys. A possible `promotion` key can be used too.
If the move is legal, a [`\Pchess\Chess\Move`](move.md) object is returned.

### `undo(): ?Move`
  
Cancels the last move (which is returned). If no move is present in history, the method returns `null`;

### `moves(int $square): array`

Gets a list of allowed moves. If you pass a square, only moves originating from that square are returned.
Otherwise, every possible move is returned.
The square must be passed as an integer, as coded in the [`\Pchess\Chess\Board::SQUARES`](board.md) constant.

## Board reading & writing
  
### `get(string $square): ?Piece`

Gets the [`\Pchess\Chess\Piece`](piece.md) placed in a square, if any. The square must be passed a string, as coded in
the [`\Pchess\Chess\Board::SQUARES`](board.md) constant.

### `put(Piece $piece, string $square): bool`

Alters the board, by putting a new [`\Pchess\Chess\Piece`](piece.md) in a square.
The square must be passed a string, as coded in the [`\Pchess\Chess\Board::SQUARES`](board.md) constant.
Please note that you cannot put two Kings of the same color on the board. If you do so, the method returns `false`.

### `remove(string $square): bool`

Removes a piece from the board.

## Game situation checks

### `inCheck(): bool`

Checks if a king is under attack.

### `inCheckmate(): bool`

Checks if there's a checkmate.

### `inStalemate(): bool`

Checks if there's a stalemate (i.e., the king cannot make any legal move).

### `insufficientMaterial(): bool`

Checks if material is insufficient to continue the game (e.g. only kings are left).

### `inThreefoldRepetition(): bool`

Checks if the same position occurred at least three times in the game, including the starting position.
The starting position is not counted for [history](history.md) entries built with the deprecated 1.2 constructor.

### `halfMovesExceeded(): bool`

Checks if [fifty-move rule](https://en.wikipedia.org/wiki/Fifty-move_rule) is applicable.

### `inDraw(): bool`

Checks if there is a draw.

### `gameOver(): bool`

Checks if the game is over.

## Utilities

### `fen(): string`

Gets the current position in [FEN](https://en.wikipedia.org/wiki/Forsyth%E2%80%93Edwards_Notation) notation.

### `position(): Position`

Gets the live [`\Pchess\Chess\Position`](position.md): board, side to move, castling rights, en passant square and counters.
It is the same object the game uses, so changing it changes the game.

### `hash(): string`

Gets the [Zobrist](https://www.chessprogramming.org/Zobrist_Hashing) key of the current position.
It covers board, side to move, castling rights and the en passant square when a legal en passant capture exists, not the move counters.
Useful as a key for transposition tables, opening books or repetition detection.

### `getHistory(): History`

Gets the [`\Pchess\Chess\Board\History`](history.md) object.

## Public Properties

| Property | Type   | Description               |
|----------|--------|---------------------------|
| `$board` | Board  | [Board object](board.md)  |
| `$turn`  | string | current turn ("w" or "b") |

