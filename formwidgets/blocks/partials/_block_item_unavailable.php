<?php
$data = $this->getUnavailableData($indexValue);
$code = is_scalar($data['_group'] ?? null) ? (string) $data['_group'] : '';
?>
<li class="field-repeater-item field-block-item field-block-item-unavailable">

    <?php if (!$this->previewMode) : ?>
        <div class="repeater-item-remove">
            <button
                type="button"
                class="close"
                aria-label="Remove"
                data-repeater-remove
                data-request="<?= $this->getEventHandler('onRemoveItem') ?>"
                data-request-data="'_repeater_index': '<?= $indexValue ?>'"
                data-request-confirm="<?= e(trans('backend::lang.form.action_confirm')) ?>">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif ?>

    <div class="repeater-item-title<?= !$this->previewMode && $sortable ? ' repeater-item-handle ' . $this->getId('items') . '-handle' : '' ?>">
        <span class="icon">
            <i class="icon-exclamation-triangle"></i>
        </span>
        <span class="name"><?= e($code) ?></span>
    </div>

    <div class="field-repeater-form">
        <p class="help-block"><?= e(trans('winter.blocks::lang.errors.unavailable_block')) ?></p>

        <?php if (!$this->previewMode) : ?>
            <input type="hidden" name="<?= $widget->arrayName ?>[_group]" value="<?= e($code) ?>">
            <input type="hidden" name="<?= $widget->arrayName ?>[_unavailable]" value="<?= e($this->encodeUnavailableData($data)) ?>">
        <?php endif ?>
    </div>

</li>
