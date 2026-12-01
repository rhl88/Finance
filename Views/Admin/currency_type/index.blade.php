<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>资金类型管理</title>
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
            <table id="currency-type-table" lay-filter="currency-type-table"></table>
        </div>
    </div>

    <script type="text/html" id="currency-type-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="finance.currency_type.manage">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="currency-type-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="currency-type-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="currency-type-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'layer', 'jquery', 'common', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var layer = layui.layer;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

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
            { title: '类型名称', field: 'name', align: 'center', minWidth: 140 },
            { title: '编码', field: 'code', align: 'center', width: 120 },
            { title: '符号', field: 'symbol', align: 'center', width: 80 },
            { title: '精度', field: 'precision', align: 'center', width: 80 },
            { title: '排序', field: 'sort', align: 'center', width: 80, sort: true },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#currency-type-status-tpl' },
            { title: '操作', toolbar: '#currency-type-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#currency-type-table',
            url: '/admin/finance/api/currency-types',
            request: { pageName: 'page', limitName: 'per_page' },
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#currency-type-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            done: function() {
                $('.layui-table-tool a[data-permission], .layui-table-body a[data-permission]').each(function() {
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

        form.on('switch(currency-type-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/finance/api/currency-types/' + id + '/status',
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

        table.on('toolbar(currency-type-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 2,
                    title: '新增资金类型',
                    area: ['550px', '496px'],
                    shade: [0.5, '#000'],
                    shadeClose: 0,
                    closeBtn: 1,
                    content: '/admin/finance/currency-types/form',
                    end: function() {
                        table.reload('currency-type-table');
                    }
                });
            } else if (obj.event === 'refresh') {
                table.reload('currency-type-table');
            }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: [
                        { title: '编辑', id: 'edit' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({
                                type: 2,
                                title: '编辑资金类型：' + obj.data.name,
                                area: ['550px', '496px'],
                                shade: [0.5, '#000'],
                                shadeClose: 0,
                                closeBtn: 1,
                                content: '/admin/finance/currency-types/form?id=' + obj.data.id,
                                end: function() {
                                    table.reload('currency-type-table');
                                }
                            });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该资金类型？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/finance/api/currency-types/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('currency-type-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function(xhr) {
                                        layer.close(loading);
                                        showAjaxError(xhr);
                                    }
                                });
                            });
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
