<div class="field-blocks"
    data-control="fieldblocks"
    <?= $titleFrom ? 'data-title-from="'.$titleFrom.'"' : '' ?>
    <?= $minItems ? 'data-min-items="'.$minItems.'"' : '' ?>
    <?= $maxItems ? 'data-max-items="'.$maxItems.'"' : '' ?>
    <?= $style ? 'data-style="'.$style.'"' : '' ?>
    data-mode="<?= $mode ?>"
    data-widget-id="<?= $this->getId() ?>"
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
                                    data-block-code="<?= $item['code'] ?>"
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
     * Inline bootstrap for collapsible sections (persisting open/closed state
     * per section). Loaded inline (rather than only via addJs) so it is
     * guaranteed to reach the page regardless of widget asset-path resolution
     * or the asset combiner. A global guard ensures the handlers are
     * registered only once even when several block widgets render on the
     * same page.
     *
     * Collapse behaviour lives on the data-block-collapsible attribute, which
     * the core form widget's bindCollapsibleSections() never selects — so
     * core cannot re-collapse or double-bind these sections when a nested
     * repeater adds an item.
     */
    ?>
    <script>
    (function () {
        if (window.__blockCollapsibleInit) { return; }
        window.__blockCollapsibleInit = true;

        var READY = 'block-collapsible-ready';
        var COLLAPSE_PREFIX = 'wnBlocksCollapse:';

        function lsGet(key) {
            try { return window.localStorage.getItem(key); } catch (e) { return null; }
        }
        function lsSet(key, val) {
            try { window.localStorage.setItem(key, val); } catch (e) {}
        }

        // A class rather than an inline style, so that expanding a section does not
        // reveal fields that an input trigger has hidden.
        var style = document.createElement('style');
        style.textContent = '.block-section-hidden { display: none !important; }';
        document.head.appendChild(style);

        // The element that takes focus and announces the expanded state
        function toggleTarget(section) {
            return section.querySelector('.field-section') || section;
        }

        function followingFields(section) {
            var els = [], el = section.nextElementSibling;
            while (el && !el.classList.contains('section-field')) {
                els.push(el);
                el = el.nextElementSibling;
            }
            return els;
        }

        function setCollapsed(section, collapsed) {
            section.classList.toggle('collapsed', collapsed);
            toggleTarget(section).setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            followingFields(section).forEach(function (el) {
                el.classList.toggle('block-section-hidden', collapsed);
            });
        }

        // Identifies the block item holding the section. The name of its _group input
        // carries the full field path and the item's index.
        function itemScope(section) {
            var item = section.closest('.field-block-item');
            var input = item && item.querySelector(':scope > .field-repeater-form > input[name$="[_group]"]');
            return input ? input.name + '=' + input.value + ':' : '';
        }

        // Scoped to the widget and the block item, so sections with the same field
        // name don't share state.
        function storageKey(section) {
            var name = section.getAttribute('data-field-name') || '';
            if (!name) { return null; }
            var fieldBlocks = section.closest('.field-blocks');
            var widgetId = fieldBlocks ? (fieldBlocks.getAttribute('data-widget-id') || '') : '';
            return COLLAPSE_PREFIX + (widgetId ? widgetId + ':' : '') + itemScope(section) + name;
        }

        function initSections() {
            document.querySelectorAll(
                '.section-field[data-block-collapsible]:not(.' + READY + ')'
            ).forEach(function (section) {
                section.classList.add(READY);
                var header = section.querySelector('.field-section');
                if (header) { header.classList.add('is-collapsible'); }
                toggleTarget(section).setAttribute('role', 'button');
                toggleTarget(section).setAttribute('tabindex', '0');

                // Restore persisted state if present, else fall back to config default.
                var key = storageKey(section);
                var stored = key ? lsGet(key) : null;
                var collapsed = stored !== null
                    ? stored === '1'
                    : !section.hasAttribute('data-block-collapsible-open');
                setCollapsed(section, collapsed);
            });
        }

        function toggle(section) {
            var collapsed = !section.classList.contains('collapsed');
            setCollapsed(section, collapsed);
            var key = storageKey(section);
            if (key) { lsSet(key, collapsed ? '1' : '0'); }
        }

        document.addEventListener('click', function (e) {
            var section = e.target.closest('.section-field[data-block-collapsible]');
            if (section) { toggle(section); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') { return; }
            var section = e.target.closest('.section-field[data-block-collapsible]');
            if (!section || e.target !== toggleTarget(section)) { return; }
            e.preventDefault();
            toggle(section);
        });

        initSections();

        var scheduled = false;
        var observer = new MutationObserver(function (mutations) {
            if (!mutations.some(function (m) { return m.addedNodes.length > 0; })) { return; }
            if (scheduled) { return; }
            scheduled = true;
            setTimeout(function () {
                scheduled = false;
                initSections();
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

    <?php
    /*
     * Inline bootstrap for "recently used blocks": pins the most recently added
     * block types to the top of the "add block" palette. Loaded inline (rather
     * than only via addJs) so it is guaranteed to reach the page regardless of
     * widget asset-path resolution or the asset combiner. A global guard ensures
     * the handlers are registered only once even when several block widgets
     * render on the same page.
     */
    ?>
    <script>
    (function () {
        if (window.__blockRecentInit) { return; }
        window.__blockRecentInit = true;

        var RECENT_KEY = 'wnBlocksRecent';
        var RECENT_MAX = 6;

        function lsGet(key) {
            try { return window.localStorage.getItem(key); } catch (e) { return null; }
        }
        function lsSet(key, val) {
            try { window.localStorage.setItem(key, val); } catch (e) {}
        }

        function getRecent() {
            try {
                var raw = lsGet(RECENT_KEY);
                var arr = raw ? JSON.parse(raw) : [];
                return Array.isArray(arr) ? arr : [];
            } catch (e) { return []; }
        }

        function pushRecent(code) {
            if (!code) { return; }
            var arr = getRecent().filter(function (c) { return c !== code; });
            arr.unshift(code);
            arr = arr.slice(0, RECENT_MAX);
            lsSet(RECENT_KEY, JSON.stringify(arr));
        }

        // Record a block as recently used whenever one is added from the palette.
        document.addEventListener('click', function (e) {
            var a = e.target.closest('[data-block-code]');
            if (!a) { return; }
            pushRecent(a.getAttribute('data-block-code'));
        });

        // When a palette grid appears, move recently used blocks to the front.
        // Reordering (rather than cloning) avoids duplicates and styling issues
        // and degrades gracefully if the markup differs.
        function applyRecent() {
            document.querySelectorAll('.blocks-group-grid:not([data-recent-processed])')
                .forEach(function (grid) {
                    grid.setAttribute('data-recent-processed', '1');
                    var recent = getRecent();
                    // Reverse so the most recent ends up first after successive prepends.
                    recent.slice().reverse().forEach(function (code) {
                        var link = grid.querySelector('a[data-block-code="' + code + '"]');
                        var item = link && link.closest('.blocks-group-item');
                        if (item && item.parentNode === grid) {
                            grid.insertBefore(item, grid.firstChild);
                        }
                    });
                });
        }

        applyRecent();

        var scheduled = false;
        var observer = new MutationObserver(function (mutations) {
            if (!mutations.some(function (m) { return m.addedNodes.length > 0; })) { return; }
            if (scheduled) { return; }
            scheduled = true;
            setTimeout(function () {
                scheduled = false;
                applyRecent();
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

    <?php
    /*
     * Starts the rich text editors of blocks only when they come into view (see
     * _block_item.php). Starting one editor for every rich text field of a long
     * page at once is what makes such a page slow to open.
     */
    ?>
    <script>
    (function () {
        if (window.__blockLazyEditorsInit) { return; }
        window.__blockLazyEditorsInit = true;

        var SELECTOR = '[data-control-deferred="richeditor"]';

        function activate(el) {
            if (!el.isConnected || !el.matches(SELECTOR)) { return; }
            // A form loaded with AJAX can arrive before the script of the editor
            if (!window.jQuery.fn.richEditor) {
                setTimeout(function () { activate(el); }, 100);
                return;
            }
            el.removeAttribute('data-control-deferred');
            el.setAttribute('data-control', 'richeditor');
            window.jQuery(el).richEditor();
        }

        var viewport = ('IntersectionObserver' in window)
            ? new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) { return; }
                    viewport.unobserve(entry.target);
                    activate(entry.target);
                });
            }, { rootMargin: '200px 0px' })
            : null;

        function observeEditors() {
            document.querySelectorAll(SELECTOR).forEach(function (el) {
                viewport ? viewport.observe(el) : activate(el);
            });
        }

        var scheduled = false;
        var observer = new MutationObserver(function (mutations) {
            if (scheduled || !mutations.some(function (m) { return m.addedNodes.length > 0; })) { return; }
            scheduled = true;
            setTimeout(function () {
                scheduled = false;
                observeEditors();
            }, 0);
        });
        function start() {
            observeEditors();
            observer.observe(document.body, { childList: true, subtree: true });
        }
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
    })();
    </script>
</div>
