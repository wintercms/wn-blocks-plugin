# Changelog

## Unreleased

### Collapsible sections
- `.block` `type: section` fields support a `collapsible: true` shorthand, with
  `collapsed: true|false` controlling the initial state.
- Handled via the `data-block-collapsible` attribute and an inline bootstrap in
  the block widget partial, independent of core's collapsible-section JS. This
  fixes the core behaviour where adding an item to a repeater nested inside a
  section re-collapsed it and double-bound its click handler (causing the
  "Add item" stall).
- **Open/closed state now persists** per section across page reloads
  (`localStorage`, keyed by field name and scoped per widget instance).

### Shared field includes
- `.block` definitions may declare a top-level `include:` (string or list) to
  merge `fields` and `config` from external plain-YAML files.
- Included definitions form the base; the block's own definitions override on
  collision. Paths resolve via `File::symbolizePath()` (`$/`, `~/`, `#/`).
- **Nested includes** are resolved recursively, guarded against circular
  references.
- A **schema guard** logs a warning when an include would redefine a field with
  a different `type`.
- Missing include files are skipped and logged as a warning.

### Performance
- **Cross-request config cache** — `BlockManager::getConfigs()` now stores
  built block configs in the Laravel cache (default: file/database driver),
  keyed by an md5 signature of every block file's mtime. On warm requests the
  full config build (~17–97ms for ~100 blocks) is replaced by a cheap mtime
  check (~0.1ms). The cache self-invalidates when any `.block` file changes,
  so no manual `php artisan cache:clear` is needed after editing blocks. A
  per-request in-memory memo prevents even the mtime check from running more
  than once per request.
- **Rich text editors** of blocks start only when they come into view.

### Editor UX
- **Recently used blocks** are pinned to the top of the "add block" palette
  (tracked in `localStorage`, most-recent first).

### Unavailable blocks
- A saved block whose type is no longer available (removed, renamed or excluded
  by `allow`, `ignore` or `tags`) no longer crashes the editor. It is shown with a
  note, can be moved or removed, and keeps its content when the form is saved.

### Tests
- `BlocksTest`: `collapsible`/`collapsed` shorthand translation to
  `data-block-collapsible` / `data-block-collapsible-open`, and that non-section
  / plain-section fields are left untouched.
- `BlockManagerTest`: include merging, block-overrides-include precedence,
  nested includes, circular-include guard, missing-file skip, multiple includes,
  and the no-include no-op.
