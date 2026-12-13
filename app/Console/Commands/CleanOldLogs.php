<?php

namespace App\Console\Commands;

use App\Models\HttpRequest;
use App\Models\RequestFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class CleanOldLogs extends Command
{
    protected $signature = 'logs:clean';

    protected $description = '清理超过指定天数的HTTP请求日志记录';

    public function handle()
    {
        $days = env('LOG_RETENTION_DAYS', 7);

        $this->info("开始清理超过 {$days} 天的日志记录...");

        $cutoffDate = Carbon::now()->subDays($days);

        // 查找需要删除的记录
        $oldRequests = HttpRequest::where('created_at', '<', $cutoffDate)->get();

        $deletedCount = 0;
        $deletedFilesCount = 0;

        foreach ($oldRequests as $request) {
            // 删除关联的文件
            $files = RequestFile::where('http_request_id', $request->id)->get();
            foreach ($files as $file) {
                if (Storage::disk('local')->exists($file->file_path)) {
                    Storage::disk('local')->delete($file->file_path);
                    $deletedFilesCount++;
                }
            }

            // 删除记录（级联删除会自动删除关联数据）
            $request->delete();
            $deletedCount++;
        }

        $this->info('清理完成:');
        $this->info("- 删除记录数: {$deletedCount}");
        $this->info("- 删除文件数: {$deletedFilesCount}");

        // 清理空目录
        $this->cleanEmptyDirectories();

        return Command::SUCCESS;
    }

    private function cleanEmptyDirectories()
    {
        $basePath = 'http_files';
        if (! Storage::disk('local')->exists($basePath)) {
            return;
        }

        $directories = Storage::disk('local')->allDirectories($basePath);

        foreach ($directories as $dir) {
            $files = Storage::disk('local')->files($dir);
            if (empty($files)) {
                Storage::disk('local')->deleteDirectory($dir);
                $this->info("删除空目录: {$dir}");
            }
        }
    }
}
