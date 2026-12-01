<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>资金流水</title>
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
            <form class="layui-form" action="" lay-filter="transaction-search">
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:200px;">
                        <select name="currency_type_id" id="search_currency_type_id" lay-search lay-filter="transaction-currency-type">
                            <option value="">全部资金类型</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:200px;">
                        <input type="text" name="keyword" id="searchKeyword" placeholder="搜索描述关键字" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="change_type">
                            <option value="">全部变动类型</option>
                            <option value="1">收入</option>
                            <option value="2">支出</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="source">
                            <option value="">全部来源</option>
                            <option value="admin">后台操作</option>
                            <option value="recharge">充值</option>
                            <option value="withdraw">提现</option>
                            <option value="system">系统</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:140px;">
                        <input type="text" name="start_date" id="startDate" placeholder="开始时间" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:140px;">
                        <input type="text" name="end_date" id="endDate" placeholder="结束时间" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="transaction-query">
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
            <table id="transaction-table" lay-filter="transaction-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="transaction-amount-tpl">
        {{# if(d.change_type === 1){ }}
        <span style="color:#16b777;">+{{ d.amount }}</span>
        {{# } else { }}
        <span style="color:#ff5722;">{{ d.amount }}</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="transaction-change-type-tpl">
        {{# var map = {1:'收入',2:'支出'}; }}
        {{ map[d.change_type] || d.change_type }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'laydate', 'layer', 'jquery'], function() {
        var table = layui.table;
        var form = layui.form;
        var laydate = layui.laydate;
        var layer = layui.layer;
        var $ = layui.jquery;

        laydate.render({ elem: '#startDate' });
        laydate.render({ elem: '#endDate' });

        // 页面加载即渲染 layui 表单组件（含资金类型下拉），保证接口异常时也是 layui 下拉样式
        form.render();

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
            if (res.code === 0 && res.data) {
                var items = res.data || [];
                var options = '<option value="">全部资金类型</option>';
                $.each(items, function(i, ct) {
                    options += '<option value="' + ct.id + '">' + ct.name + '</option>';
                });
                $('#search_currency_type_id').html(options);
                // 动态填充后重新渲染 layui 下拉
                form.render('select');
            } else if (res && res.code !== 0) {
                layer.msg(res.message || '资金类型加载失败', { icon: 2, time: 1500 });
            }
        }).fail(showAjaxError);

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '用户名', field: 'username', align: 'center', width: 120 },
            { title: '资金类型', field: 'currency_type_name', align: 'center', width: 100 },
            { title: '变动金额', field: 'amount', align: 'center', width: 120, templet: '#transaction-amount-tpl' },
            { title: '变动前余额', field: 'balance_before', align: 'center', width: 120 },
            { title: '变动后余额', field: 'balance_after', align: 'center', width: 120 },
            { title: '变动类型', field: 'change_type', align: 'center', width: 90, templet: '#transaction-change-type-tpl' },
            { title: '来源', field: 'source_name', align: 'center', width: 90 },
            { title: '描述', field: 'description', align: 'center', minWidth: 160 },
            { title: '时间', field: 'create_time', align: 'center', width: 170 }
        ]];

        table.render({
            elem: '#transaction-table',
            url: '/admin/finance/api/transactions',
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
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(transaction-query)', function(data) {
            table.reload('transaction-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        // 重置：重新渲染 layui 下拉并按空条件刷新表格
        $('button[type="reset"]').on('click', function() {
            setTimeout(function() {
                form.render('select');
                table.reload('transaction-table', { where: {}, page: { curr: 1 } });
            }, 0);
        });

        table.on('toolbar(transaction-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('transaction-table');
            }
        });
    });
</script>
</body>
</html>
