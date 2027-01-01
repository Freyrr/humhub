<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\rendering;

use humhub\helpers\Html;

/**
 * MailLayoutRenderer extends the LayoutRenderer with a renderText function.
 *
 * @author buddha
 * @since 1.2
 */
class MailLayoutRenderer extends LayoutRenderer
{
    public $subPath = 'mails';

    /**
     * @var string Layout file path
     */
    public $textLayout;

    /**
     * Used for rendering text mail content, by embedding the rendered view into
     * a $textLayout and removing all html elemtns.
     *
     * @param \humhub\components\rendering\Viewable $viewable
     * @return string
     */
    public function renderText(Viewable $viewable, $params = [])
    {
        $textRenderer = new LayoutRenderer([
            'subPath' => $this->subPath . '/plaintext',
            'parent' => $this->parent,
            'layout' => $this->getTextLayout($viewable),
        ]);

        // exclude the view only embed the viewable text to the textlayout.
        // It is already plain, so it is encoded to survive strip_tags(), which cuts everything after e.g. `<3`
        $params['content'] = Html::encode((string) $viewable->text());

        return html_entity_decode(strip_tags($textRenderer->render($viewable, $params)));
    }

    /**
     * Returns the $textLayout for the given $viewable.
     *
     * @param \humhub\components\rendering\Viewable $viewable
     * @return string
     */
    public function getTextLayout(Viewable $viewable)
    {
        return $this->textLayout;
    }
}
