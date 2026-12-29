# Changelog

## Unreleased

### Editor UX
- **Copy and paste blocks**: each block has one horizontal toolbar (collapse,
  copy, add / paste before, config, delete). Copy places the block's full field
  data on the clipboard (`sessionStorage`); a "Paste block" entry in the "Add
  Block" palette inserts it before a chosen block or at the end. The entry only
  appears where the add list offers the copied block type, and nothing is added
  past `maxItems`.
  Direct paste requests run the same empty-add-item cleanup as the core popover
  flow, so "Add new item" rows do not pile up.
- **Server-side copy/paste** — copying a block calls `onCopyItem`, which builds
  the block's Form widget server-side and calls `getSaveData()`. This correctly
  captures every field type — switches, mediafinders, and nested repeaters with
  their own rows — which a client-side DOM scrape cannot. The clipboard payload
  (`{group, config, data}`) is sent back to `onAddItem` as `_paste_data`, which
  seeds the new item via `getValueFromIndex()` before rendering, so the pasted
  block appears fully populated without a round-trip DOM fill step.
- Rich-text editors start only when their block scrolls near the viewport, and
  the page watcher reacts only to added blocks and palettes.
