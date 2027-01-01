<?php

namespace Winter\Blocks\Tests\Fixtures\Classes;

use Backend\Classes\FormWidgetBase;

/**
 * Stands in for the rich text editor, which only renders for a signed-in backend user.
 */
class RichEditorTestDouble extends FormWidgetBase
{
    public function render()
    {
        return '<div data-control="richeditor"></div>';
    }
}
