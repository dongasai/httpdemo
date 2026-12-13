<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>日志登录 - HTTP 请求监控</title>
    <style>
        :root {
            --bg: #0b0f14;
            --card: #151a21;
            --border: #2a3140;
            --text: #e6edf3;
            --muted: #8b949e;
            --primary: #4f8cff;
            --danger: #f85149;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 28px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 22px;
        }
        .sub {
            margin: 0 0 24px;
            color: var(--muted);
            font-size: 14px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--muted);
        }
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #0d1117;
            color: var(--text);
            font-size: 15px;
            outline: none;
        }
        input[type="password"]:focus {
            border-color: var(--primary);
        }
        .error {
            margin-top: 10px;
            color: var(--danger);
            font-size: 13px;
        }
        button {
            margin-top: 18px;
            width: 100%;
            padding: 12px 16px;
            border: 0;
            border-radius: 8px;
            background: var(--primary);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { filter: brightness(1.08); }
        .hint {
            margin-top: 18px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }
        code {
            background: #0d1117;
            padding: 2px 6px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>查看请求日志</h1>
        <p class="sub">该页面受密码保护，请输入访问密码。</p>

        <form method="POST" action="{{ route('request_logs.login.submit') }}">
            @csrf
            <label for="password">访问密码</label>
            <input type="password" id="password" name="password" autofocus required>
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror
            <button type="submit">进入</button>
        </form>

        <p class="hint">密码通过环境变量 <code>LOG_VIEW_PASSWORD</code> 配置。</p>
    </div>
</body>
</html>
