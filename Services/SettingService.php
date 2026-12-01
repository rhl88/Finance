<?php

namespace App\Apps\Finance\Services;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

class SettingService
{
    public const GROUP_CODE = 'app_finance_function_control';

    public const WITHDRAW_ENABLED = 'app_finance_withdraw_enabled';

    /**
     * 资金提现开关是否开启（未配置时默认关闭）
     */
    public function withdrawEnabled(): bool
    {
        $value = ConfigItem::where('code', self::WITHDRAW_ENABLED)->value('value');

        return (int) $value === 1;
    }

    /**
     * 保存资金提现开关
     */
    public function saveWithdrawEnabled(bool $enabled): void
    {
        $previous = $this->withdrawEnabled();
        $groupId = $this->ensureGroup();

        ConfigItem::updateOrCreate(
            ['code' => self::WITHDRAW_ENABLED],
            [
                'group_id' => $groupId,
                'name' => '资金提现开关',
                'type' => 'switch',
                'value' => $enabled ? '1' : '0',
                'tips' => '开启后用户端「我的财务」页面显示账户管理与提现入口',
                'sort' => 0,
                'status' => 1,
            ]
        );

        Log::info('资金提现开关变更', [
            'app' => 'finance',
            'admin_id' => (int) auth('admin')->id(),
            'before' => $previous,
            'after' => $enabled,
        ]);
    }

    /**
     * 确保「功能控制」配置分组存在，返回分组ID
     */
    protected function ensureGroup(): int
    {
        $group = ConfigGroup::firstOrCreate(
            ['code' => self::GROUP_CODE],
            [
                'name' => '功能控制',
                'app_id' => 'finance',
                'sort' => 0,
                'status' => 1,
            ]
        );

        return (int) $group->id;
    }
}
