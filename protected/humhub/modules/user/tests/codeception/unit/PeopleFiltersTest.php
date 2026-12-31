<?php

namespace tests\codeception\unit;

use humhub\modules\friendship\models\Friendship;
use humhub\modules\user\components\PeopleQuery;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\PeopleFilterPicker;
use humhub\modules\user\widgets\PeopleFilters;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class PeopleFiltersTest extends HumHubDbTestCase
{
    public function testDefaultFilters()
    {
        $peopleFilters = new PeopleFilters();
        $this->assertEquals([
            '' => 'Any',
            1 => 'Administrator',
            2 => 'Users',
            3 => 'Moderators',
            4 => 'Editors',
        ], $this->getFilterOptions('groupId', $peopleFilters));
    }

    public function testProfileFieldFilters()
    {
        $this->becomeUser('Admin');

        // Activate profile field filters
        ProfileField::updateAll(['directory_filter' => 1], ['IN', 'internal_name', ['firstname', 'lastname']]);
        $peopleFilters = new PeopleFilters();

        $this->assertEquals(['Admin', 'AdminNotMember', 'Andreas', 'Peter', 'Sara'], $this->getFilterOptions('fields[firstname]', $peopleFilters));
    }

    public function testReducedFilters()
    {
        $this->becomeUser('Admin');
        /* @var User $user */
        $user = Yii::$app->user->getIdentity();
        $user->profile->updateAttributes(['lastname' => 'AdminLastName']);
        ProfileField::updateAll(['directory_filter' => 1], ['IN', 'internal_name', ['firstname', 'lastname']]);

        // Filter by lastname
        $peopleQuery = new PeopleQuery(['defaultFilters' => ['fields' => ['lastname' => 'Tester']]]);
        $peopleFilters = new PeopleFilters(['query' => $peopleQuery]);
        $this->assertEquals(['Andreas', 'Peter', 'Sara'], $this->getFilterOptions('fields[firstname]', $peopleFilters));
        $this->assertEquals(['Tester'], $this->getFilterOptions('fields[lastname]', $peopleFilters));
        $this->assertEquals(['' => 'Any', 2 => 'Users', 3 => 'Moderators'], $this->getFilterOptions('groupId', $peopleFilters));

        // Filter by firstname
        $peopleQuery = new PeopleQuery(['defaultFilters' => ['fields' => ['firstname' => 'Admin']]]);
        $peopleFilters = new PeopleFilters(['query' => $peopleQuery]);
        $this->assertEquals(['Admin', 'AdminNotMember'], $this->getFilterOptions('fields[firstname]', $peopleFilters));
        $this->assertEquals(['AdminLastName', 'User'], $this->getFilterOptions('fields[lastname]', $peopleFilters));
        $this->assertEquals(['' => 'Any', 1 => 'Administrator'], $this->getFilterOptions('groupId', $peopleFilters));

        // Filter by group
        $peopleQuery = new PeopleQuery(['defaultFilters' => ['groupId' => 2]]);
        $peopleFilters = new PeopleFilters(['query' => $peopleQuery]);
        $this->assertEquals(['Peter'], $this->getFilterOptions('fields[firstname]', $peopleFilters));
        $this->assertEquals(['Tester'], $this->getFilterOptions('fields[lastname]', $peopleFilters));
        $this->assertEquals(['' => 'Any', 2 => 'Users'], $this->getFilterOptions('groupId', $peopleFilters));
    }

    public function testPendingFriendsWithOtherFriendships()
    {
        $this->becomeUser('User1');
        Yii::$app->getModule('friendship')->settings->set('enable', 1);
        Friendship::deleteAll();

        // The current user sent a request to User2, who is already a friend of User3
        foreach ([[2, 3], [3, 4], [4, 3]] as [$userId, $friendId]) {
            (new Friendship(['user_id' => $userId, 'friend_user_id' => $friendId]))->save();
        }

        $this->assertEquals([3], $this->getUserIdsByConnection('pending_friends'));
        $this->assertEquals([], $this->getUserIdsByConnection('friends'));

        // The request was accepted
        (new Friendship(['user_id' => 3, 'friend_user_id' => 2]))->save();
        $this->assertEquals([], $this->getUserIdsByConnection('pending_friends'));
        $this->assertEquals([3], $this->getUserIdsByConnection('friends'));
    }

    private function getUserIdsByConnection(string $connection): array
    {
        $query = new PeopleQuery(['defaultFilters' => ['connection' => $connection]]);

        return array_map(fn(User $user) => $user->id, $query->all());
    }

    private function getFilterOptions(string $filterKey, PeopleFilters $peopleFilters): array
    {
        $filter = $peopleFilters->filters[$filterKey];

        if (isset($filter['options'])) {
            return $filter['options'];
        }

        if (isset($filter['widget'])) {
            /* @var PeopleFilterPicker $widget */
            $widget = new $filter['widget']($filter['widgetOptions']);
            $suggestions = $widget->getSuggestions();
            $options = [];
            foreach ($suggestions as $suggestion) {
                $options[] = $suggestion['id'];
            }
            return $options;
        }

        return [];
    }
}
