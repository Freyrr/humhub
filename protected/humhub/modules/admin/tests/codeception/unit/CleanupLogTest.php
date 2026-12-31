<?php

namespace tests\codeception\unit;

use humhub\modules\admin\jobs\CleanupLog;
use humhub\modules\admin\models\forms\LogsSettingsForm;
use humhub\modules\admin\models\Log;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class CleanupLogTest extends HumHubDbTestCase
{
    public function testDefaultMaximumAge()
    {
        Yii::$app->settings->delete('logsDateLimit');

        $this->assertEquals('-1 week', (new LogsSettingsForm())->logsDateLimit);
        $this->assertEquals([1], $this->getRemainingLogAges());
    }

    public function testConfiguredMaximumAge()
    {
        $this->saveMaximumAge('-1 month');
        $this->assertEquals([1, 10], $this->getRemainingLogAges());
    }

    public function testNever()
    {
        $this->saveMaximumAge('');
        $this->assertEquals([1, 10, 400], $this->getRemainingLogAges());
    }

    private function saveMaximumAge(string $value): void
    {
        $form = new LogsSettingsForm();
        $form->logsDateLimit = $value;
        $this->assertTrue($form->validate() && $form->save());
    }

    /**
     * @return int[] age in days of the log messages which are not deleted by the job
     */
    private function getRemainingLogAges(): array
    {
        foreach ([1, 10, 400] as $days) {
            $log = new Log();
            $log->level = 1;
            $log->category = 'cleanup-test';
            $log->message = (string)$days;
            $log->log_time = time() - $days * 86400;
            $log->save(false);
        }

        (new CleanupLog())->run();

        return array_map(
            'intval',
            Log::find()->select('message')->where(['category' => 'cleanup-test'])->orderBy(['log_time' => SORT_DESC])->column(),
        );
    }
}
