<?php

namespace App\Domain\Models;

use App\Domain\Models\BaseModel;

class AccessLogModel extends BaseModel
{
    public function insertLog(array $logInfo): int {
        return $this->insert('ws_log', $logInfo);
    }
}
