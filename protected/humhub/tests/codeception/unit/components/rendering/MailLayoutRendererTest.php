<?php

namespace humhub\tests\codeception\unit;

use tests\codeception\_support\HumHubDbTestCase;
use Codeception\Specify;
use humhub\tests\codeception\unit\components\rendering\lib\TestViewable;
use humhub\components\rendering\MailLayoutRenderer;

class MailLayoutRendererTest extends HumHubDbTestCase
{
    use Specify;

    public function testExistingTextView()
    {
        $viewable = new TestViewable(['viewName' => 'parent']);
        $renderer = new MailLayoutRenderer(['parent' => true,
            'textLayout' => '@tests/codeception/unit/components/rendering/views/layouts/testLayout.php']);
        $this->assertEquals('TestLayout:TestViewText', $renderer->renderText($viewable));
    }

    public function testNoLayoutRenderText()
    {
        $viewable = new TestViewable(['viewName' => 'parent']);
        $renderer = new MailLayoutRenderer(['parent' => true]);
        $this->assertEquals('TestViewText', $renderer->renderText($viewable));
    }

    public function testPlainTextIsNotCut()
    {
        $text = 'I <3 "R&D" &amp; it\'s 1<2';
        $viewable = new TestViewable(['viewName' => 'parent', 'text' => $text]);
        $this->assertEquals($text, (new MailLayoutRenderer(['parent' => true]))->renderText($viewable));
    }

    public function testNonExistingTextLayout()
    {
        try {
            $viewable = new TestViewable(['viewName' => 'nonExisting']);
            $renderer = new MailLayoutRenderer(['textLayout' => '@tests/codeception/unit/components/rendering/views/layouts/nonExsting.php']);
            $renderer->renderText($viewable);
            $this->assertTrue(false);
        } catch (\yii\base\ViewNotFoundException) {
            $this->assertTrue(true);
        }
    }
}
