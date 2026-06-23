<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>请求详情 - #{{ $httpRequest->id }}</title>
    <link rel="stylesheet" href="/css/request_logs_show.css">
</head>
<body>
    <div class="container">
        <a href="{{ route('request_logs.index') }}" class="back-link" target="_blank">← 返回列表</a>

        <!-- Header -->
        <div class="header">
            <div class="header-top">
                <div class="header-title">
                    请求 #{{ $httpRequest->id }}
                    <span class="badge badge-{{ strtolower($httpRequest->method) }}">{{ $httpRequest->method }}</span>
                    <span class="badge {{ $httpRequest->is_success ? 'status-success' : 'status-failed' }}">
                        {{ $httpRequest->is_success ? '成功' : '失败' }}
                    </span>
                </div>
                <div>
                    @if($httpRequest->status_code)
                    <span class="badge {{ $httpRequest->status_code >= 200 && $httpRequest->status_code < 300 ? 'status-success' : 'status-failed' }}">
                        状态码: {{ $httpRequest->status_code }}
                    </span>
                    @endif
                </div>
            </div>

            <div class="url-display">{{ parse_url($httpRequest->url, PHP_URL_PATH) ?? '/' }}</div>

            <div class="header-info" style="margin-top: 15px;">
                <div class="info-item">
                    <span class="info-label">请求URL:</span>
                    <span class="info-value">{{ $httpRequest->url }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">超时时间:</span>
                    <span class="info-value">{{ $httpRequest->timeout_seconds }}秒</span>
                </div>
                <div class="info-item">
                    <span class="info-label">创建时间:</span>
                    <span class="info-value">{{ $httpRequest->created_at->format('Y-m-d H:i:s') }}</span>
                </div>
                @if($httpRequest->response)
                <div class="info-item">
                    <span class="info-label">响应时间:</span>
                    <span class="info-value">{{ $httpRequest->response->response_time_ms }}ms</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Request Headers -->
        <div class="section">
            <h2 class="section-title">请求头</h2>
            @if($httpRequest->headers->count() > 0)
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Key</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($httpRequest->headers as $header)
                    <tr>
                        <td><strong>{{ $header->key }}</strong></td>
                        <td>{{ $header->value }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <div class="empty-message">无请求头</div>
            @endif
        </div>

        <!-- Query Parameters -->
        @if($httpRequest->queryParams->count() > 0)
        <div class="section">
            <h2 class="section-title">Query参数</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Key</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($httpRequest->queryParams as $param)
                    <tr>
                        <td><strong>{{ $param->key }}</strong></td>
                        <td>{{ $param->value }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- POST Data -->
        @if($httpRequest->postData->count() > 0)
        <div class="section">
            <h2 class="section-title">POST数据</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Key</th>
                        <th>Value</th>
                        <th style="width: 15%;">类型</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($httpRequest->postData as $data)
                    <tr>
                        <td><strong>{{ $data->key }}</strong></td>
                        <td>
                            @if($data->is_json)
                            <div class="pre-box">
                                <div class="json-display">{{ json_encode(json_decode($data->value), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
                            </div>
                            @else
                            {{ $data->value }}
                            @endif
                        </td>
                        <td>
                            <span class="badge" style="background: {{ $data->is_json ? '#dbeafe' : '#f3f4f6' }}; color: {{ $data->is_json ? '#1e40af' : '#666' }};">
                                {{ $data->is_json ? 'JSON' : '文本' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Files -->
        @if($httpRequest->files->count() > 0)
        <div class="section">
            <h2 class="section-title">上传文件</h2>
            @foreach($httpRequest->files as $file)
            <div class="file-item">
                <div class="file-info">
                    <div><span class="file-label">字段名:</span> <span class="file-value">{{ $file->field_name }}</span></div>
                    <div><span class="file-label">原始名称:</span> <span class="file-value">{{ $file->original_name }}</span></div>
                    <div><span class="file-label">MIME类型:</span> <span class="file-value">{{ $file->mime_type }}</span></div>
                    <div><span class="file-label">文件大小:</span> <span class="file-value">{{ round($file->file_size / 1024, 2) }} KB</span></div>
                    <div><span class="file-label">存储路径:</span> <span class="file-value">{{ $file->file_path }}</span></div>
                    <div><span class="file-label">SHA256哈希:</span> <span class="file-value" style="font-size: 12px;">{{ $file->file_hash }}</span></div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Response -->
        @if($httpRequest->response)
        <div class="section">
            <h2 class="section-title">响应信息</h2>

            <div style="margin-bottom: 15px;">
                <div class="info-item">
                    <span class="info-label">响应时间:</span>
                    <span class="info-value">{{ $httpRequest->response->response_time_ms }}ms</span>
                </div>
                <div class="info-item" style="margin-top: 8px;">
                    <span class="info-label">是否JSON:</span>
                    <span class="info-value">{{ $httpRequest->response->is_json ? '是' : '否' }}</span>
                </div>
            </div>

            <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 10px; color: #333;">响应头</h3>
            <div class="pre-box">
                <div class="json-display">{{ json_encode($httpRequest->response->headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
            </div>

            <h3 style="font-size: 16px; font-weight: 600; margin: 15px 0 10px; color: #333;">响应体</h3>
            <div class="pre-box">
                @if($httpRequest->response->is_json)
                <div class="json-display">{{ json_encode($httpRequest->response->json_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
                @else
                <div>{{ $httpRequest->response->body }}</div>
                @endif
            </div>
        </div>
        @endif

        <!-- Error -->
        @if($httpRequest->error)
        <div class="section">
            <h2 class="section-title">错误信息</h2>
            <div class="error-box">
                <div class="error-type">错误类型: {{ $httpRequest->error->error_type }}</div>
                <div class="error-message">错误消息: {{ $httpRequest->error->error_message }}</div>
                <div class="error-code">错误代码: {{ $httpRequest->error->error_code }}</div>
                @if($httpRequest->error->stack_trace)
                <h3 style="font-size: 14px; font-weight: 600; margin: 15px 0 8px; color: #991b1b;">堆栈追踪</h3>
                <div class="pre-box" style="background: #fee2e2; max-height: 300px;">
                    <div style="white-space: pre-wrap; font-size: 12px;">{{ $httpRequest->error->stack_trace }}</div>
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</body>
</html>