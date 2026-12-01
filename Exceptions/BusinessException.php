<?php

namespace App\Apps\Finance\Exceptions;

/**
 * 业务异常：携带 4xxxx 业务错误码，供 Controller 直接输出给前端。
 *
 * 约定：40001 参数/业务校验失败（用户可修正），40002 状态冲突（重复操作等）。
 */
class BusinessException extends \RuntimeException
{
    protected int $errorCode;

    public function __construct(int $errorCode, string $message)
    {
        parent::__construct($message);

        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): int
    {
        return $this->errorCode;
    }
}
