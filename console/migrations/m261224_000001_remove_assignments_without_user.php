<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * The seed data gave roles, among them "superadmin", to user IDs without an account. The account that got such an ID
 * later got the role as well.
 */
class m261224_000001_remove_assignments_without_user extends Migration
{
    public function safeUp()
    {
        $users = (new Query())->select(['id', 'username', 'created_at'])->from('{{%user}}')->indexBy('id')->all($this->db);

        foreach ((new Query())->from('{{%auth_assignment}}')->all($this->db) as $row) {
            $user = $users[$row['user_id']] ?? null;
            if ($user === null) {
                $this->delete('{{%auth_assignment}}', ['item_name' => $row['item_name'], 'user_id' => $row['user_id']]);
            } elseif ((int) $row['created_at'] < (int) $user['created_at']) {
                echo "    > PERIKSA / PLEASE CHECK: user \"{$user['username']}\" (ID {$user['id']}) has the role"
                    . " \"{$row['item_name']}\", which was assigned before the account existed.\n";
            }
        }
    }

    public function safeDown()
    {
        return true;
    }
}
