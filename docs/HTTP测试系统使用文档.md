# HTTP测试系统使用文档

## 系统概述

这是一个基于Laravel开发的HTTP请求代理测试系统，可以：
- 代理发送任何HTTP请求到目标URL
- 记录完整的请求信息（headers、query参数、POST数据、上传文件）
- 返回详细的响应信息
- JSON请求自动解析并返回JSON格式响应
- 存储请求日志到数据库，支持历史查询

## 功能特性

### 1. 请求代理
支持所有HTTP方法：GET、POST、PUT、DELETE、PATCH、HEAD、OPTIONS

### 2. 请求记录
自动记录以下信息：
- HTTP方法和目标URL
- 请求头（Headers）
- Query参数
- POST数据
- 上传的文件（存储在 storage/app/http_files/{日期}/）
- 响应状态码、响应头、响应体
- 响应时间（毫秒）

### 3. 文件存储
- 文件按日期分目录存储：`storage/app/http_files/2026-06-23/`
- 使用UUID命名，避免冲突
- 计算SHA256哈希值用于唯一标识

### 4. 响应处理
- JSON响应自动解析
- 包含完整的请求和响应信息

## API接口

### 基础地址
```
http://httpdemo.l4107.xiaobei.fun/api
```

### 1. 代理请求

**接口地址：** `POST /api/proxy`

**请求参数（JSON）：**
```json
{
  "url": "https://目标URL",
  "method": "GET|POST|PUT|DELETE|PATCH|HEAD|OPTIONS",
  "timeout": 30
}
```

**参数说明：**
- `url`（必填）：目标请求URL
- `method`（必填）：HTTP方法
- `timeout`（可选）：超时时间（秒），默认30秒，最大300秒

**请求示例：**

#### GET请求
```bash
curl -X POST "http://httpdemo.l4107.xiaobei.fun/api/proxy" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://httpbin.org/get",
    "method": "GET"
  }'
```

#### POST请求
```bash
curl -X POST "http://httpdemo.l4107.xiaobei.fun/api/proxy?url=https://httpbin.org/post&method=POST" \
  -H "Content-Type: application/json" \
  -d '{"name":"测试用户","email":"test@example.com"}'
```

#### 文件上传
```bash
curl -X POST "http://httpdemo.l4107.xiaobei.fun/api/proxy?url=https://httpbin.org/post&method=POST" \
  -F "avatar=@/path/to/file.jpg" \
  -F "name=测试用户"
```

**响应格式：**

成功响应：
```json
{
  "success": true,
  "data": {
    "request_id": 1,
    "target_url": "https://httpbin.org/get",
    "method": "GET",
    "status_code": 200,
    "response_time_ms": 5695,
    "request": {
      "headers": {
        "content-type": "application/json",
        "user-agent": "curl/8.5.0"
      },
      "query_params": {},
      "post_data": {},
      "files": []
    },
    "response": {
      "headers": {
        "Content-Type": "application/json",
        "Date": "Tue, 23 Jun 2026 06:53:37 GMT"
      },
      "body": {
        "args": {},
        "headers": {...},
        "url": "https://httpbin.org/get"
      },
      "is_json": true
    }
  }
}
```

错误响应：
```json
{
  "success": false,
  "error": {
    "request_id": 123,
    "target_url": "https://example.com",
    "method": "POST",
    "error_type": "ConnectionException",
    "error_message": "Could not resolve host",
    "error_code": "ERR_DNS_FAILURE"
  }
}
```

### 2. 查询请求列表

**接口地址：** `GET /api/requests`

**查询参数：**
- `method`：筛选HTTP方法
- `is_success`：筛选成功/失败（true/false）
- `page`：页码（默认1）
- `per_page`：每页数量（默认20）

**请求示例：**
```bash
# 查询所有请求
curl -X GET "http://httpdemo.l4107.xiaobei.fun/api/requests"

# 查询成功的POST请求
curl -X GET "http://httpdemo.l4107.xiaobei.fun/api/requests?method=POST&is_success=true"

# 分页查询
curl -X GET "http://httpdemo.l4107.xiaobei.fun/api/requests?page=2&per_page=50"
```

**响应格式：**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "method": "GET",
        "url": "http://httpdemo.l4107.xiaobei.fun/api/proxy",
        "target_url": "https://httpbin.org/get",
        "status_code": 200,
        "is_success": true,
        "response_time_ms": 5695,
        "created_at": "2026-06-23T06:53:37.000000Z"
      }
    ],
    "total": 3,
    "per_page": 20,
    "last_page": 1
  }
}
```

### 3. 查询单个请求详情

**接口地址：** `GET /api/requests/{id}`

**请求示例：**
```bash
curl -X GET "http://httpdemo.l4107.xiaobei.fun/api/requests/1"
```

**响应格式：**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "method": "GET",
    "target_url": "https://httpbin.org/get",
    "headers": [
      {"key": "content-type", "value": "application/json"}
    ],
    "query_params": [],
    "post_data": [],
    "files": [],
    "response": {
      "status_code": 200,
      "headers": {...},
      "body": {...},
      "is_json": true,
      "response_time_ms": 5695
    }
  }
}
```

### 4. 删除请求记录

**接口地址：** `DELETE /api/requests/{id}`

**请求示例：**
```bash
curl -X DELETE "http://httpdemo.l4107.xiaobei.fun/api/requests/1"
```

**响应格式：**
```json
{
  "success": true,
  "message": "Request deleted successfully"
}
```

## 数据存储

### 数据库表结构

系统使用SQLite数据库存储请求记录，包含7个表：

1. **http_requests** - 主请求记录表
2. **request_headers** - 请求头记录表
3. **request_query_params** - Query参数记录表
4. **request_post_data** - POST数据记录表
5. **request_files** - 上传文件记录表
6. **request_responses** - 响应记录表
7. **request_errors** - 错误记录表

### 文件存储位置

上传的文件存储在：
```
storage/app/http_files/{日期}/{UUID}.{扩展名}
```

例如：
```
storage/app/http_files/2026-06-23/a1b2c3d4-uuid.jpg
```

## 配置说明

配置文件位置：`config/http_proxy.php`

### 可配置项

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `default_timeout` | 30 | 默认超时时间（秒） |
| `max_timeout` | 300 | 最大超时时间（秒） |
| `connect_timeout` | 10 | 连接超时时间（秒） |
| `max_file_size` | 104857600 (100MB) | 最大文件大小 |
| `max_response_size` | 10485760 (10MB) | 最大响应大小 |
| `verify_ssl` | true | SSL证书验证 |
| `max_redirects` | 5 | 最大重定向次数 |

## 使用场景

### 1. API测试
测试第三方API接口，记录完整的请求和响应信息

### 2. 调试工具
调试HTTP请求问题，查看实际发送的请求内容和响应

### 3. 爬虫测试
测试爬虫请求，验证请求参数和响应格式

### 4. 文件上传测试
测试文件上传接口，验证文件是否正确上传

### 5. 性能测试
记录响应时间，分析API性能

## 错误处理

系统自动处理以下错误：
- DNS解析失败
- 连接超时
- SSL证书错误
- 重定向循环
- 响应过大
- JSON解析错误

所有错误都会记录到数据库，方便排查问题。

## 技术栈

- **后端：** Laravel 13.8 + PHP 8.3+
- **HTTP客户端：** Laravel HTTP Client（基于Guzzle）
- **数据库：** SQLite
- **文件存储：** Laravel Storage

## 测试结果

已测试功能：
- ✅ GET请求代理
- ✅ POST请求代理（JSON数据）
- ✅ 查询请求列表
- ✅ 查询单个请求详情
- ✅ 请求记录存储
- ✅ JSON响应解析
- ✅ 响应时间记录

待测试功能：
- ⏳ 文件上传
- ⏳ 大文件处理
- ⏳ 错误场景处理
- ⏳ DELETE/PUT/PATCH方法

## 访问地址

HTTP测试系统：http://httpdemo.l4107.xiaobei.fun/api/proxy

## 注意事项

1. 请遵守目标网站的使用条款和API限制
2. 不要发送恶意请求或攻击性请求
3. 大文件上传可能需要较长时间，请合理设置超时
4. 请求记录会持久化存储，请定期清理历史数据
5. 文件存储会占用磁盘空间，请定期清理旧文件

## 更新日志

### v1.0.0 (2026-06-23)
- 初始版本发布
- 支持所有HTTP方法
- 完整的请求记录功能
- JSON响应自动解析
- 文件按日期存储
- 查询接口完整实现