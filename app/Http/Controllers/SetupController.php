<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SetupController extends Controller
{
    /**
     * 安装/初始化状态页
     */
    public function index()
    {
        $checks = $this->checks();
        $allOk = collect($checks)->every(fn ($c) => $c['ok']);

        return view('setup.index', [
            'checks' => $checks,
            'allOk' => $allOk,
            'initResult' => session('setup_init_result'),
        ]);
    }

    /**
     * 执行初始化（不处理权限）
     */
    public function initialize(Request $request)
    {
        $checks = $this->checks();
        $allOk = collect($checks)->every(fn ($c) => $c['ok']);
        if ($allOk) {
            return response()->view('setup.index', [
                'checks' => $checks,
                'allOk' => true,
                'initResult' => [
                    [
                        'title' => '初始化',
                        'ok' => false,
                        'messages' => ['当前环境检查已全部通过，网页端不允许重复初始化。'],
                    ],
                ],
            ]);
        }

        $results = [];

        // 1. 创建必要目录（不做 chown/chmod，权限由用户自行处理）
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

        $createdDirs = [];
        $dirErrors = [];
        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                continue;
            }
            try {
                if (@mkdir($dir, 0775, true) || is_dir($dir)) {
                    $createdDirs[] = $dir;
                } else {
                    $dirErrors[] = $dir.'（创建失败，请检查父目录权限）';
                }
            } catch (Throwable $e) {
                $dirErrors[] = $dir.'（'.$e->getMessage().'）';
            }
        }
        $results[] = [
            'title' => '创建存储目录',
            'ok' => empty($dirErrors),
            'messages' => empty($createdDirs) && empty($dirErrors)
                ? ['目录已齐全，无需创建。']
                : array_merge(
                    array_map(fn ($d) => '已创建：'.$d, $createdDirs),
                    array_map(fn ($d) => '失败：'.$d, $dirErrors)
                ),
        ];

        // 2. SQLite 数据库文件
        $dbResult = $this->ensureSqliteDatabaseFile();
        if ($dbResult !== null) {
            $results[] = $dbResult;
        }

        // 3. 运行迁移
        $migrationResult = $this->runMigrations();
        $results[] = $migrationResult;

        $checks = $this->checks();
        $allOk = collect($checks)->every(fn ($c) => $c['ok']);

        return response()->view('setup.index', [
            'checks' => $checks,
            'allOk' => $allOk,
            'initResult' => $results,
        ]);
    }

    /**
     * 收集环境检查项
     */
    private function checks(): array
    {
        $checks = [];

        // APP_KEY
        $appKey = (string) config('app.key');
        $checks[] = [
            'key' => 'app_key',
            'title' => 'APP_KEY 已配置',
            'ok' => $appKey !== '',
            'message' => $appKey !== '' ? '已配置。' : '未配置，应用无法正常加密/运行。',
            'hint' => $appKey !== ''
                ? null
                : '在环境变量或 .env 中设置 APP_KEY。可执行：php artisan key:generate --show',
        ];

        // PHP 版本（信息项）
        $checks[] = [
            'key' => 'php_version',
            'title' => 'PHP 版本',
            'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'message' => PHP_VERSION,
            'hint' => version_compare(PHP_VERSION, '8.3.0', '>=') ? null : '项目要求 PHP >= 8.3。',
        ];

        // 数据库检查
        $default = config('database.default');
        $checks[] = [
            'key' => 'db_connection',
            'title' => '数据库连接类型',
            'ok' => true,
            'message' => $default,
            'hint' => null,
        ];

        if ($default === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            $dbPath = $dbPath !== '' ? $dbPath : storage_path('database/database.sqlite');
            $exists = file_exists($dbPath);
            $dir = dirname($dbPath);
            $dirExists = is_dir($dir);
            $dirWritable = $dirExists && is_writable($dir);
            $fileWritable = $exists && is_writable($dbPath);

            $checks[] = [
                'key' => 'sqlite_dir',
                'title' => 'SQLite 目录存在',
                'ok' => $dirExists,
                'message' => $dir,
                'hint' => $dirExists ? null : '目录不存在。可点击下方“执行初始化”创建，或手动创建该目录。',
            ];

            $checks[] = [
                'key' => 'sqlite_dir_writable',
                'title' => 'SQLite 目录可写',
                'ok' => $dirWritable,
                'message' => $dirWritable ? '可写。' : ($dirExists ? '不可写。' : '目录不存在，无法判断。'),
                'hint' => $dirWritable ? null : '请自行调整目录权限（例如 chown/chmod），确保 Web 进程用户可写。',
            ];

            $checks[] = [
                'key' => 'sqlite_file',
                'title' => 'SQLite 数据库文件存在',
                'ok' => $exists,
                'message' => $exists ? $dbPath : $dbPath.'（不存在）',
                'hint' => $exists ? null : '可点击下方“执行初始化”创建空文件，或手动 touch 该文件。',
            ];

            $checks[] = [
                'key' => 'sqlite_file_writable',
                'title' => 'SQLite 数据库文件可写',
                'ok' => $fileWritable,
                'message' => $fileWritable ? '可写。' : ($exists ? '不可写。' : '文件不存在，无法判断。'),
                'hint' => $fileWritable ? null : ($exists ? '请自行调整文件权限，确保 Web 进程用户可读写。' : null),
            ];
        }

        // 数据库连接
        $dbConnectOk = false;
        $dbConnectMsg = '';
        try {
            DB::connection()->getPdo();
            $dbConnectOk = true;
            $dbConnectMsg = '连接成功。';
        } catch (Throwable $e) {
            $dbConnectMsg = $e->getMessage();
        }
        $checks[] = [
            'key' => 'db_connect',
            'title' => '数据库可连接',
            'ok' => $dbConnectOk,
            'message' => $dbConnectMsg,
            'hint' => $dbConnectOk ? null : '请检查数据库配置、数据库文件/服务是否就绪，以及权限。',
        ];

        // 迁移状态
        $migrationOk = false;
        $migrationMsg = '';
        $pendingCount = null;
        if ($dbConnectOk) {
            try {
                $hasRequestsTable = Schema::hasTable('http_requests');
                if ($hasRequestsTable) {
                    // 进一步检查 migrations 表和未执行迁移
                    $migrationOk = true;
                    $migrationMsg = '核心表已存在（http_requests）。';
                    try {
                        if (Schema::hasTable('migrations')) {
                            $ran = DB::table('migrations')->count();
                            $migrationMsg .= ' 已执行迁移记录：'.$ran.' 条。';
                        }
                    } catch (Throwable $e) {
                        // ignore
                    }
                } else {
                    $migrationMsg = '未检测到 http_requests 表，可能尚未执行迁移。';
                }
            } catch (Throwable $e) {
                $migrationMsg = '检查失败：'.$e->getMessage();
            }
        } else {
            $migrationMsg = '数据库未连接，无法检查。';
        }
        $checks[] = [
            'key' => 'migrations',
            'title' => '数据库迁移已执行',
            'ok' => $migrationOk,
            'message' => $migrationMsg,
            'hint' => $migrationOk ? null : '可点击下方“执行初始化”运行迁移，或手动执行：php artisan migrate --force',
        ];

        // storage / bootstrap/cache 可写性
        $writablePaths = [
            ['key' => 'storage_writable', 'title' => 'storage 目录可写', 'path' => storage_path()],
            ['key' => 'storage_logs_writable', 'title' => 'storage/logs 可写', 'path' => storage_path('logs')],
            ['key' => 'storage_framework_writable', 'title' => 'storage/framework 可写', 'path' => storage_path('framework')],
            ['key' => 'bootstrap_cache_writable', 'title' => 'bootstrap/cache 可写', 'path' => base_path('bootstrap/cache')],
        ];
        foreach ($writablePaths as $item) {
            $exists = file_exists($item['path']);
            $writable = $exists && is_writable($item['path']);
            $checks[] = [
                'key' => $item['key'],
                'title' => $item['title'],
                'ok' => $writable,
                'message' => $exists ? ($writable ? $item['path'] : $item['path'].'（不可写）') : $item['path'].'（不存在）',
                'hint' => $writable ? null : '请自行创建目录并调整权限，确保 Web 进程用户（通常是 www-data）可读写。',
            ];
        }

        return $checks;
    }

    /**
     * 确保 SQLite 数据库文件存在（仅在 SQLite 时）
     */
    private function ensureSqliteDatabaseFile(): ?array
    {
        $default = config('database.default');
        if ($default !== 'sqlite') {
            return null;
        }

        $dbPath = (string) config('database.connections.sqlite.database');
        $dbPath = $dbPath !== '' ? $dbPath : storage_path('database/database.sqlite');

        if (file_exists($dbPath)) {
            return [
                'title' => 'SQLite 数据库文件',
                'ok' => true,
                'messages' => ['已存在：'.$dbPath],
            ];
        }

        $dir = dirname($dbPath);
        if (! is_dir($dir)) {
            return [
                'title' => 'SQLite 数据库文件',
                'ok' => false,
                'messages' => ['数据库目录不存在：'.$dir.'。请先创建目录并设置权限。'],
            ];
        }

        if (! is_writable($dir)) {
            return [
                'title' => 'SQLite 数据库文件',
                'ok' => false,
                'messages' => ['数据库目录不可写：'.$dir.'。请自行调整权限后重试。'],
            ];
        }

        try {
            if (@touch($dbPath)) {
                return [
                    'title' => 'SQLite 数据库文件',
                    'ok' => true,
                    'messages' => ['已创建：'.$dbPath],
                ];
            }

            return [
                'title' => 'SQLite 数据库文件',
                'ok' => false,
                'messages' => ['创建失败：'.$dbPath.'。请检查权限。'],
            ];
        } catch (Throwable $e) {
            return [
                'title' => 'SQLite 数据库文件',
                'ok' => false,
                'messages' => ['创建失败：'.$e->getMessage()],
            ];
        }
    }

    /**
     * 执行数据库迁移
     */
    private function runMigrations(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            return [
                'title' => '数据库迁移',
                'ok' => false,
                'messages' => ['数据库未连接，无法执行迁移：'.$e->getMessage()],
            ];
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            return [
                'title' => '数据库迁移',
                'ok' => true,
                'messages' => $output !== '' ? preg_split('/\R/', $output) : ['迁移执行完成。'],
            ];
        } catch (Throwable $e) {
            return [
                'title' => '数据库迁移',
                'ok' => false,
                'messages' => ['迁移失败：'.$e->getMessage()],
            ];
        }
    }
}
