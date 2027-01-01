<?php
$groupCode = $this->getGroupCodeFromIndex($indexValue);
if (!$this->hasBlockDefinition($groupCode)) {
    echo $this->makePartial('block_item_unavailable', ['widget' => $widget, 'indexValue' => $indexValue]);
    return;
}
$groupConfig = $this->getGroupConfigFromIndex($indexValue);
$itemTitle = $this->getGroupTitle($groupCode);
$itemDescription = $this->getGroupDescription($groupCode);
$itemIcon = $this->getGroupIcon($groupCode);
?>
<li
    class="field-repeater-item field-block-item<?= !count($widget->getFields()) ? ' empty' : '' ?>"
    <?= $mode === 'grid' ? 'style="min-height: ' . $rowHeight . 'px"' : '' ?>
>

    <?php if (!$this->previewMode): ?>
        <div class="repeater-item-remove">
            <button
                type="button"
                class="close"
                aria-label="Remove"
                data-repeater-remove
                data-request="<?= $this->getEventHandler('onRemoveItem') ?>"
                data-request-data="'_repeater_index': '<?= $indexValue ?>', '_repeater_group': '<?= $groupCode ?>'"
                data-request-confirm="<?= e(trans('backend::lang.form.action_confirm')) ?>">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif ?>

    <?php if (count($widget->getFields()) && $mode !== 'grid'): ?>
        <div class="repeater-item-collapse">
            <a href="javascript:;" class="repeater-item-collapse-one">
                <i class="icon-chevron-up"></i>
            </a>
        </div>
    <?php endif ?>

    <div class="repeater-item-collapsed-handle">&nbsp;</div>

    <div class="repeater-item-title<?= !$this->previewMode && $sortable ? ' repeater-item-handle ' . $this->getId('items') . '-handle' : '' ?>">
        <span class="icon">
            <i class="<?= $itemIcon ?>"></i>
        </span>
        <span class="name"><?= e(trans($itemTitle)) ?></span>

        <input type="hidden" name="<?= $widget->arrayName ?>[_group]" value="<?= $groupCode ?>" />
    </div>

    <?php if ($this->hasInspectorConfig($groupCode)): ?>
        <a
            href="javascript:;"
            class="block-config"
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

    <div class="field-repeater-form"
         data-control="formwidget"
         data-refresh-handler="<?= $this->getEventHandler('onRefresh') ?>"
         data-refresh-data="'_repeater_index': '<?= $indexValue ?>', '_repeater_group': '<?= $groupCode ?>'">
        <?php foreach ($widget->getFields() as $field): ?>
            <?php
            $fieldHtml = $widget->renderField($field);

            // The editor starts once the block comes into view, see _block.php
            if (($field->config['widget'] ?? null) === 'richeditor') {
                $fieldHtml = str_replace('data-control="richeditor"', 'data-control-deferred="richeditor"', $fieldHtml);
            }
            ?>
            <?= $fieldHtml ?>
        <?php endforeach ?>

        <input type="hidden" name="<?= $widget->arrayName ?>[_group]" value="<?= $groupCode ?>" />
    </div>

</li>
