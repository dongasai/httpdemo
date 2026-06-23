# Gitea Actions 配置指南

## 一、配置 Registry Token（必须）

### 1. 创建 Gitea 访问令牌

**步骤**：
1. 登录 Gitea：`http://192.168.4.101:32127`
2. 进入用户设置 → 应用 → 访问令牌
3. 点击 "生成新令牌"
4. 配置权限：
   - **必须勾选**：`write:packages`（推送镜像权限）
   - **必须勾选**：`read:packages`（拉取镜像权限）
   - 可选：`repo`（仓库访问权限）
5. 点击 "生成令牌"
6. **重要**：立即复制 Token（只显示一次）

**示例**：
```
Token: gitea_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

### 2. 配置仓库 Secret

**步骤**：
1. 进入仓库页面（如：`demo/laravel_httpdemo`）
2. 点击 Settings → Secrets → Actions
3. 点击 "Add secret"
4. 输入配置：
   - **Name**：`REGISTRY_TOKEN`（必须精确匹配）
   - **Value**：刚才生成的 Token（如：`gitea_xxxxxxxxxx`）
5. 点击 "Add secret" 保存

**验证**：
- Secret 列表中能看到 `REGISTRY_TOKEN`（值被隐藏）
- Workflow 中使用：`${{ secrets.REGISTRY_TOKEN }}`

---

## 二、Workflow 文件说明

### 文件位置
```
.gitea/workflows/docker-build.yml
```

### 触发条件
- **Push**：main 或 master 分支推送时触发
- **Pull Request**：PR 创建/更新时触发（仅构建，不推送）

### 构建流程

1. **检出代码**：`actions_checkout@v4`
2. **登录 Registry**：使用 `gitea.actor`（触发用户）+ `secrets.REGISTRY_TOKEN`
3. **设置构建信息**：
   - 构建时间：`date '+%Y-%m-%d %H:%M:%S %Z'`
   - 提交哈希：`${{ gitea.sha }}`
4. **构建并推送镜像**：
   - Dockerfile 路径：`./Dockerfile`
   - 上下文：根目录
   - 构建参数：传递给 Dockerfile ARG

### 镜像标签策略

推送 3 个标签（方便回滚和追溯）：
- `latest`：最新版本（每次推送覆盖）
- `sha-<commit>`：提交哈希（唯一标识，如：`sha-a1b2c3d4`）
- `<branch-name>`：分支名（如：`main`、`master`）

**示例**：
```
192.168.4.101:32127/demo/laravel_httpdemo:latest
192.168.4.101:32127/demo/laravel_httpdemo:sha-a1b2c3d4
192.168.4.101:32127/demo/laravel_httpdemo:main
```

---

## 三、Dockerfile 构建参数

### ARG 定义（接收 workflow 参数）

```dockerfile
ARG BUILD_TIME      # 构建时间
ARG BUILD_BRANCH    # 分支名
ARG BUILD_COMMIT    # 提交哈希
ARG BUILD_RUNNER    # Runner 名称
```

### LABEL 存储（可追溯来源）

```dockerfile
LABEL build.time="${BUILD_TIME}" \
      build.branch="${BUILD_BRANCH}" \
      build.commit="${BUILD_COMMIT}" \
      build.runner="${BUILD_RUNNER}"
```

**查看镜像元数据**：
```bash
docker inspect <image> | grep Labels -A 5
```

输出示例：
```json
"Labels": {
    "build.time": "2026-06-23 14:30:00 CST",
    "build.branch": "main",
    "build.commit": "a1b2c3d4e5f6...",
    "build.runner": "ubuntu-latest"
}
```

---

## 四、常见问题排查

### 1. 推送失败：`denied: requested access to the resource is denied`

**原因**：
- Token 权限不足（缺少 `write:packages`）
- Secret 未配置或名称错误
- Registry 地址错误

**解决**：
1. 检查 Token 权限：确保勾选 `write:packages` + `read:packages`
2. 检查 Secret 名称：必须是 `REGISTRY_TOKEN`（大小写敏感）
3. 检查 Registry 地址：`192.168.4.101:32127`（IP + 端口）

### 2. 构建失败：`COPY failed: file not found`

**原因**：文件路径错误或不在构建上下文内

**解决**：
- 确保 Dockerfile 在根目录
- 确保 `context: .`（根目录作为上下文）

### 3. PR 触发了推送

**原因**：Workflow 配置错误

**解决**：
- 检查 `push: ${{ gitea.event_name != 'pull_request' }}`（PR 不推送）
- 检查 `if: gitea.event_name != 'pull_request'`（登录步骤）

---

## 五、最佳实践清单

- ✅ Token 权限：`write:packages` + `read:packages`
- ✅ Secret 名称：`REGISTRY_TOKEN`（精确匹配）
- ✅ 多标签推送：`latest` + `sha-<commit>` + `<branch>`
- ✅ PR 仅构建：不推送镜像（避免浪费 Registry 空间）
- ✅ 构建参数传递：通过 `$GITEA_OUTPUT`（不在 build-args 写 Shell 命令）
- ✅ LABEL 存储信息：追溯构建来源
- ✅ uses 格式完整：`http://192.168.4.101:32127/github/<action>@version`

---

## 六、测试 Workflow

### 手动触发测试

**方法 1**：推送代码到 main 分支
```bash
git add .gitea/workflows/docker-build.yml
git commit -m "添加 Gitea Actions workflow"
git push origin main
```

**方法 2**：创建 Pull Request
```bash
git checkout -b test-workflow
git add .gitea/workflows/docker-build.yml
git commit -m "测试 workflow"
git push origin test-workflow
# 在 Gitea 创建 PR，观察构建过程
```

### 查看构建日志

1. 进入仓库页面
2. 点击 Actions 标签页
3. 查看最新运行的 workflow
4. 点击步骤查看详细日志

**预期结果**：
- ✅ 代码检出成功
- ✅ Registry 登录成功
- ✅ 构建信息设置完成
- ✅ 镜像构建成功（5-10分钟）
- ✅ 镜像推送成功（3个标签）
- ✅ 输出镜像信息

---

## 七、拉取使用镜像

### 拉取镜像

```bash
# 登录 Registry（如果私有仓库）
docker login 192.168.4.101:32127
# 输入用户名和 Token

# 拉取镜像
docker pull 192.168.4.101:32127/demo/laravel_httpdemo:latest

# 或指定版本
docker pull 192.168.4.101:32127/demo/laravel_httpdemo:sha-a1b2c3d4
```

### 运行容器

```bash
docker run -d \
  --name laravel-app \
  -p 8080:80 \
  192.168.4.101:32127/demo/laravel_httpdemo:latest
```

### 查看构建信息

```bash
docker inspect laravel-app | grep Labels -A 5
```

---

## 参考资料

- Workflow 文件：[.gitea/workflows/docker-build.yml](../.gitea/workflows/docker-build.yml)
- Dockerfile：[Dockerfile](../Dockerfile)
- Gitea Actions 文档：https://docs.gitea.com/usage/actions/overview
- Docker Registry：https://docs.gitea.com/usage/packages/container