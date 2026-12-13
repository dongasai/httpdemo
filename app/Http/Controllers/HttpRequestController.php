<?php

namespace App\Http\Controllers;

use App\Models\HttpRequest;
use App\Models\RequestHeader;
use App\Models\RequestQueryParam;
use App\Models\RequestPostData;
use App\Models\RequestFile;
use App\Models\RequestResponse;
use App\Models\RequestError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class HttpRequestController extends Controller
{
    /**
     * 首页：查看请求记录列表
     */
    public function index(Request $request)
    {
        $query = HttpRequest::query()->with(['response', 'error']);

        if ($request->has('method') && $request->method) {
            $query->where('method', $request->method);
        }

        if ($request->has('is_success') && $request->is_success !== '') {
            $query->where('is_success', $request->boolean('is_success'));
        }

        if ($request->has('status_code') && $request->status_code) {
            $query->where('status_code', $request->status_code);
        }

        if ($request->has('path') && $request->path) {
            $query->where('url', 'like', '%' . $request->path . '%');
        }

        $excludePath = $request->input('exclude_path', '/demo');
        if ($excludePath) {
            $query->where('url', 'not like', '%' . $excludePath . '%');
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(15);

        $stats = [
            'total' => HttpRequest::count(),
            'success' => HttpRequest::where('is_success', true)->count(),
            'failed' => HttpRequest::where('is_success', false)->count(),
            'avg_time' => RequestResponse::avg('response_time_ms') ?? 0,
        ];

        return view('request_logs.index', compact('requests', 'stats'));
    }

    /**
     * Catch-all方法：接受任何path的请求并记录
     */
    public function catch(Request $request, $path = null)
    {
        $startTime = microtime(true);
        $httpRequest = null;

        DB::transaction(function () use ($request, $path, &$httpRequest) {
            $httpRequest = HttpRequest::create([
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'target_url' => $request->fullUrl(),
                'timeout_seconds' => 30,
                'is_success' => true,
                'status_code' => 200,
            ]);

            $this->storeRequestDetails($httpRequest, $request);

            $requestData = [
                'request_id' => $httpRequest->id,
                'path' => $path,
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'headers' => $this->formatHeaders($request),
                'query_params' => $request->query->all(),
                'post_data' => $this->formatPostData($request),
                'files' => $this->formatFiles($request),
                'timestamp' => now()->toISOString(),
            ];
        });

        $endTime = microtime(true);
        $responseTimeMs = round(($endTime - $startTime) * 1000, 2);

        $httpRequest->load(['headers', 'queryParams', 'postData', 'files']);

        // 创建响应记录（在事务外，以便记录真实的处理时间）
        RequestResponse::create([
            'http_request_id' => $httpRequest->id,
            'status_code' => 200,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => json_encode([
                'success' => true,
                'message' => 'Request recorded successfully',
                'request' => [
                    'request_id' => $httpRequest->id,
                    'path' => $path,
                    'method' => $httpRequest->method,
                    'url' => $httpRequest->url,
                    'headers' => $httpRequest->headers->pluck('value', 'key')->toArray(),
                    'query_params' => $httpRequest->queryParams->pluck('value', 'key')->toArray(),
                    'post_data' => $httpRequest->postData->pluck('value', 'key')->toArray(),
                    'files' => $httpRequest->files->map(function ($file) {
                        return [
                            'field_name' => $file->field_name,
                            'original_name' => $file->original_name,
                            'mime_type' => $file->mime_type,
                            'file_size' => $file->file_size,
                            'file_hash' => $file->file_hash,
                        ];
                    })->toArray(),
                    'timestamp' => $httpRequest->created_at->toISOString(),
                ],
            ]),
            'is_json' => true,
            'json_data' => [
                'success' => true,
                'message' => 'Request recorded successfully',
                'request' => [
                    'request_id' => $httpRequest->id,
                    'path' => $path,
                    'method' => $httpRequest->method,
                    'url' => $httpRequest->url,
                    'headers' => $httpRequest->headers->pluck('value', 'key')->toArray(),
                    'query_params' => $httpRequest->queryParams->pluck('value', 'key')->toArray(),
                    'post_data' => $httpRequest->postData->pluck('value', 'key')->toArray(),
                    'files' => $httpRequest->files->map(function ($file) {
                        return [
                            'field_name' => $file->field_name,
                            'original_name' => $file->original_name,
                            'mime_type' => $file->mime_type,
                            'file_size' => $file->file_size,
                            'file_hash' => $file->file_hash,
                        ];
                    })->toArray(),
                    'timestamp' => $httpRequest->created_at->toISOString(),
                ],
            ],
            'response_time_ms' => $responseTimeMs,
        ]);

        $responseData = [
            'success' => true,
            'message' => 'Request recorded successfully',
            'response_time_ms' => $responseTimeMs,
            'request' => [
                'request_id' => $httpRequest->id,
                'path' => $path,
                'method' => $httpRequest->method,
                'url' => $httpRequest->url,
                'headers' => $httpRequest->headers->pluck('value', 'key')->toArray(),
                'query_params' => $httpRequest->queryParams->pluck('value', 'key')->toArray(),
                'post_data' => $httpRequest->postData->pluck('value', 'key')->toArray(),
                'files' => $httpRequest->files->map(function ($file) {
                    return [
                        'field_name' => $file->field_name,
                        'original_name' => $file->original_name,
                        'mime_type' => $file->mime_type,
                        'file_size' => $file->file_size,
                        'file_hash' => $file->file_hash,
                    ];
                })->toArray(),
                'timestamp' => $httpRequest->created_at->toISOString(),
            ],
        ];

        return response()->json($responseData, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * 历史记录列表（已废弃，使用index）
     */
    public function history(Request $request)
    {
        return $this->index($request);
    }

    /**
     * 查看详情
     */
    public function show($id)
    {
        $httpRequest = HttpRequest::with([
            'headers',
            'queryParams',
            'postData',
            'files',
            'response',
            'error',
        ])->findOrFail($id);

        return view('request_logs.show', compact('httpRequest'));
    }

    /**
     * 删除记录
     */
    public function destroy($id)
    {
        $httpRequest = HttpRequest::findOrFail($id);
        $httpRequest->delete();

        return response()->json([
            'success' => true,
            'message' => '请求记录已删除',
        ]);
    }

    /**
     * 日志查看登录页
     */
    public function loginForm(Request $request)
    {
        $password = (string) config('http_proxy.log_view_password', '');

        if ($password === '' || $request->session()->get('log_view_authenticated') === true) {
            return redirect()->route('request_logs.index');
        }

        return view('request_logs.login');
    }

    /**
     * 日志查看登录提交
     */
    public function login(Request $request)
    {
        $password = (string) config('http_proxy.log_view_password', '');

        if ($password === '') {
            return redirect()->route('request_logs.index');
        }

        $input = (string) $request->input('password', '');

        if (! hash_equals($password, $input)) {
            return back()
                ->withErrors(['password' => '密码错误'])
                ->withInput();
        }

        $request->session()->put('log_view_authenticated', true);
        $request->session()->regenerate();

        return redirect()->intended(route('request_logs.index'));
    }

    /**
     * 退出日志查看
     */
    public function logout(Request $request)
    {
        $request->session()->forget('log_view_authenticated');

        return redirect()->route('request_logs.login');
    }

    private function formatHeaders(Request $request): array
    {
        $headers = [];
        foreach ($request->headers->all() as $key => $values) {
            if (!in_array(strtolower($key), ['host', 'connection', 'content-length'])) {
                $headers[$key] = implode(', ', $values);
            }
        }
        return $headers;
    }

    private function formatPostData(Request $request): array
    {
        if ($request->isJson()) {
            return $request->json()->all();
        }

        if ($request->method() === 'GET') {
            return [];
        }

        $data = [];
        foreach ($request->input() as $key => $value) {
            if (!$request->hasFile($key)) {
                $data[$key] = is_array($value) ? json_encode($value) : $value;
            }
        }
        return $data;
    }

    private function formatFiles(Request $request): array
    {
        $files = [];
        foreach ($request->allFiles() as $fieldName => $uploadedFiles) {
            if (!is_array($uploadedFiles)) {
                $uploadedFiles = [$uploadedFiles];
            }

            foreach ($uploadedFiles as $file) {
                $files[] = [
                    'field_name' => $fieldName,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'extension' => $file->extension(),
                ];
            }
        }
        return $files;
    }

    private function storeRequestDetails(HttpRequest $httpRequest, Request $request)
    {
        foreach ($request->headers->all() as $key => $values) {
            if (in_array(strtolower($key), ['host', 'connection', 'content-length'])) {
                continue;
            }
            RequestHeader::create([
                'http_request_id' => $httpRequest->id,
                'key' => $key,
                'value' => implode(', ', $values),
            ]);
        }

        foreach ($request->query->all() as $key => $value) {
            RequestQueryParam::create([
                'http_request_id' => $httpRequest->id,
                'key' => $key,
                'value' => is_array($value) ? json_encode($value) : ($value ?? ''),
            ]);
        }

        if ($request->isJson()) {
            $data = $request->json()->all();
            foreach ($data as $key => $value) {
                RequestPostData::create([
                    'http_request_id' => $httpRequest->id,
                    'key' => $key,
                    'value' => json_encode($value),
                    'is_json' => true,
                ]);
            }
        } elseif ($request->method() !== 'GET') {
            foreach ($request->input() as $key => $value) {
                if ($request->hasFile($key)) {
                    continue;
                }
                RequestPostData::create([
                    'http_request_id' => $httpRequest->id,
                    'key' => $key,
                    'value' => is_array($value) ? json_encode($value) : ($value ?? ''),
                    'is_json' => false,
                ]);
            }
        }

        foreach ($request->allFiles() as $fieldName => $files) {
            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                $hash = hash_file('sha256', $file->path());
                $storedName = Str::uuid() . '.' . $file->extension();
                $date = date('Y-m-d');
                $filePath = 'http_files/' . $date;
                $fullPath = $file->storeAs($filePath, $storedName, 'local');

                RequestFile::create([
                    'http_request_id' => $httpRequest->id,
                    'field_name' => $fieldName,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_name' => $storedName,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'file_path' => $fullPath,
                    'file_hash' => $hash,
                ]);
            }
        }
    }
}