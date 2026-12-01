<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>提现管理</title>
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
            <form class="layui-form" lay-filter="withdrawalSearch">
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:180px;">
                        <input type="text" name="keyword" placeholder="用户名/昵称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:180px;">
                        <input type="text" name="order_no" placeholder="提现单号" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="currency_type_id" id="search_currency_type_id" lay-ignore>
                            <option value="">全部资金类型</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="0">待审核</option>
                            <option value="1">已通过</option>
                            <option value="2">已驳回</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="withdrawal-query">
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
            <table id="withdrawal-table" lay-filter="withdrawal-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="withdrawal-status-tpl">
        {{# if(d.status === 0){ }}
        <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 1){ }}
        <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">已驳回</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="withdrawal-amount-tpl">
        {{ d.currency_symbol || '' }}{{ d.amount }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="withdrawal-bar">
        {{# if(d.status === 0){ }}
        <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="approve" data-permission="finance.withdraw.audit">通过</a>
        <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reject" data-permission="finance.withdraw.audit">驳回</a>
        {{# } else { }}
        <span style="color:#999;">已处理</span>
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
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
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
            }
        }).fail(showAjaxError);

        var cols = [[
            { title: '提现单号', field: 'order_no', align: 'center', width: 200 },
            { title: '用户', field: 'username', align: 'center', width: 130 },
            { title: '资金类型', field: 'currency_type_name', align: 'center', width: 100 },
            { title: '提现金额', field: 'amount', align: 'center', width: 120, templet: '#withdrawal-amount-tpl' },
            { title: '实际到账', field: 'actual_amount', align: 'center', width: 110 },
            { title: '收款账户', field: 'account_text', align: 'center', minWidth: 200 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#withdrawal-status-tpl' },
            { title: '申请时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#withdrawal-bar', align: 'center', width: 130, fixed: 'right' }
        ]];

        table.render({
            elem: '#withdrawal-table',
            url: '/admin/finance/api/withdrawals',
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
                // 行内审核按钮按权限隐藏
                $('.layui-table-body a[data-permission]').each(function() {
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

        function doAudit(id, approved, remark) {
            var loading = layer.load();
            $.ajax({
                url: '/admin/finance/api/withdrawals/' + id + '/audit',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ approved: approved, remark: remark || '' }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg(approved ? '已通过' : '已驳回并退回资金', { icon: 1, time: 1500 }, function() {
                            table.reload('withdrawal-table');
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                    }
                },
                error: function(xhr) {
                    layer.close(loading);
                    showAjaxError(xhr);
                }
            });
        }

        form.on('submit(withdrawal-query)', function(data) {
            table.reload('withdrawal-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(withdrawal-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('withdrawal-table');
            }
        });

        table.on('tool(withdrawal-table)', function(obj) {
            if (obj.event === 'approve') {
                layer.confirm(
                    '确认通过提现单 <b>' + obj.data.order_no + '</b>？<br><span style="color:#ff5722">通过前请确认已完成线下打款，通过后资金不再退回。</span>',
                    { icon: 3, title: '通过提现' },
                    function(index) {
                        layer.close(index);
                        doAudit(obj.data.id, true, '');
                    }
                );
            } else if (obj.event === 'reject') {
                layer.prompt({ title: '请输入驳回原因，提交后金额将退回用户余额', formType: 2, maxlength: 200 }, function(value, index) {
                    layer.close(index);
                    doAudit(obj.data.id, false, value || '');
                });
            }
        });
    });
</script>
</body>
</html>
