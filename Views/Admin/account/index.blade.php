<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>资金账户管理</title>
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
                        <input type="text" name="keyword" placeholder="用户名/昵称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="account-query">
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
            <table id="account-table" lay-filter="account-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="account-status-tpl">
        {{# if(d.status == 1){ }}
        <span class="layui-badge layui-bg-green">正常</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">禁用</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="account-bar">
        <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="adjust" data-permission="finance.account.adjust">调整</a>
        <a class="layui-btn layui-btn-xs" lay-event="payout" data-permission="finance.account.view">账户</a>
    </script>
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

        $.get('/admin/finance/api/currency-types/all', function(res) {
            var currencyTypes = [];
            if (res.code === 0 && res.data) {
                currencyTypes = res.data || [];
            }

            var fixedCols = [
                { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
                { title: '用户名', field: 'username', align: 'center', minWidth: 120 },
                { title: '昵称', field: 'nickname', align: 'center', minWidth: 120 }
            ];

            var balanceCols = [];
            $.each(currencyTypes, function(i, ct) {
                balanceCols.push({
                    title: ct.name + '(' + (ct.symbol || '') + ')',
                    field: 'balance_' + ct.code,
                    align: 'center',
                    width: 140
                });
            });

            var actionCols = [
                { title: '状态', field: 'status', align: 'center', width: 100, templet: '#account-status-tpl' },
                { title: '操作', toolbar: '#account-bar', align: 'center', width: 150, fixed: 'right' }
            ];

            var allCols = fixedCols.concat(balanceCols).concat(actionCols);

            table.render({
                elem: '#account-table',
                url: '/admin/finance/api/accounts',
                request: { pageName: 'page', limitName: 'per_page' },
                page: {
                    layout: ['count', 'prev', 'page', 'next', 'limit'],
                    groups: 5,
                    limit: 20,
                    limits: [10, 20, 50, 100]
                },
                cols: [allCols],
                skin: false,
                defaultToolbar: [{
                    title: '刷新',
                    layEvent: 'refresh',
                    icon: 'layui-icon-refresh'
                }, 'filter', 'print', 'exports'],
                done: function() {
                    $('.layui-table-body a[data-permission]').each(function() {
                        if (window.hasPermission && !window.hasPermission($(this).data('permission'))) {
                            $(this).remove();
                        }
                    });
                },
                parseData: function(res) {
                    var list = [];
                    if (res.code === 0 && res.data) {
                        var items = res.data.items || [];
                        $.each(items, function(i, item) {
                            var row = {
                                id: item.id,
                                user_id: item.user_id,
                                username: item.username,
                                nickname: item.nickname,
                                status: item.status
                            };
                            if (item.balances) {
                                $.each(item.balances, function(j, b) {
                                    row['balance_' + b.code] = b.symbol + ' ' + parseFloat(b.balance).toFixed(b.precision || 2);
                                });
                            }
                            list.push(row);
                        });
                    }
                    return {
                        "code": res.code === 0 ? 0 : 1,
                        "msg": res.message || "",
                        "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                        "data": list
                    };
                }
            });
        }).fail(showAjaxError);

        form.on('submit(account-query)', function(data) {
            table.reload('account-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(account-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('account-table');
            }
        });

        table.on('tool(account-table)', function(obj) {
            if (!window.hasPermission || window.hasPermission('finance.account.adjust')) {
                if (obj.event === 'adjust') {
                    layer.open({
                        type: 2,
                        title: '资金调整 - ' + obj.data.username,
                        area: ['400px', '396px'],
                        shade: [0.5, '#000'],
                        shadeClose: 0,
                        closeBtn: 1,
                        content: '/admin/finance/accounts/adjust?user_id=' + obj.data.user_id,
                        end: function() {
                            table.reload('account-table');
                        }
                    });
                    return;
                }
            }

            if (obj.event === 'payout') {
                if (window.hasPermission && !window.hasPermission('finance.account.view')) {
                    layer.msg('无访问权限', { icon: 2 });
                    return;
                }
                layer.open({
                    type: 2,
                    title: '收款账户 - ' + obj.data.username,
                    area: ['720px', '560px'],
                    shade: [0.5, '#000'],
                    shadeClose: 0,
                    closeBtn: 1,
                    content: '/admin/finance/accounts/payout?user_id=' + obj.data.user_id,
                    end: function() {
                        table.reload('account-table');
                    }
                });
            }
        });
    });
</script>
</body>
</html>
