<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的财务</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .balance-line {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 8px;
    }
    .balance-chip {
        flex: 1;
        min-width: 140px;
        background: #f6f8fb;
        border-radius: 6px;
        padding: 14px 16px;
        text-align: center;
    }
    .balance-chip .chip-name {
        font-size: 13px;
        color: #888;
        margin-bottom: 6px;
    }
    .balance-chip .chip-value {
        font-size: 24px;
        font-weight: 700;
        color: #1e9fff;
    }
    .balance-chip .chip-unit {
        font-size: 12px;
        color: #aaa;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">我的财务</div>
        <div class="layui-card-body">
            <div class="balance-line" id="balanceLine"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery'], function(){
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 余额统计卡片
    function loadBalances() {
        $.get('/api/user/finance/accounts', function(res){
            if(res.code !== 0 || !res.data){
                return;
            }
            var list = res.data.balances || [];
            var html = '';
            $.each(list, function(i, item){
                var precision = parseInt(item.precision, 10);
                if (isNaN(precision) || precision < 0) {
                    precision = 2;
                }
                var amount = parseFloat(item.balance || 0).toFixed(precision);
                var unit = item.symbol || item.code || '';
                html += '<div class="balance-chip">';
                html += '<div class="chip-name">' + item.type_name + '</div>';
                html += '<div class="chip-value">' + amount + '</div>';
                html += '<div class="chip-unit">' + unit + '</div>';
                html += '</div>';
            });
            if (html === '') {
                html = '<div style="text-align:center;color:#999;padding:20px;width:100%">暂无财务数据</div>';
            }
            $('#balanceLine').html(html);
        });
    }

    loadBalances();
});
</script>
</body>
</html>
