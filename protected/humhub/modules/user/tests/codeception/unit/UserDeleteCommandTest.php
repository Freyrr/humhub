<?php

namespace tests\codeception\unit;

use humhub\modules\space\models\Space;
use humhub\modules\user\commands\UserController;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\console\ExitCode;

class UserDeleteCommandTest extends HumHubDbTestCase
{
    public function testOwnerOfSpacesIsOnlyDeletedWithForce()
    {
        $this->becomeUser('User2');
        $user = Yii::$app->user->getIdentity();
        $space = new Space(['name' => 'Owned Space', 'visibility' => Space::VISIBILITY_ALL, 'join_policy' => Space::JOIN_POLICY_FREE]);
        $space->save(false);
        Yii::$app->user->logout();

        $controller = new class ('user', Yii::$app) extends UserController {
            public string $errors = '';

            public function stdout($string)
            {
                return 0;
            }

            public function stderr($string)
            {
                $this->errors .= $string;
                return 0;
            }
        };

        $this->assertEquals(ExitCode::UNSPECIFIED_ERROR, $controller->actionDelete($user->username));
        $this->assertStringContainsString('owner of Spaces', $controller->errors);
        $this->assertNotNull(Space::findOne($space->id));
        $this->assertEquals(User::STATUS_ENABLED, User::findOne($user->id)->status);

        $controller->force = true;
        $this->assertEquals(ExitCode::OK, $controller->actionDelete($user->username));
        $this->assertNull(Space::findOne($space->id));
        $this->assertEquals(User::STATUS_SOFT_DELETED, User::findOne($user->id)->status);
    }
}
