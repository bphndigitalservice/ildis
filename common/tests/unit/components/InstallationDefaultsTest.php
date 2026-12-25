<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;

/**
 * What a new installation gets: the log, the seed data and the web server's configuration.
 */
class InstallationDefaultsTest extends Unit
{
    private const ROOT = __DIR__ . '/../../../..';

    /**
     * @dataProvider applications
     */
    public function testLogHoldsNoServerVariablesOrSessions(string $app): void
    {
        $code = file_get_contents(self::ROOT . "/$app/config/main.php");
        foreach (preg_split("/'class' => 'yii.log.FileTarget'/", $code, -1) as $i => $target) {
            if ($i > 0) {
                $this->assertMatchesRegularExpression("/'logVars' => \\[('_GET')?\\]/", explode(']) : null', $target)[0]);
            }
        }
    }

    public static function applications(): array
    {
        return [['backend'], ['frontend']];
    }

    public function testSeedDataGivesNobodyARole(): void
    {
        $this->assertStringNotContainsString('auth_assignment', file_get_contents(self::ROOT . '/console/migrations/seed_data.sql'));
    }

    /**
     * @dataProvider serverConfigurations
     */
    public function testWebServerKeepsInternalFoldersClosed(string $file): void
    {
        $code = file_get_contents(self::ROOT . $file);
        // "^~" would switch off the rules for .log and the internal folders
        $this->assertStringNotContainsString('location ^~ /backend/', $code);
        $this->assertStringContainsString('location ~ ^/(frontend|backend)/(runtime|', $code);
    }

    public static function serverConfigurations(): array
    {
        return [['/docker/nginx/default.conf'], ['/install.sh']];
    }
}
