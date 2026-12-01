<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>收款账户</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .payout-form { padding: 20px 20px 0 0; }
        .payout-form .layui-form-label { white-space: nowrap; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div style="margin-bottom:10px;">
                <button class="layui-btn layui-btn-sm layui-btn-normal" id="btnAddPayout" data-permission="finance.account.view">
                    <i class="fa fa-plus"></i> 添加账户
                </button>
                <span style="color:#999;font-size:12px;margin-left:8px;">收款账户用于用户提现到账，支持银行卡、微信、支付宝</span>
            </div>

            <script type="text/html" id="payout-bar">
                <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="finance.account.view">删除</a>
            </script>

            <table id="payout-table" lay-filter="payout-table"></table>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function(){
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

    function hideNoPermission() {
        if (!window.hasPermission) {
            return;
        }
        $('[data-permission]').each(function() {
            if (!window.hasPermission($(this).data('permission'))) {
                $(this).remove();
            }
        });
    }

    var userId = new URLSearchParams(window.location.search).get('user_id');
    var currentPayoutIndex = null;

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '类型', field: 'type_name', align: 'center', width: 90 },
        { title: '收款人', field: 'account_name', align: 'center', width: 110 },
        { title: '账号', field: 'account_no_masked', align: 'center', minWidth: 180 },
        { title: '开户银行', field: 'bank_name', align: 'center', width: 130 },
        { title: '状态', field: 'status', align: 'center', width: 80, templet: function(d){
            return d.status == 1 ? '<span class="layui-badge layui-bg-green">启用</span>' : '<span class="layui-badge layui-bg-gray">禁用</span>';
        } },
        { title: '添加时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#payout-bar', align: 'center', width: 90, fixed: 'right' }
    ]];

    table.render({
        elem: '#payout-table',
        url: '/admin/finance/api/payout-accounts?user_id=' + userId,
        request: { pageName: 'page', limitName: 'per_page' },
        page: false,
        cols: cols,
        skin: false,
        defaultToolbar: [],
        done: function() {
            $('.layui-table-body a[data-permission]').each(function() {
                if (window.hasPermission && !window.hasPermission($(this).data('permission'))) {
                    $(this).remove();
                }
            });
        },
        parseData: function(res){
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message || "",
                "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                "data": res.data ? res.data.items : []
            };
        }
    });

    hideNoPermission();

    $('#btnAddPayout').on('click', function(){
        var html = '<div class="payout-form"><form class="layui-form" lay-filter="payoutForm">'
            + '<div class="layui-form-item"><label class="layui-form-label">账户类型</label><div class="layui-input-block">'
            + '<select name="type" lay-filter="payoutType" lay-ignore>'
            + '<option value="1">银行卡</option><option value="2">微信</option><option value="3">支付宝</option>'
            + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">收款人</label><div class="layui-input-block">'
            + '<input type="text" name="account_name" lay-verify="required" placeholder="请填写收款人姓名/账户名" class="layui-input"></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">收款账号</label><div class="layui-input-block">'
            + '<input type="text" name="account_no" lay-verify="required" placeholder="银行卡号/微信号/支付宝账号" class="layui-input"></div></div>'
            + '<div class="layui-form-item" id="bankNameItem"><label class="layui-form-label">开户银行</label><div class="layui-input-block">'
            + '<input type="text" name="bank_name" placeholder="请填写开户银行" class="layui-input"></div></div>'
            + '<div class="layui-form-item"><div class="layui-input-block" style="text-align:right;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="payoutCancel">取消</button>'
            + '<button class="layui-btn layui-btn-normal" lay-submit lay-filter="payoutSave">保存</button>'
            + '</div></div></form></div>';

        currentPayoutIndex = layer.open({
            type: 1,
            title: '添加收款账户',
            area: ['460px', '430px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: html
        });
    });

    $(document).on('click', '#payoutCancel', function(){
        layer.close(currentPayoutIndex);
    });

    $(document).on('change', '.payout-form select[name=type]', function(){
        if ($(this).val() === '1') {
            $('#bankNameItem').show();
        } else {
            $('#bankNameItem').hide();
            $('input[name=bank_name]').val('');
        }
    });

    form.on('submit(payoutSave)', function(data){
        var btn = $(data.elem);
        if (btn.hasClass('layui-btn-disabled')) {
            return false;
        }
        btn.addClass('layui-btn-disabled').attr('disabled', true);

        var payload = {
            user_id: userId,
            type: $('select[name=type]').val(),
            account_name: $.trim($('input[name=account_name]').val()),
            account_no: $.trim($('input[name=account_no]').val()),
            bank_name: $.trim($('input[name=bank_name]').val()) || ''
        };
        $.ajax({
            url: '/admin/finance/api/payout-accounts',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(res){
                if (res.code === 0) {
                    layer.close(currentPayoutIndex);
                    layer.msg('添加成功', { icon: 1, time: 1200 });
                    table.reload('payout-table');
                } else {
                    layer.msg(res.message || '添加失败', { icon: 2, time: 1500 });
                }
            },
            error: showAjaxError,
            complete: function(){
                btn.removeClass('layui-btn-disabled').removeAttr('disabled');
            }
        });
        return false;
    });

    table.on('tool(payout-table)', function(obj){
        if (obj.event === 'del') {
            layer.confirm('确认删除该收款账户？', { icon: 3, title: '删除确认' }, function(index){
                layer.close(index);
                $.ajax({
                    url: '/admin/finance/api/payout-accounts/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res){
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1200 });
                            table.reload('payout-table');
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: showAjaxError
                });
            });
        }
    });
});
</script>
</body>
</html>
