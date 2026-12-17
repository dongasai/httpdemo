<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HTTP测试系统 - Laravel项目</title>
    <link rel="stylesheet" href="/css/welcome.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>HTTP请求测试系统</h1>
            <p>基于Laravel构建的HTTP请求代理与日志管理平台</p>
            <div class="header-badge">Laravel 13.8 + PHP 8.3</div>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Core Features -->
            <div class="section">
                <h2 class="section-title">核心功能</h2>
                <div class="feature-grid">
                    <div class="feature-card">
                        <div class="feature-icon feature-icon-blue">⚡</div>
                        <h3 class="feature-title">请求代理</h3>
                        <p class="feature-desc">支持所有HTTP方法，代理发送请求到任何目标URL</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon feature-icon-green">📄</div>
                        <h3 class="feature-title">完整日志</h3>
                        <p class="feature-desc">记录headers、Query参数、POST数据、上传文件</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon feature-icon-yellow">✨</div>
                        <h3 class="feature-title">JSON智能处理</h3>
                        <p class="feature-desc">JSON请求自动解析并返回结构化响应数据</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon feature-icon-purple">⏱</div>
                        <h3 class="feature-title">性能追踪</h3>
                        <p class="feature-desc">毫秒级响应时间测量，实时监控请求性能</p>
                    </div>
                </div>
            </div>

            <!-- JSON Feature Highlight -->
            <div class="json-highlight">
                <h2>✨ JSON请求智能响应</h2>
                <p>系统核心特性：自动识别JSON请求，智能解析并结构化返回JSON格式响应数据</p>

                <div>
                    <strong>请求示例：</strong>
                    <div class="code-box">
curl -X POST "http://httpdemo.l4107.xiaobei.fun/api/proxy" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://api.example.com","method":"POST"}'
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <strong>响应格式：</strong>
                    <div class="code-box">
{
  "success": true,
  "data": {
    "request_id": 123,
    "status_code": 200,
    "response": {
      "body": { ... },  // 自动解析的JSON
      "is_json": true
    }
  }
}
                    </div>
                </div>
            </div>

            <!-- Quick Start -->
            <div class="section">
                <h2 class="section-title">快速开始</h2>
                <div class="quick-start-grid">
                    <div class="quick-start-item">
                        <div class="quick-start-number">1</div>
                        <h3 class="quick-start-title">API代理接口</h3>
                        <p class="quick-start-desc">
                            发送请求到：<span class="code-inline">POST /api/proxy</span><br>
                            参数：url（必填）、method（必填）、timeout（可选）
                        </p>
                    </div>

                    <div class="quick-start-item">
                        <div class="quick-start-number">2</div>
                        <h3 class="quick-start-title">Web管理界面</h3>
                        <p class="quick-start-desc">
                            访问：<a href="{{ route('request_logs.index') }}" style="color: #3b82f6;">/request_logs</a><br>
                            查看历史、搜索筛选、详情、删除
                        </p>
                    </div>

                    <div class="quick-start-item">
                        <div class="quick-start-number">3</div>
                        <h3 class="quick-start-title">文件上传</h3>
                        <p class="quick-start-desc">
                            支持multipart/form-data文件上传<br>
                            按日期存储：storage/app/http_files/{日期}/
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tech Stack -->
            <div class="section">
                <h2 class="section-title">技术栈</h2>
                <div class="tech-grid">
                    <div class="tech-card tech-laravel">
                        <div class="tech-name">Laravel</div>
                        <div class="tech-version">13.8</div>
                    </div>
                    <div class="tech-card tech-php">
                        <div class="tech-name">PHP</div>
                        <div class="tech-version">8.3+</div>
                    </div>
                    <div class="tech-card tech-sqlite">
                        <div class="tech-name">SQLite</div>
                        <div class="tech-version">Database</div>
                    </div>
                    <div class="tech-card tech-http">
                        <div class="tech-name">HTTP Client</div>
                        <div class="tech-version">Guzzle</div>
                    </div>
                </div>
            </div>

            <!-- Data Structure -->
            <div class="section">
                <h2 class="section-title">数据存储结构</h2>
                <div class="data-structure">
                    <div class="data-column">
                        <h3>数据库表（7个）</h3>
                        <div class="data-item">
                            <span class="data-badge">http_requests</span>
                            主请求记录
                        </div>
                        <div class="data-item">
                            <span class="data-badge">request_headers</span>
                            请求头
                        </div>
                        <div class="data-item">
                            <span class="data-badge">request_responses</span>
                            响应数据
                        </div>
                        <div class="data-item" style="font-size: 13px; color: #999;">
                            + request_query_params、post_data、files、errors
                        </div>
                    </div>

                    <div class="data-column">
                        <h3>文件存储</h3>
                        <div class="data-item">
                            <span class="data-icon">✓</span>
                            按日期分目录存储
                        </div>
                        <div class="data-item">
                            <span class="data-icon">✓</span>
                            UUID命名防冲突
                        </div>
                        <div class="data-item">
                            <span class="data-icon">✓</span>
                            SHA256哈希标识
                        </div>
                        <div class="data-item">
                            <span class="data-icon">✓</span>
                            7天自动清理（可配置）
                        </div>
                    </div>
                </div>
            </div>

            <!-- CTA -->
            <div class="cta-section">
                <a href="{{ route('request_logs.index') }}" class="cta-button">
                    查看请求日志 →
                </a>
                <div class="cta-hint">
                    或向任意路径发送HTTP请求，系统将自动记录
                </div>
                <div class="cta-hint" style="margin-top: 10px;">
                    新环境部署？先打开 <a href="{{ route('setup.index') }}" style="color: #3b82f6;">安装/初始化检测</a>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            Laravel {{ app()->version() }} | 详细文档：<a href="{{ asset('docs/HTTP测试系统使用文档.md') }}">HTTP测试系统使用文档.md</a>
        </div>
    </div>
</body>
</html>