<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>资金来源渠道</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="渠道名称/来源代码" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="channel-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="channel-table" lay-filter="channel-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="channel-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="channel-app-tpl">
        {{# if(d.app_id){ }}
            <span class="layui-badge layui-bg-blue">{{ d.app_id }}</span>
        {{# } else { }}
            <span class="layui-badge">系统</span>
        {{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'layer', 'jquery'], function() {
        var table = layui.table;
        var form = layui.form;
        var layer = layui.layer;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            statusCode: {
                401: function(){
                    layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function(){
                        var redirect = encodeURIComponent(window.location.pathname + window.location.search);
                        window.location.href = '/admin/login?redirect=' + redirect;
                    });
                }
            }
        });

        function showAjaxError(xhr) {
            if (xhr.status === 401) {
                return;
            }
            var message = '请求失败';
            try {
                var body = JSON.parse(xhr.responseText || '{}');
                if (body && body.message) {
                    message = body.message;
                }
            } catch (e) {
                message = '请求失败';
            }
            layer.msg(message, { icon: 2, time: 1500 });
        }

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '来源代码', field: 'code', align: 'center', minWidth: 200 },
            { title: '显示名称', field: 'name', align: 'center', width: 150 },
            { title: '注册应用', field: 'app_id', align: 'center', width: 150, templet: '#channel-app-tpl' },
            { title: '描述', field: 'description', align: 'center', minWidth: 150 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#channel-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 }
        ]];

        var inst = table.render({
            elem: '#channel-table',
            url: '/admin/finance/api/source-channels',
            request: { pageName: 'page', limitName: 'per_page' },
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            done: function() {
                $('.layui-table-body [data-permission]').each(function() {
                    if (window.hasPermission && !window.hasPermission($(this).data('permission'))) {
                        $(this).remove();
                    }
                });
            },
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(channel-query)', function(data) {
            table.reload('channel-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        form.on('switch(channel-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/finance/api/source-channels/' + id,
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('状态更新成功', { icon: 1, time: 1000 });
                        var rowIndex = $(obj.elem).closest('tr').data('index');
                        table.updateRow(inst, { status: obj.elem.checked ? 1 : 0 }, rowIndex);
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render();
                    }
                },
                error: function(xhr) {
                    showAjaxError(xhr);
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            });
        });

        table.on('toolbar(channel-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('channel-table');
            }
        });
    });
</script>
</body>
</html>
