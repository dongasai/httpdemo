# Laravel HTTP 测试系统

一个基于 Laravel 13.8 / PHP 8.3+ 的 HTTP 请求代理与测试系统。

> 本项目为传统后端渲染项目（Blade 模板由后端渲染），样式使用手写原生 CSS，所有静态资源本地自托管，不使用 CDN，不依赖 Vite / npm 构建步骤。

## 关于 Laravel

Laravel 是一个具有优雅语法表现的 Web 应用框架。我们相信开发过程必须是一种愉快且富有创造性的体验才能真正实现价值。Laravel 通过简化许多 Web 项目中常用的任务来减轻开发负担，例如：

- [简洁、快速的路由引擎](https://laravel.com/docs/routing)。
- [强大的依赖注入容器](https://laravel.com/docs/container)。
- 多种后端支持 [session](https://laravel.com/docs/session) 和 [cache](https://laravel.com/docs/cache) 存储。
- 直观、表达力强的 [数据库 ORM](https://laravel.com/docs/eloquent)。
- 数据库无关的 [数据库迁移系统](https://laravel.com/docs/migrations)。
- [强大的后台任务处理](https://laravel.com/docs/queues)。
- [实时事件广播](https://laravel.com/docs/broadcasting)。

Laravel 易于上手、功能强大，为大型、健壮的应用程序提供了所需的工具。

## HTTP 测试系统

本项目包含一个全面的 HTTP 请求代理和测试系统，功能特性包括：

### 核心功能
- **请求记录**：向任何目标 URL 发送 HTTP 请求，完整记录所有参数
- **完整日志**：记录请求头、Query 参数、POST 数据和上传文件
- **JSON 支持**：自动解析和格式化 JSON 请求/响应
- **文件管理**：文件按日期存储在 `storage/app/http_files/{日期}/`
- **请求历史**：从数据库查询历史请求，支持筛选和分页
- **性能追踪**：毫秒级响应时间测量

### API 接口


**基础 URL**: `http://httpdemo.l4107.xiaobei.fun/api`

| 方法 | 接口 | 描述 |
|------|------|------|
| POST | `/proxy` | 代理 HTTP 请求到目标 URL |
| GET | `/requests` | 列出所有请求记录（分页） |
| GET | `/requests/{id}` | 获取特定请求详情 |
| DELETE | `/requests/{id}` | 删除请求记录 |

### 快速示例

```bash
# 通过代理发送 GET 请求
curl -X POST "http://httpdemo.l4107.xiaobei.fun/api/proxy" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://httpbin.org/get","method":"GET"}'

# 查询请求历史
curl -X GET "http://httpdemo.l4107.xiaobei.fun/api/requests"
```

### 详细文档

完整使用说明请查看 [docs/HTTP测试系统使用文档.md](docs/HTTP测试系统使用文档.md)

### 数据存储

- **数据库**：SQLite，包含 7 个表用于完整的请求日志记录
- **文件**：上传文件按日期存储，使用 UUID 命名
- **配置**：`config/http_proxy.php` 配置超时和大小限制

## 许可证

本项目为开源软件，基于 [MIT license](https://opensource.org/licenses/MIT) 发布。
