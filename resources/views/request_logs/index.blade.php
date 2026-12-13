<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HTTP请求日志查看</title>
    <link rel="stylesheet" href="/css/request_logs_index.css">
</head>
<body>
    <div class="container">
        <!-- 标题 -->
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;">
            <div>
                <h1>HTTP请求日志查看</h1>
                <p class="subtitle">查看、搜索和管理所有HTTP请求记录</p>
            </div>
            @if(config('http_proxy.log_view_password'))
            <form method="POST" action="{{ route('request_logs.logout') }}" style="margin-top:6px;">
                @csrf
                <button type="submit" class="btn btn-secondary">退出登录</button>
            </form>
            @endif
        </div>

        <!-- 统计卡片 -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">总请求</div>
                <div class="stat-value stat-total">{{ $stats['total'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">成功请求</div>
                <div class="stat-value stat-success">{{ $stats['success'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">失败请求</div>
                <div class="stat-value stat-failed">{{ $stats['failed'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">平均响应时间</div>
                <div class="stat-value stat-time">{{ round($stats['avg_time']) }}ms</div>
            </div>
        </div>

        <!-- 筛选表单 -->
        <div class="filter-panel">
            <form method="GET" action="{{ route('request_logs.index') }}" class="filter-grid">
                <div class="filter-group">
                    <label>HTTP方法</label>
                    <select name="method">
                        <option value="">全部</option>
                        <option value="GET" {{ request('method') == 'GET' ? 'selected' : '' }}>GET</option>
                        <option value="POST" {{ request('method') == 'POST' ? 'selected' : '' }}>POST</option>
                        <option value="PUT" {{ request('method') == 'PUT' ? 'selected' : '' }}>PUT</option>
                        <option value="DELETE" {{ request('method') == 'DELETE' ? 'selected' : '' }}>DELETE</option>
                        <option value="PATCH" {{ request('method') == 'PATCH' ? 'selected' : '' }}>PATCH</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>状态</label>
                    <select name="is_success">
                        <option value="">全部</option>
                        <option value="1" {{ request('is_success') == '1' ? 'selected' : '' }}>成功</option>
                        <option value="0" {{ request('is_success') == '0' ? 'selected' : '' }}>失败</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>状态码</label>
                    <input type="number" name="status_code" value="{{ request('status_code') }}" placeholder="例如: 200">
                </div>
                <div class="filter-group">
                    <label>请求path</label>
                    <input type="text" name="path" value="{{ request('path') }}" placeholder="例如: /api/users">
                </div>
                <div class="filter-group">
                    <label>排除path</label>
                    <input type="text" name="exclude_path" value="{{ request('exclude_path', '/demo') }}" placeholder="例如: /demo">
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">筛选</button>
                    <a href="{{ route('request_logs.index') }}?exclude_path=" class="btn btn-secondary">清空</a>
                </div>
            </form>
        </div>

        <!-- 批量操作栏 -->
        <div class="batch-actions" id="batchActions" style="display: none;">
            <div class="batch-info">
                已选择 <span class="batch-selected" id="selectedCount">0</span> 条记录
            </div>
            <div class="batch-buttons">
                <button class="btn btn-secondary" onclick="clearSelection()">取消选择</button>
                <button class="btn btn-danger" onclick="batchDelete()">批量删除</button>
            </div>
        </div>

        <!-- 请求列表 -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="checkbox-cell">
                            <input type="checkbox" class="checkbox" id="selectAll" onclick="toggleSelectAll()">
                        </th>
                        <th>ID</th>
                        <th>方法</th>
                        <th>域名</th>
                        <th>请求path</th>
                        <th>状态码</th>
                        <th>响应时间</th>
                        <th>状态</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requests as $request)
                    <tr>
                        <td class="checkbox-cell">
                            <input type="checkbox" class="checkbox request-checkbox" data-id="{{ $request->id }}" onchange="updateSelection()">
                        </td>
                        <td>{{ $request->id }}</td>
                        <td>
                            <span class="badge badge-{{ strtolower($request->method) }}">
                                {{ $request->method }}
                            </span>
                        </td>
                        <td class="truncate" style="max-width: 200px;">{{ parse_url($request->url, PHP_URL_HOST) ?? '-' }}</td>
                        <td class="truncate">{{ parse_url($request->url, PHP_URL_PATH) ?? '/' }}</td>
                        <td>
                            @if($request->status_code)
                            <span class="badge {{ $request->status_code >= 200 && $request->status_code < 300 ? 'status-success' :
                               ($request->status_code >= 400 ? 'status-failed' : 'status-warning') }}">
                                {{ $request->status_code }}
                            </span>
                            @else
                            <span style="color: #999;">N/A</span>
                            @endif
                        </td>
                        <td>
                            @if($request->response)
                            {{ $request->response->response_time_ms }}ms
                            @else
                            <span style="color: #999;">N/A</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $request->is_success ? 'status-success' : 'status-failed' }}">
                                {{ $request->is_success ? '成功' : '失败' }}
                            </span>
                        </td>
                        <td style="font-size: 13px; color: #666;">{{ $request->created_at->format('Y-m-d H:i:s') }}</td>
                        <td>
                            <a href="{{ route('request_logs.show', $request->id) }}" target="_blank" class="action-btn">查看</a>
                            <span class="action-btn action-btn-delete" data-id="{{ $request->id }}" onclick="confirmDelete(this.dataset.id)">删除</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            @if($requests->isEmpty())
            <div class="empty-message">暂无请求记录</div>
            @endif
        </div>

        <!-- 分页 -->
        @if($requests->hasPages())
        <div class="pagination">
            @include('components.pagination', ['paginator' => $requests->appends(request()->query())])
        </div>
        @endif
    </div>

    <!-- 删除确认模态框 -->
    <div id="deleteModal" class="modal-overlay">
        <div class="modal modal-delete">
            <div class="modal-header">
                <h3 id="deleteModalTitle">确认删除</h3>
                <button class="modal-close" onclick="closeDeleteModal()">×</button>
            </div>
            <div class="modal-body">
                <p id="deleteModalMessage" style="margin-bottom: 20px;">确定要删除这条请求记录吗？此操作不可恢复。</p>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button class="btn btn-secondary" onclick="closeDeleteModal()">取消</button>
                    <button class="btn btn-danger" onclick="executeDelete()">删除</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let deleteRequestId = null;
        let deleteMode = 'single'; // 'single' or 'batch'
        let selectedIds = [];

        // 获取CSRF token
        function getCsrfToken() {
            const token = document.querySelector('meta[name="csrf-token"]');
            return token ? token.getAttribute('content') : '';
        }

        function toggleSelectAll() {
            const selectAllCheckbox = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.request-checkbox');

            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });

            updateSelection();
        }

        function updateSelection() {
            const checkboxes = document.querySelectorAll('.request-checkbox:checked');
            selectedIds = Array.from(checkboxes).map(cb => cb.dataset.id);

            const batchActions = document.getElementById('batchActions');
            const selectedCount = document.getElementById('selectedCount');

            if (selectedIds.length > 0) {
                batchActions.style.display = 'flex';
                selectedCount.textContent = selectedIds.length;
            } else {
                batchActions.style.display = 'none';
            }

            // Update select all checkbox state
            const allCheckboxes = document.querySelectorAll('.request-checkbox');
            const selectAllCheckbox = document.getElementById('selectAll');
            selectAllCheckbox.checked = allCheckboxes.length > 0 && allCheckboxes.length === checkboxes.length;
        }

        function clearSelection() {
            const checkboxes = document.querySelectorAll('.request-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            document.getElementById('selectAll').checked = false;
            selectedIds = [];
            updateSelection();
        }

        function confirmDelete(id) {
            deleteRequestId = id;
            deleteMode = 'single';
            document.getElementById('deleteModalTitle').textContent = '确认删除';
            document.getElementById('deleteModalMessage').textContent = '确定要删除这条请求记录吗？此操作不可恢复。';

            const modalOverlay = document.getElementById('deleteModal');
            const modalContent = modalOverlay.querySelector('.modal');
            modalOverlay.classList.add('active');
            modalContent.classList.add('active');
        }

        function batchDelete() {
            console.log('batchDelete called');
            console.log('selectedIds:', selectedIds);

            if (selectedIds.length === 0) {
                alert('请先选择要删除的记录');
                return;
            }

            console.log('准备显示模态框');
            deleteMode = 'batch';
            deleteRequestId = null;

            const modalOverlay = document.getElementById('deleteModal');
            const modalContent = modalOverlay.querySelector('.modal');
            console.log('模态框遮罩层:', modalOverlay);
            console.log('模态框内容:', modalContent);

            document.getElementById('deleteModalTitle').textContent = '批量删除确认';
            document.getElementById('deleteModalMessage').textContent = '确定要删除选中的 ' + selectedIds.length + ' 条记录吗？此操作不可恢复。';

            modalOverlay.classList.add('active');
            modalContent.classList.add('active');
            console.log('遮罩层类列表:', modalOverlay.className);
            console.log('内容层类列表:', modalContent.className);
        }

        function closeDeleteModal() {
            deleteRequestId = null;
            deleteMode = 'single';
            const modalOverlay = document.getElementById('deleteModal');
            const modalContent = modalOverlay.querySelector('.modal');
            modalOverlay.classList.remove('active');
            modalContent.classList.remove('active');
        }

        function executeDelete() {
            if (deleteMode === 'single' && !deleteRequestId) return;
            if (deleteMode === 'batch' && selectedIds.length === 0) return;

            const csrfToken = getCsrfToken();
            const headers = {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            };

            if (deleteMode === 'batch') {
                // Batch delete
                Promise.all(selectedIds.map(id =>
                    fetch('/request_logs/' + id, {
                        method: 'DELETE',
                        headers: headers
                    })
                ))
                .then(results => {
                    const modalOverlay = document.getElementById('deleteModal');
                    const modalContent = modalOverlay.querySelector('.modal');
                    modalOverlay.classList.remove('active');
                    modalContent.classList.remove('active');
                    clearSelection();
                    location.reload();
                })
                .catch(error => {
                    alert('批量删除失败');
                });
            } else {
                // Single delete
                fetch('/request_logs/' + deleteRequestId, {
                    method: 'DELETE',
                    headers: headers
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const modalOverlay = document.getElementById('deleteModal');
                            const modalContent = modalOverlay.querySelector('.modal');
                            modalOverlay.classList.remove('active');
                            modalContent.classList.remove('active');
                            location.reload();
                        } else {
                            alert('删除失败');
                        }
                    });
            }
        }

        // Click overlay to close modal
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });
    </script>
</body>
</html>