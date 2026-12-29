# Changelog

## Unreleased

### Performance
- **Cross-request config cache** — `BlockManager::getConfigs()` now stores
  built block configs in the Laravel cache (default: file/database driver),
  keyed by an md5 signature of every block file's mtime. On warm requests the
  full config build (~17–97ms for ~100 blocks) is replaced by a cheap mtime
  check (~0.1ms). The cache self-invalidates when any `.block` file changes,
  so no manual `php artisan cache:clear` is needed after editing blocks. A
  per-request in-memory memo prevents even the mtime check from running more
  than once per request.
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

### Editor UX
- **Recently used blocks** are pinned to the top of the "add block" palette
  (tracked in `localStorage`, most-recent first).

### Tests
- `BlockManagerTest`: include merging, block-overrides-include precedence,
  nested includes, circular-include guard, missing-file skip, multiple includes,
  and the no-include no-op.
- Fixtures under `tests/fixtures/blocks/includes/`.
