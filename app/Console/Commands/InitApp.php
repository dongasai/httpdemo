<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class InitApp extends Command
{
    protected $signature = 'app:init
        {--force-key : 即使 APP_KEY 已存在也重新生成}
        {--skip-migrate : 跳过数据库迁移}';

    protected $description = '初始化应用：创建存储目录、SQLite 数据库、APP_KEY，并执行迁移';

    public function handle(): int
    {
        $this->info('开始初始化...');

        $ok = true;

        $ok = $this->ensureDirectories() && $ok;
        $ok = $this->ensureSqliteDatabase() && $ok;
        $ok = $this->ensureAppKey() && $ok;

        if ($this->option('skip-migrate')) {
            $this->warn('已跳过数据库迁移（--skip-migrate）。');
        } else {
            $ok = $this->runMigrations() && $ok;
        }

        if ($ok) {
            $this->newLine();
            $this->info('初始化完成。');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->error('初始化未完全成功，请检查上面的错误信息。');

        return self::FAILURE;
    }

    private function ensureDirectories(): bool
    {
        $directories = [
            storage_path('app'),
            storage_path('app/public'),
            storage_path('app/http_files'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/testing'),
            storage_path('framework/views'),
            storage_path('logs'),
            storage_path('database'),
            base_path('bootstrap/cache'),
        ];

        $allOk = true;
        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                $this->line("  [OK] 目录已存在: {$dir}");

                continue;
            }

            try {
                if (@mkdir($dir, 0775, true) || is_dir($dir)) {
                    $this->info("  [创建] {$dir}");
                } else {
                    $this->error("  [失败] 无法创建目录: {$dir}");
                    $allOk = false;
                }
            } catch (Throwable $e) {
                $this->error("  [失败] 创建目录 {$dir}: {$e->getMessage()}");
                $allOk = false;
            }
        }

        return $allOk;
    }

    private function ensureSqliteDatabase(): bool
    {
        $default = (string) config('database.default');
        if ($default !== 'sqlite') {
            $this->line("  [跳过] 当前数据库连接不是 sqlite（{$default}）。");

            return true;
        }

        $dbPath = (string) config('database.connections.sqlite.database');
        $dbPath = $dbPath !== '' ? $dbPath : storage_path('database/database.sqlite');

        if (file_exists($dbPath)) {
            $this->line("  [OK] SQLite 数据库文件已存在: {$dbPath}");

            return true;
        }

        $dir = dirname($dbPath);
        if (! is_dir($dir)) {
            $this->error("  [失败] SQLite 目录不存在: {$dir}");

            return false;
        }

        if (! is_writable($dir)) {
            $this->error("  [失败] SQLite 目录不可写: {$dir}");

            return false;
        }

        try {
            if (@touch($dbPath)) {
                $this->info("  [创建] SQLite 数据库文件: {$dbPath}");

                return true;
            }

            $this->error("  [失败] 无法创建 SQLite 数据库文件: {$dbPath}");

            return false;
        } catch (Throwable $e) {
            $this->error("  [失败] 创建 SQLite 数据库文件: {$e->getMessage()}");

            return false;
        }
    }

    private function ensureAppKey(): bool
    {
        $current = (string) config('app.key');
        $force = (bool) $this->option('force-key');

        if ($current !== '' && ! $force) {
            $this->line('  [OK] APP_KEY 已配置。');

            return true;
        }

        if ($current !== '' && $force) {
            $this->warn('  [覆盖] 已存在 APP_KEY，按 --force-key 重新生成。');
        }

        $key = 'base64:'.base64_encode(random_bytes(32));
        $envPath = base_path('.env');
        $envExamplePath = base_path('.env.example');

        if (file_exists($envPath)) {
            $written = $this->writeKeyToEnvFile($envPath, $key);
            if (! $written) {
                $this->error("  [失败] 无法写入 APP_KEY 到 {$envPath}");
                $this->line("  [提示] 请手动设置环境变量 APP_KEY={$key}");

                return false;
            }
            $this->info("  [创建] APP_KEY 已写入 {$envPath}");
        } else {
            // 无 .env 时优先从 .env.example 复制，保证配置项完整
            $created = false;
            try {
                if (file_exists($envExamplePath)) {
                    $created = @copy($envExamplePath, $envPath);
                }
                if (! $created) {
                    $created = @file_put_contents($envPath, "APP_KEY=\n") !== false;
                }
            } catch (Throwable $e) {
                $this->warn("  [提示] 创建 .env 失败: {$e->getMessage()}");
            }

            if ($created && file_exists($envPath)) {
                $written = $this->writeKeyToEnvFile($envPath, $key);
                if ($written) {
                    $this->info("  [创建] 已生成 .env 并写入 APP_KEY: {$envPath}");
                } else {
                    $this->warn('  [提示] .env 已创建，但 APP_KEY 写入失败。');
                    $this->line("  [KEY] {$key}");
                }
            } else {
                $this->warn('  [提示] 未找到 .env 且无法自动创建。');
                $this->line("  [KEY] {$key}");
                $this->line('  [提示] 请将该值设置为环境变量 APP_KEY，或手动创建 .env 后写入。');
            }
        }

        // 让当前进程后续步骤（如 migrate）可用
        config(['app.key' => $key]);

        return true;
    }

    private function writeKeyToEnvFile(string $envPath, string $key): bool
    {
        try {
            $content = file_get_contents($envPath);
            if ($content === false) {
                return false;
            }

            if (preg_match('/^APP_KEY=.*$/m', $content)) {
                $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $content, 1);
            } else {
                $content = rtrim($content)."\nAPP_KEY={$key}\n";
            }

            return file_put_contents($envPath, $content) !== false;
        } catch (Throwable $e) {
            $this->error("  [失败] 写入 .env: {$e->getMessage()}");

            return false;
        }
    }

    private function runMigrations(): bool
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->error("  [失败] 数据库未连接，无法执行迁移: {$e->getMessage()}");

            return false;
        }

        try {
            $this->info('  [执行] php artisan migrate --force');
            $exitCode = Artisan::call('migrate', ['--force' => true], $this->output);

            return $exitCode === 0;
        } catch (Throwable $e) {
            $this->error("  [失败] 迁移执行失败: {$e->getMessage()}");

            return false;
        }
    }
}
