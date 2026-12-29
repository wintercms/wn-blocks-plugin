<div class="field-blocks"
    data-control="fieldblocks"
    <?= $titleFrom ? 'data-title-from="'.$titleFrom.'"' : '' ?>
    <?= $minItems ? 'data-min-items="'.$minItems.'"' : '' ?>
    <?= $maxItems ? 'data-max-items="'.$maxItems.'"' : '' ?>
    <?= $style ? 'data-style="'.$style.'"' : '' ?>
    data-mode="<?= $mode ?>"
    data-add-handler="<?= $this->getEventHandler('onAddItem') ?>"
    data-copy-handler="<?= $this->getEventHandler('onCopyItem') ?>"
    data-block-codes="<?= e(implode(',', array_keys($groupDefinitions))) ?>"
    <?= $mode === 'grid' ? 'data-columns="' . $columns . '"' : '' ?>
    <?php if ($sortable): ?>
    data-sortable="true"
    data-sortable-container="#<?= $this->getId('items') ?>"
    data-sortable-handle=".<?= $this->getId('items') ?>-handle"
    <?php endif; ?>
>
    <?php if (!$this->previewMode): ?>
        <input type="hidden" name="<?= $this->getFieldName(); ?>">
    <?php endif ?>

    <ul id="<?= $this->getId('items') ?>" class="field-repeater-items field-block-items">
        <?php foreach ($formWidgets as $index => $widget): ?>
            <?= $this->makePartial('block_item', [
                'widget' => $widget,
                'indexValue' => $index,
                'height' => ($mode === 'grid') ? $rowHeight : null,
            ]) ?>
        <?php endforeach ?>

        <?= $this->makePartial('block_add_item', [
            'useGroups' => $useGroups,
            'height' => ($mode === 'grid') ? $rowHeight : null,
        ]) ?>
    </ul>

    <?php if (!$this->previewMode): ?>
        <input type="hidden" name="<?= $this->alias; ?>_loaded" value="1">
    <?php endif ?>

    <script type="text/template" data-group-palette-template>
        <div class="popover-head">
            <h3><?= e(trans($prompt)) ?></h3>
            <button type="button" class="close"
                data-dismiss="popover"
                aria-hidden="true">&times;</button>
        </div>
        <div class="blocks-group-search-container">
            <div>
                <label for="blocks-group-search-<?= $this->getId() ?>" class="sr-only">Search items</label>
                <i class="icon-search"></i>
                <input type="text"
                    id="blocks-group-search-<?= $this->getId() ?>"
                    class="form-control blocks-group-search"
                    placeholder="Search items..."
                    autocomplete="off">
                <button type="button" class="blocks-group-search-clear">
                    <i class="icon-close"></i>
                </button>
            </div>
        </div>
        <div class="blocks-group-no-results">
            No items found
        </div>
        <div class="popover-fixed-height blocks-group-items-container">
            <div class="control-scrollpad" data-control="scrollpad">
                <div class="scroll-wrapper">

                    <div class="control-filelist filelist-hero blocks-group-grid" data-control="filelist">
                        <?php foreach ($groupDefinitions as $item): ?>
                            <div class="blocks-group-item">
                                <a
                                    href="javascript:;"
                                    data-repeater-add
                                    data-request="<?= $this->getEventHandler('onAddItem') ?>"
                                    data-request-data="_repeater_group: '<?= $item['code'] ?>'">
                                    <i class="<?= $item['icon'] ?>"></i>
                                    <div>
                                        <span class="title"><?= e(trans($item['name'])) ?></span>
                                        <span class="description"><?= e(trans($item['description'])) ?></span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach ?>
                    </div>

                </div>
            </div>
        </div>
    </script>

    <?php
    /*
     * Inline bootstrap for copying and pasting blocks. Loaded inline (rather than
     * only via addJs) so it is guaranteed to reach the page regardless of widget
     * asset-path resolution or the asset combiner. A global guard ensures the
     * handlers are registered only once even when several block widgets render on
     * the same page.
     *
     * Copying a block round-trips to the server (onCopyItem), which builds the
     * item's Form widget and calls getSaveData(). This correctly captures every
     * field type (switches, mediafinders, nested repeaters) which a client-side
     * DOM scrape cannot. Pasting posts the clipboard payload back to onAddItem as
     * `_paste_data`, and the server renders the new item fully populated.
     */
    ?>
    <script>
    (function () {
        if (window.__blockEnhancementsInit) { return; }
        window.__blockEnhancementsInit = true;

        var CLIPBOARD_KEY = 'wnBlocksClipboard';

        // --- inject toolbar styles once ------------------------------------
        // Kept here (rather than only in blocks.less) so the per-block toolbar
        // (collapse / copy / add-or-paste before / config / delete) renders
        // correctly even if the compiled CSS is stale.
        (function injectToolbarCss() {
            if (document.getElementById('wn-blocks-toolbar-css')) { return; }
            var css =
                '.field-block-item>.repeater-item-remove.block-item-toolbar{width:auto!important;' +
                'height:auto!important;display:inline-flex!important;align-items:center;' +
                'gap:1px;top:4px;right:5px;white-space:nowrap}' +
                '.block-item-action{float:none;flex:0 0 auto;display:inline-flex;' +
                'align-items:center;justify-content:center;width:22px;height:22px;padding:0;' +
                'margin:0;border:0;background:none;cursor:pointer;color:#333;opacity:.6;' +
                'font-size:13px;line-height:1;border-radius:3px;' +
                'transition:background .15s,color .15s,opacity .15s}' +
                '.block-item-action>i{line-height:1}' +
                '.block-item-action:hover,.block-item-action:focus{opacity:1;' +
                'background:rgba(0,0,0,.06);color:#333;text-decoration:none}' +
                '.block-item-action-remove:hover{color:#cc3300}' +
                '.block-item-toolbar.disabled>.block-item-action-remove{display:none!important}' +
                '.field-block-item.collapsed>.repeater-item-remove .repeater-item-collapse-one' +
                '{transform:rotate(180deg)}';
            var style = document.createElement('style');
            style.id = 'wn-blocks-toolbar-css';
            style.textContent = css;
            (document.head || document.documentElement).appendChild(style);
        })();

        // --- safe sessionStorage helpers -----------------------------------
        function ssGet(key) {
            try { return window.sessionStorage.getItem(key); } catch (e) { return null; }
        }
        function ssSet(key, val) {
            try { window.sessionStorage.setItem(key, val); } catch (e) {}
        }

        // --- block clipboard (copy / paste) ---------------------------------
        function getClipboard() {
            try {
                var raw = ssGet(CLIPBOARD_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) { return null; }
        }

        // Copy a block item's full saved data to the clipboard via the server.
        // A server round-trip (onCopyItem -> Form::getSaveData) captures every
        // field type correctly — switches, mediafinders, nested repeaters — which
        // a client-side DOM scrape cannot. Stored payload: { group, config, data }.
        // `done(payload)` runs once the clipboard has been set.
        function copyItemToClipboard(li, done) {
            if (typeof $ === 'undefined' || !li) { return; }
            var fieldBlocks = li.closest('.field-blocks');
            var handler = fieldBlocks && fieldBlocks.getAttribute('data-copy-handler');
            var index = li.getAttribute('data-block-index');
            var group = li.getAttribute('data-block-group');
            if (!handler || index === null) { return; }
            $(fieldBlocks).request(handler, {
                data: { _repeater_index: index, _repeater_group: group },
                success: function (response) {
                    var payload;
                    try { payload = JSON.parse(response.result); } catch (e) { return; }
                    if (!payload || !payload.group) { return; }
                    ssSet(CLIPBOARD_KEY, JSON.stringify(payload));
                    if (typeof done === 'function') { done(payload); }
                }
            });
        }

        // Is the given block code offered by this widget? Reads the explicit
        // data-block-codes list rendered server-side on the .field-blocks element.
        function blockTypeAvailable(fieldBlocks, group) {
            if (!fieldBlocks) { return false; }
            var list = fieldBlocks.getAttribute('data-block-codes') || '';
            return list.split(',').indexOf(group) !== -1;
        }

        // The onAddItem AJAX handler name, rendered server-side on .field-blocks.
        function findAddHandler(fieldBlocks) {
            return fieldBlocks ? fieldBlocks.getAttribute('data-add-handler') : null;
        }

        // onAddItem returns an empty add-item plus a fresh one; the core popover
        // flow removes the empty leftovers afterwards, but our direct requests
        // bypass that — so replicate the cleanup ourselves to avoid stray
        // "Add new item" buttons piling up.
        function cleanupAddItems(fieldBlocks) {
            if (typeof $ === 'undefined' || !fieldBlocks) { return; }
            $(fieldBlocks).find('.field-repeater-items > .field-repeater-add-item')
                .each(function () {
                    if (this.children.length === 0) { $(this).remove(); }
                });
        }

        // The core widget instance behind a .field-blocks element.
        function widgetFor(fieldBlocks) {
            return (typeof $ !== 'undefined' && fieldBlocks) ? $(fieldBlocks).data('wn.blocks') : null;
        }

        function itemsOf(fieldBlocks) {
            return $(fieldBlocks).children('.field-repeater-items').children('.field-block-item');
        }

        function isFull(fieldBlocks) {
            var widget = widgetFor(fieldBlocks);
            var max = widget && widget.options && widget.options.maxItems;
            return !!max && itemsOf(fieldBlocks).length >= max;
        }

        // The bookkeeping core does after its own add requests. Ours start on
        // .field-blocks, which core's delegated handler does not match.
        function afterPaste(fieldBlocks, targetLi, position) {
            var added = itemsOf(fieldBlocks).last()[0];
            // Mark it before the page observer runs, so that an "add before"
            // started while this request was in flight does not take this block.
            if (added) { added.__blockPasted = true; }
            if (added && targetLi && targetLi.parentNode === added.parentNode) {
                added.parentNode.insertBefore(
                    added,
                    position === 'before' ? targetLi : targetLi.nextSibling
                );
            }
            cleanupAddItems(fieldBlocks);
            var widget = widgetFor(fieldBlocks);
            if (widget) { widget.togglePrompt(); }
            $(fieldBlocks).closest('[data-field-name]').trigger('change.oc.formwidget');
        }

        // Fire onAddItem with the copied block's data so the server renders the
        // new item fully populated. Each request keeps its own destination, so a
        // failed or overlapping request cannot move another block.
        // `position` is 'after' or 'before', relative to `targetLi`; without a
        // target the item stays at the end.
        function requestPaste(fieldBlocks, payload, targetLi, position) {
            var handler = findAddHandler(fieldBlocks);
            if (!handler || typeof $ === 'undefined' || !payload || !payload.group) { return; }
            if (isFull(fieldBlocks)) { return; }
            $(fieldBlocks).request(handler, {
                data: {
                    _repeater_group: payload.group,
                    _paste_data: JSON.stringify(payload.data || {}),
                    _paste_config: payload.config || ''
                },
                success: function (data, textStatus, jqXHR) {
                    var update = this.success(data, textStatus, jqXHR);
                    if (update) {
                        update.done(function () {
                            afterPaste(fieldBlocks, targetLi, position);
                        });
                    }
                }
            });
        }

        // Collapse chevron (moved into the toolbar, so the core delegated handler
        // — bound to .repeater-item-collapse .repeater-item-collapse-one — no longer
        // fires on it). Toggle the item's collapsed state ourselves; the CSS handles
        // the rest. Document-level delegation also covers dynamically added blocks.
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.block-item-toolbar .repeater-item-collapse-one');
            if (!btn) { return; }
            e.preventDefault();
            e.stopPropagation();
            // Core's own handler covers accordion mode, Ctrl/Meta-click and the
            // collapsed title.
            var widget = widgetFor(btn.closest('.field-blocks'));
            if (widget) { widget.toggleCollapse(e); }
        });

        // Copy button: place the block's field values on the clipboard (non-destructive).
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-block-copy]');
            if (!btn) { return; }
            e.preventDefault();
            e.stopPropagation();
            var li = btn.closest('.field-block-item');
            copyItemToClipboard(li);
        });

        // Remember which widget's Add-Item palette is open, so a paste entry
        // injected into the (body-level) popover knows where to insert.
        // A real click on an add button also drops any "insert before" target left
        // over from a palette that was closed without a choice. The scripted click
        // used by the insert-before button is not trusted, so its target survives.
        document.addEventListener('click', function (e) {
            var add = e.target.closest('[data-repeater-add-group]');
            if (!add) { return; }
            window.__activeBlocksWidget = add.closest('.field-blocks');
            if (e.isTrusted) { window.__pendingPasteMove = null; }
        }, true);

        // Inject a "Paste block" entry at the top of the Add-Item palette grid.
        // Looks identical to real block items. Injected once per palette open;
        // subsequent MutationObserver calls hit the early-exit guard (matching
        // data-paste-group) and make no DOM changes, so the observer loop stops.
        function injectPalettePaste(grid) {
            var cb = getClipboard();
            var fieldBlocks = window.__activeBlocksWidget;
            var show = !!(cb && cb.group && blockTypeAvailable(fieldBlocks, cb.group));

            var existing = grid.querySelector('.blocks-paste-item');
            if (existing) {
                // Already injected with the right group — nothing to do.
                if (show && existing.dataset.pasteGroup === cb.group) { return; }
                existing.remove();
            }
            if (!show) { return; }

            var capturedFieldBlocks = fieldBlocks;
            var capturedGroup = cb.group;
            var capturedPayload = cb;

            var a = document.createElement('a');
            a.href = 'javascript:;';
            a.innerHTML =
                '<i class="icon-paste"></i>' +
                '<div><span class="title">Paste block</span>' +
                '<span class="description">Insert copied block</span></div>';
            a.addEventListener('click', function () {
                // If this palette was opened via a per-item "insert before" button,
                // window.__pendingPasteMove still holds that target/position (nothing
                // has cleared it yet, since no new .field-block-item exists) — honour
                // it so "Paste block" lands in the same place a normal add would.
                // Opened from the bottom "Add new item" control, there's no pending
                // target, so this just appends as before.
                var pending = window.__pendingPasteMove;
                window.__pendingPasteMove = null;
                requestPaste(
                    capturedFieldBlocks,
                    capturedPayload,
                    pending ? pending.targetLi : null,
                    pending ? pending.position : 'after'
                );
            });

            var item = document.createElement('div');
            item.className = 'blocks-group-item blocks-paste-item';
            item.dataset.pasteGroup = capturedGroup;
            item.appendChild(a);
            grid.insertBefore(item, grid.firstChild);
        }

        // Insert-before button on each block item — opens the same "add block"
        // type palette as the bottom "Add new item" control (including its
        // injected "Paste block" entry when the clipboard holds something this
        // widget accepts, so one button covers both "add a new block" and
        // "paste the copied block" here). The resulting <li> — whichever kind —
        // is moved to sit above this item instead of being appended at the end,
        // via the same pending-move mechanism the palette's paste entry uses.
        //
        // Preferred path: call the widget's own clickAddGroupButton directly so
        // the popover anchors at the button the user actually clicked (proven
        // to exist and work, since clicking the real "Add new item" control —
        // the fallback below — successfully opens it, just anchored in the
        // wrong place). Falls back to clicking the real control only if the
        // widget instance can't be found for some reason.
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-block-insert-before]');
            if (!btn) { return; }
            e.preventDefault();
            e.stopPropagation();
            var li = btn.closest('.field-block-item');
            var fieldBlocks = btn.closest('.field-blocks');
            if (!li || !fieldBlocks) { return; }

            window.__activeBlocksWidget = fieldBlocks;
            // Remember which blocks already exist, so that dragging one of them
            // later is not mistaken for the block being added.
            var existing = new WeakSet(itemsOf(fieldBlocks).toArray());
            window.__pendingPasteMove = { targetLi: li, position: 'before', existing: existing };

            var instance = (typeof $ !== 'undefined') ? $(fieldBlocks).data('wn.blocks') : null;
            if (instance && typeof instance.clickAddGroupButton === 'function') {
                instance.clickAddGroupButton({ target: btn });
                return;
            }

            var addBtn = fieldBlocks.querySelector(
                '.field-repeater-add-item > [data-repeater-add-group]'
            );
            if (addBtn) { addBtn.click(); }
        });

        // Add the "Paste block" entry to any open Add-Item palette grid;
        // the data-paste-group guard makes it idempotent.
        function applyPalettePaste() {
            document.querySelectorAll('.blocks-group-grid').forEach(injectPalettePaste);
        }

        // --- lazy rich-text (WYSIWYG) editor init --------------------------
        // Each richeditor field was rendered with data-control-deferred instead
        // of data-control (see _block_item.php) so core's own
        // `$(document).render()` scan skips it. Boot the real editor only once
        // its block scrolls near the viewport, instead of every rich-text block
        // on the page paying for a Froala instance at once.
        function activateRichEditor(el) {
            if (typeof $ === 'undefined' || !el || el.hasAttribute('data-control')) { return; }
            el.removeAttribute('data-control-deferred');
            el.setAttribute('data-control', 'richeditor');
            $(el).richEditor();
        }

        var richEditorObserver = ('IntersectionObserver' in window)
            ? new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) { return; }
                    activateRichEditor(entry.target);
                    richEditorObserver.unobserve(entry.target);
                });
            }, { rootMargin: '200px 0px' })
            : null;

        function observeDeferredRichEditors() {
            document.querySelectorAll('[data-control-deferred="richeditor"]').forEach(function (el) {
                if (richEditorObserver) {
                    richEditorObserver.observe(el);
                } else {
                    // No IntersectionObserver support — fall back to core's
                    // normal "initialize everything immediately" behaviour.
                    activateRichEditor(el);
                }
            });
        }

        // --- shared init + observer ----------------------------------------
        function runAll() {
            applyPalettePaste();
            observeDeferredRichEditors();
        }

        // Full init on first load — includes add-item cleanup, which the
        // observer only repeats when new DOM nodes actually appear.
        runAll();
        document.querySelectorAll('.field-blocks').forEach(cleanupAddItems);

        // applyPalettePaste and observeDeferredRichEditors walk the whole document
        // with querySelectorAll. Re-running them on every DOM mutation anywhere on a
        // busy backend page (code editors, tooltips, other widgets redrawing) is
        // wasteful, so only do so once a batch added something relevant: a new block
        // item or a newly opened add/paste palette.
        var RELEVANT_SELECTOR = '.field-block-item, .blocks-group-grid, [data-control-deferred="richeditor"]';
        function mutationsAddRelevantNode(mutations) {
            for (var i = 0; i < mutations.length; i++) {
                var added = mutations[i].addedNodes;
                for (var j = 0; j < added.length; j++) {
                    var node = added[j];
                    if (node.nodeType !== 1) { continue; }
                    if (typeof node.matches === 'function' && node.matches(RELEVANT_SELECTOR)) { return true; }
                    if (typeof node.querySelector === 'function' && node.querySelector(RELEVANT_SELECTOR)) { return true; }
                }
            }
            return false;
        }

        var scheduled = false;
        var relevantNewNodes = false;
        var observer = new MutationObserver(function (mutations) {
            // After "add before", move the newly added block <li> above the chosen
            // block, before the debounced runAll fires.
            if (window.__pendingPasteMove) {
                var pending = window.__pendingPasteMove;
                for (var i = 0; i < mutations.length; i++) {
                    mutations[i].addedNodes.forEach(function (node) {
                        if (node.nodeType === 1 && node.classList &&
                                node.classList.contains('field-block-item') &&
                                pending.targetLi.parentNode === node.parentNode &&
                                !pending.existing.has(node) &&
                                !node.__blockPasted) {
                            window.__pendingPasteMove = null;
                            // Move the new item to sit before the chosen block.
                            node.parentNode.insertBefore(node, pending.targetLi);
                        }
                    });
                }
            }

            if (!relevantNewNodes) {
                relevantNewNodes = mutationsAddRelevantNode(mutations);
            }
            if (!relevantNewNodes) { return; }

            if (scheduled) { return; }
            scheduled = true;
            setTimeout(function () {
                scheduled = false;
                relevantNewNodes = false;
                applyPalettePaste();
                observeDeferredRichEditors();
                document.querySelectorAll('.field-blocks').forEach(cleanupAddItems);
            }, 0);
        });
        function startObserving() {
            if (document.body) {
                observer.observe(document.body, { childList: true, subtree: true });
            } else {
                document.addEventListener('DOMContentLoaded', startObserving);
            }
        }
        startObserving();
    })();
    </script>
</div>
