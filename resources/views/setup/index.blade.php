<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>安装初始化 - HTTP测试系统</title>
    <link rel="stylesheet" href="/css/setup.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>安装 / 初始化检测</h1>
            <p>检查部署环境是否就绪，并执行必要的初始化（不修改文件权限）</p>
            <div class="header-badge">
                @if($allOk)
                    <span class="badge badge-ok">状态：就绪</span>
                @else
                    <span class="badge badge-bad">状态：需要处理</span>
                @endif
            </div>
        </div>

        <div class="content">
            @if($initResult)
                <div class="section">
                    <h2 class="section-title">初始化执行结果</h2>
                    <div class="result-list">
                        @foreach($initResult as $item)
                            <div class="result-item {{ $item['ok'] ? 'is-ok' : 'is-bad' }}">
                                <div class="result-title">
                                    <span class="status-dot {{ $item['ok'] ? 'dot-ok' : 'dot-bad' }}"></span>
                                    {{ $item['title'] }}
                                    <span class="result-badge {{ $item['ok'] ? 'badge-ok' : 'badge-bad' }}">{{ $item['ok'] ? '成功' : '失败' }}</span>
                                </div>
                                <ul class="result-messages">
                                    @foreach($item['messages'] as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="section">
                <h2 class="section-title">环境检查</h2>
                <div class="check-list">
                    @foreach($checks as $check)
                        <div class="check-item {{ $check['ok'] ? 'is-ok' : 'is-bad' }}">
                            <div class="check-main">
                                <span class="status-dot {{ $check['ok'] ? 'dot-ok' : 'dot-bad' }}"></span>
                                <span class="check-title">{{ $check['title'] }}</span>
                                <span class="check-badge {{ $check['ok'] ? 'badge-ok' : 'badge-bad' }}">{{ $check['ok'] ? '通过' : '待处理' }}</span>
                            </div>
                            <div class="check-message">{{ $check['message'] }}</div>
                            @if(!empty($check['hint']))
                                <div class="check-hint">处理建议：{{ $check['hint'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="section">
                <h2 class="section-title">执行初始化</h2>
                <div class="action-box">
                    @if($allOk)
                        <p class="action-desc action-desc-ok">
                            <strong>环境检查已全部通过，已完成初始化。</strong>为避免误操作，网页端不允许重复初始化。
                        </p>
                        <div class="action-form">
                            <a href="{{ route('setup.index') }}" class="btn-secondary">重新检测</a>
                            <a href="{{ route('home') }}" class="btn-link">返回首页</a>
                        </div>
                    @else
                        <p class="action-desc">
                            将尝试执行以下操作（<strong>不会修改权限</strong>）：
                        </p>
                        <ul class="action-list">
                            <li>创建缺失的存储目录（<code>storage/*</code>、<code>bootstrap/cache</code>）</li>
                            <li>当使用 SQLite 且数据库文件不存在时，创建空的数据库文件</li>
                            <li>执行数据库迁移（<code>php artisan migrate --force</code>）</li>
                        </ul>
                        <p class="action-note">
                            权限问题请自行处理；镜像构建时已设置 <code>storage</code> / <code>bootstrap/cache</code> 的默认权限，运行时不在此处自动修改。
                        </p>
                        <form method="POST" action="{{ route('setup.initialize') }}" class="action-form">
                            @csrf
                            <button type="submit" class="btn-primary">执行初始化</button>
                            <a href="{{ route('setup.index') }}" class="btn-secondary">重新检测</a>
                            <a href="{{ route('home') }}" class="btn-link">返回首页</a>
                        </form>
                    @endif
                </div>
            </div>

            <div class="section section-muted">
                <h2 class="section-title">部署提示</h2>
                <ul class="tips-list">
                    <li><code>APP_KEY</code> 必须通过环境变量或 <code>.env</code> 配置；命令行初始化可自动生成（见下方命令）。</li>
                    <li>Docker 部署时只挂载 <code>/var/www/html/storage</code> 一个目录，用于持久化数据库与上传文件。</li>
                    <li>使用空的命名卷首次启动时，会沿用镜像内的 <code>storage</code> 目录结构与权限；启动后执行一次初始化即可。</li>
                    <li>命令行初始化：<code>php artisan app:init</code>（Docker：<code>docker compose exec web php artisan app:init</code>）。</li>
                </ul>
            </div>
        </div>

        <div class="footer">
            <a href="{{ route('home') }}">首页</a>
            <span class="sep">|</span>
            <a href="{{ route('request_logs.index') }}">请求日志</a>
            <span class="sep">|</span>
            <span>Laravel {{ app()->version() }}</span>
        </div>
    </div>
</body>
</html>
