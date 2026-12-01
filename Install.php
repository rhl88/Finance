<?php

namespace App\Apps\Finance;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultCurrencyType();
        $this->registerDefaultSourceChannels();
        $this->seedDefaultConfigs();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->registerDefaultSourceChannels();
        $this->seedDefaultConfigs();
    }

    /**
     * 按 manifest 声明三向同步配置组/配置项：
     * 新增缺失项、保留已有用户值、删除 manifest 已移除的残留项。
     */
    protected function seedDefaultConfigs(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('config_groups') || !DB::getSchemaBuilder()->hasTable('config_items')) {
            return;
        }

        $manifest = json_decode((string) file_get_contents(__DIR__ . '/manifest.json'), true) ?: [];
        $appId = (string) ($manifest['id'] ?? 'finance');

        foreach (($manifest['config_groups'] ?? []) as $group) {
            $groupName = (string) ($group['name'] ?? '');
            if ($groupName === '') {
                continue;
            }

            $groupCode = 'app_' . $appId . '_' . $groupName;
            $groupModel = ConfigGroup::where('code', $groupCode)->first();

            if ($groupModel) {
                $groupModel->fill([
                    'name' => (string) ($group['title'] ?? $groupModel->name),
                    'app_id' => $appId,
                    'status' => 1,
                ])->save();
            } else {
                $groupModel = ConfigGroup::create([
                    'code' => $groupCode,
                    'name' => (string) ($group['title'] ?? $groupName),
                    'app_id' => $appId,
                    'sort' => 0,
                    'status' => 1,
                ]);
            }

            $groupModel->refresh();
            $declaredCodes = [];

            foreach (($group['items'] ?? []) as $item) {
                $itemName = (string) ($item['name'] ?? '');
                if ($itemName === '') {
                    continue;
                }

                $itemCode = $groupCode . '_' . $itemName;
                $declaredCodes[] = $itemCode;

                $payload = [
                    'group_id' => (int) $groupModel->id,
                    'name' => (string) ($item['title'] ?? $itemName),
                    'type' => (string) ($item['type'] ?? 'text'),
                    'tips' => (string) ($item['tips'] ?? ''),
                    'sort' => 0,
                    'status' => 1,
                ];

                $existing = ConfigItem::where('code', $itemCode)->first();
                if ($existing) {
                    // 已存在配置不写 value，保留用户已保存的值
                    $existing->fill($payload)->save();
                } else {
                    ConfigItem::create(array_merge($payload, [
                        'code' => $itemCode,
                        'value' => (string) ($item['value'] ?? ''),
                    ]));
                }
            }

            // 清理本组内 manifest 已不再声明的配置项
            ConfigItem::where('group_id', (int) $groupModel->id)
                ->whereNotIn('code', $declaredCodes)
                ->delete();
        }
    }

    protected function seedDefaultCurrencyType(): void
    {
        $exists = DB::table('app_finance_currency_types')->where('code', 'cny')->exists();
        if (!$exists) {
            DB::table('app_finance_currency_types')->insert([
                'name' => '人民币',
                'code' => 'cny',
                'symbol' => '¥',
                'precision' => 2,
                'sort' => 0,
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 注册财务应用自身的默认来源渠道
     */
    protected function registerDefaultSourceChannels(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            return;
        }

        $channels = [
            ['code' => 'admin', 'name' => '后台操作', 'app_id' => 'finance', 'description' => '后台管理员手动调整资金'],
            ['code' => 'system', 'name' => '系统操作', 'app_id' => 'finance', 'description' => '系统自动操作'],
        ];

        foreach ($channels as $channel) {
            if (!DB::table('app_finance_source_channels')->where('code', $channel['code'])->exists()) {
                DB::table('app_finance_source_channels')->insert(array_merge($channel, [
                    'status' => 1,
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('应用迁移执行失败', [
                        'app' => 'finance',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('应用迁移回滚失败', [
                        'app' => 'finance',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
