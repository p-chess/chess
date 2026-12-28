# History

The `\Pchess\Chess\History` class contains instances of `\Pchess\Chess\Entry`.
Each entry is a value object representing a record of a move in [`\Pchess\Chess\Chess`](chess.md).

The `Entry` object is composed by the following properties:

| Property        | Type     | Description                                 |
|-----------------|----------|---------------------------------------------|
| `$move`         | Move     | [Move object](move.md)                      |
| `$before`       | Position | state before the move (see below)           |
| `$previousHash` | ?string  | a hash of the board before the move         |
| `$hash`         | ?string  | a hash of the board after the move          |

`$before` is a [Position](position.md) snapshot.
Note that `$before->board` is the live board, not a copy: undoing a move restores it from the `Move` itself.

`Entry` is marked `@final` since 1.4. It will become `final` in 2.0.

Only moves played with `Chess::move()` are recorded. Moves played internally to check legality are not.

## Deprecated 1.2 API

Still supported in 1.x, with an `E_USER_DEPRECATED` notice. Removed in 2.0.

* Constructor `new Entry($move, $position, $kings, $castling, $epSquare, $halfMoves, $moveNumber)`, positional arguments only.
  `$position` (the hash after the move) fills both `$hash` and `$previousHash`. The other values fill `$before`, on an empty board.
* Properties `$position` and `$previousPosition`: use `$hash` and `$previousHash`.
* Properties `$turn`, `$kings`, `$castling`, `$epSquare`, `$halfMoves` and `$moveNumber`: use the same names on `$before`.
* Writes to the scalar properties are coerced as for a caller without `strict_types` (`'7'` becomes `7`), whatever the caller's mode.
