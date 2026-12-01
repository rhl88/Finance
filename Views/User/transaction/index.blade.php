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

    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="transactionSearch">
                <div class="layui-inline">
                    <select name="currency_type_id" id="search_currency_type_id">
                        <option value="">全部资金类型</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="change_type">
                        <option value="">全部变动类型</option>
                        <option value="1">收入</option>
                        <option value="2">支出</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="fa fa-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                </div>
            </form>
            <table id="transaction-table" lay-filter="transaction-table"></table>
        </div>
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

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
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

    $.get('/api/user/finance/currency-types', function(res){
        if(res.code === 0 && res.data){
            var items = res.data || [];
            var options = '<option value="">全部资金类型</option>';
            $.each(items, function(i, ct){
                options += '<option value="' + ct.id + '">' + ct.name + '</option>';
            });
            $('#search_currency_type_id').html(options);
            form.render('select');
        }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '资金类型', field: 'currency_type_name', align: 'center', width: 100 },
        { title: '变动金额', field: 'amount', align: 'center', width: 120, templet: '#transaction-amount-tpl' },
        { title: '变动前余额', field: 'balance_before', align: 'center', width: 120 },
        { title: '变动后余额', field: 'balance_after', align: 'center', width: 120 },
        { title: '变动类型', field: 'change_type', align: 'center', width: 90, templet: '#transaction-change-type-tpl' },
        { title: '描述', field: 'description', align: 'center', minWidth: 160 },
        { title: '时间', field: 'create_time', align: 'center', width: 170 }
    ]];

    table.render({
        elem: '#transaction-table',
        url: '/api/user/finance/transactions',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(search)', function(data){
        table.reload('transaction-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(transaction-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('transaction-table');
        }
    });

    loadBalances();
});
</script>
</body>
</html>
