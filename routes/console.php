<?php

use Illuminate\Support\Facades\Schedule;

// 每天凌晨2点清理旧日志
Schedule::command('logs:clean')->daily()->at('02:00');
