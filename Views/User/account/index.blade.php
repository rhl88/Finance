<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的资金</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">我的资金</div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15" id="balance-cards"></div>
            <div style="text-align:center;margin-top:20px;">
                <button class="layui-btn" id="btnTransactions"><i class="fa fa-list"></i> 查看流水</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function(){
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function(){
                    var redirect = encodeURIComponent(window.location.pathname + window.location.search);
                    window.location.href = '/user/login?redirect=' + redirect;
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

    $.get('/api/user/finance/accounts', function(res){
        if(res.code === 0 && res.data && res.data.balances){
            var items = res.data.balances;
            var html = '';
            $.each(items, function(i, item){
                html += '<div class="layui-col-md3">';
                html += '<div class="layui-card">';
                html += '<div class="layui-card-body" style="text-align:center;padding:25px 10px;">';
                html += '<i class="fa fa-money" style="font-size:30px;color:#1e9fff;"></i>';
                html += '<p style="font-size:24px;margin:10px 0 5px;">' + (item.symbol || '') + parseFloat(item.balance || 0).toFixed(item.precision || 2) + '</p>';
                html += '<span style="color:#999;">' + item.type_name + '</span>';
                html += '</div>';
                html += '</div>';
                html += '</div>';
            });
            if(items.length === 0){
                html = '<div class="layui-col-md12" style="text-align:center;color:#999;padding:30px;">暂无资金账户</div>';
            }
            $('#balance-cards').html(html);
        }
    }).fail(showAjaxError);

    $('#btnTransactions').on('click', function(){
        parent.PearAdmin.changePage({
            id: 'finance-transactions',
            title: '资金流水',
            url: '/user/finance/transactions',
            type: '_iframe',
            close: true
        });
    });
});
</script>
</body>
</html>
