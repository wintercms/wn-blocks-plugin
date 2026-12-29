<?php
$groupCode = $this->getGroupCodeFromIndex($indexValue);
$groupConfig = $this->getGroupConfigFromIndex($indexValue);
$itemTitle = $this->getGroupTitle($groupCode);
$itemDescription = $this->getGroupDescription($groupCode);
$itemIcon = $this->getGroupIcon($groupCode);
?>
<li
    class="field-repeater-item field-block-item<?= !count($widget->getFields()) ? ' empty' : '' ?>"
    data-block-index="<?= $indexValue ?>"
    data-block-group="<?= $groupCode ?>"
    <?= $mode === 'grid' ? 'style="min-height: ' . $rowHeight . 'px"' : '' ?>
>

    <?php
    /*
     * All item controls live in one horizontal toolbar so they never overflow.
     * Order: collapse, copy, add/paste before, [config], delete.
     *
     * No separate cut/duplicate buttons: copy + delete already does what cut
     * did, and copy + add/paste-before already does what duplicate did.
     */
    ?>
    <div class="repeater-item-remove block-item-toolbar">
        <?php if (count($widget->getFields()) && $mode !== 'grid'): ?>
            <a href="javascript:;" class="repeater-item-collapse-one block-item-action" aria-label="Collapse" title="Collapse">
                <i class="icon-chevron-up"></i>
            </a>
        <?php endif ?>

        <?php if (!$this->previewMode): ?>
            <button type="button" class="block-item-action" aria-label="Copy block" title="Copy" data-block-copy>
                <i class="icon-copy"></i>
            </button>
            <button type="button" class="block-item-action" aria-label="Add or paste a block before this one" title="Add / paste before" data-block-insert-before>
                <i class="icon-plus"></i>
            </button>
        <?php endif ?>

        <?php if ($this->hasInspectorConfig($groupCode)): ?>
            <a
                href="javascript:;"
                class="block-config block-item-action"
                data-inspectable
                data-inspector-title="<?= e(trans($itemTitle)) ?>"
                data-inspector-description="<?= e(trans($itemDescription)) ?>"
                data-inspector-config="<?= e($this->getInspectorConfig($groupCode)) ?>"
                data-inspector-offset-y="-5"
                data-inspector-offset-x="-15"
            >
                <i class="icon-cog"></i>
                <input type="hidden" data-inspector-values name="<?= $widget->arrayName ?>[_config]" value="<?= e($groupConfig ?: '{}') ?>" />
            </a>
        <?php endif ?>

        <?php if (!$this->previewMode): ?>
            <button
                type="button"
                class="block-item-action block-item-action-remove"
                aria-label="Remove"
                data-repeater-remove
                data-request="<?= $this->getEventHandler('onRemoveItem') ?>"
                data-request-data="'_repeater_index': '<?= $indexValue ?>', '_repeater_group': '<?= $groupCode ?>'"
                data-request-confirm="<?= e(trans('backend::lang.form.action_confirm')) ?>">
                <i class="icon-times"></i>
            </button>
        <?php endif ?>
    </div>

    <div class="repeater-item-collapsed-handle">&nbsp;</div>

    <div class="repeater-item-title<?= !$this->previewMode && $sortable ? ' repeater-item-handle ' . $this->getId('items') . '-handle' : '' ?>">
        <span class="icon">
            <i class="<?= $itemIcon ?>"></i>
        </span>
        <span class="name"><?= e(trans($itemTitle)) ?></span>

        <input type="hidden" name="<?= $widget->arrayName ?>[_group]" value="<?= $groupCode ?>" />
    </div>

    <div class="field-repeater-form"
         data-control="formwidget"
         data-refresh-handler="<?= $this->getEventHandler('onRefresh') ?>"
         data-refresh-data="'_repeater_index': '<?= $indexValue ?>', '_repeater_group': '<?= $groupCode ?>'">
        <?php foreach ($widget->getFields() as $field): ?>
            <?php
                $fieldHtml = $widget->renderField($field);

                /*
                 * Defer WYSIWYG editor bootstrap (Froala, via data-control="richeditor")
                 * until this block scrolls into view. Booting one editor instance per
                 * rich-text field, for every block on the page, at once — is the
                 * dominant cost on pages with several rich-text blocks and is what
                 * causes the visible "block shells first, formatted content a moment
                 * later" effect. The actual content is already in the plain <textarea>
                 * below unaffected; only the rich preview is deferred. See the
                 * lazy-init script in _block.php.
                 */
                if (($field->type ?? null) === 'richeditor') {
                    $fieldHtml = preg_replace('/data-control="richeditor"/', 'data-control-deferred="richeditor"', $fieldHtml, 1);
                }
            ?>
            <?= $fieldHtml ?>
        <?php endforeach ?>

        <input type="hidden" name="<?= $widget->arrayName ?>[_group]" value="<?= $groupCode ?>" />
    </div>

</li>
