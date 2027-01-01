<?php

namespace humhub\tests\codeception\unit;

use tests\codeception\_support\HumHubDbTestCase;
use Codeception\Specify;
use humhub\tests\codeception\unit\components\rendering\lib\TestViewable;
use humhub\components\rendering\MailRenderer;

class MailRendererTest extends HumHubDbTestCase
{
    use Specify;

    public function testExistingTextView()
    {
        $viewable = new TestViewable(['viewName' => 'testView']);
        $renderer = new MailRenderer(['parent' => true,
            'defaultTextView' => '@tests/codeception/unit/components/rendering/lib/views',
            'defaultTextViewPath' => '@tests/codeception/unit/components/rendering/lib/views/specialView.php']);
        $this->assertEquals('TextView:TestTitle', $renderer->renderText($viewable));
    }

    public function testNonExistingTextView()
    {
        $viewable = new TestViewable(['viewName' => 'nonExisting']);
        $renderer = new MailRenderer(['parent' => true,
            'defaultTextView' => '@tests/codeception/unit/components/rendering/lib/views/testView.php',
            'defaultTextViewPath' => '@tests/codeception/unit/components/rendering/lib/views']);
        $this->assertEquals('TestTitle', $renderer->renderText($viewable));
    }

    public function testExistingViewPathTextView()
    {
        $viewable = new TestViewable(['viewName' => 'specialView']);
        $renderer = new MailRenderer(['parent' => true,
            'defaultTextView' => '@tests/codeception/unit/components/rendering/lib/views/testView.php',
            'defaultTextViewPath' => '@tests/codeception/unit/components/rendering/lib/views']);
        $this->assertEquals('SpecialView', $renderer->renderText($viewable));
    }

    public function testPlainTextIsNotCut()
    {
        $text = 'I <3 "R&D" &amp; it\'s 1<2';
        $viewable = new TestViewable(['viewName' => 'nonExisting', 'text' => $text]);
        $renderer = new MailRenderer([
            'parent' => true,
            'defaultTextView' => '@notification/views/mails/plaintext/default.php',
        ]);

        $result = $renderer->renderText($viewable, ['url' => 'http://localhost/notification/entry?id=1&cId=2']);
        $this->assertStringContainsString($text, $result);
        $this->assertStringContainsString('http://localhost/notification/entry?id=1&cId=2', $result);
    }
}
