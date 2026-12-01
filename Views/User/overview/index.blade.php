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
    .account-form { padding: 20px 20px 0 0; }
    .account-form .layui-form-label { white-space: nowrap; }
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

    <div class="layui-card" id="accountCard" style="display:none;">
        <div class="layui-card-header">账户管理</div>
        <div class="layui-card-body">
            <div style="margin-bottom:10px;">
                <button class="layui-btn layui-btn-sm layui-btn-normal" id="btnAddAccount">
                    <i class="fa fa-plus"></i> 增加账户
                </button>
                <button class="layui-btn layui-btn-sm" id="btnWithdraw">
                    <i class="fa fa-money"></i> 资金提现
                </button>
                <span style="color:#999;font-size:12px;margin-left:8px;">提现到已绑定的银行卡 / 微信 / 支付宝账户</span>
            </div>

            <script type="text/html" id="user-account-bar">
                <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
                <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
            </script>

            <table id="user-account-table" lay-filter="user-account-table"></table>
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
                    window.location.href = '/user/login?redirect=' + redirect;
                });
            }
        }
    });

    // 统一错误提示：解析后端 message，401 交给全局 statusCode 处理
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

    var balanceList = [];
    var payoutAccounts = [];
    var withdrawEnabled = false;
    var currentAccountIndex = null;
    var currentWithdrawIndex = null;
    var accountTableRendered = false;
    var editingAccountId = 0;

    // 余额统计卡片
    function loadBalances() {
        $.get('/api/user/finance/accounts', function(res){
            if(res.code !== 0 || !res.data){
                return;
            }
            var list = res.data.balances || [];
            balanceList = list;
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
        }).fail(showAjaxError);
    }

    // 功能开关：开启提现后才显示账户管理
    function loadSetting() {
        $.get('/api/user/finance/settings', function(res){
            if (res.code !== 0 || !res.data) {
                return;
            }
            withdrawEnabled = !!res.data.withdraw_enabled;
            if (withdrawEnabled) {
                $('#accountCard').show();
                renderAccountTable();
            } else {
                $('#accountCard').hide();
            }
        }).fail(showAjaxError);
    }

    function renderAccountTable() {
        if (!accountTableRendered) {
            table.render({
                elem: '#user-account-table',
                url: '/api/user/finance/payout-accounts',
                page: false,
                request: { pageName: 'page', limitName: 'per_page' },
                cols: [[
                    { title: '账户类型', field: 'type_name', align: 'center', width: 100 },
                    { title: '收款人', field: 'account_name', align: 'center', width: 120 },
                    { title: '收款账号', field: 'account_no_masked', align: 'center', minWidth: 200 },
                    { title: '开户银行', field: 'bank_name', align: 'center', width: 140 },
                    { title: '添加时间', field: 'create_time', align: 'center', width: 170 },
                    { title: '操作', toolbar: '#user-account-bar', align: 'center', width: 110, fixed: 'right' }
                ]],
                skin: false,
                defaultToolbar: [],
                parseData: function(res){
                    payoutAccounts = (res.code === 0 && res.data) ? (res.data.items || []) : [];
                    return {
                        "code": res.code === 0 ? 0 : 1,
                        "msg": res.message || "",
                        "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                        "data": payoutAccounts
                    };
                }
            });
            accountTableRendered = true;
        } else {
            table.reload('user-account-table');
        }
    }

    // 账户表单（新增 / 编辑共用）
    function buildAccountForm(data) {
        data = data || {};
        var type = parseInt(data.type || 1, 10);
        var options = [
            { value: 1, label: '银行卡' },
            { value: 2, label: '微信' },
            { value: 3, label: '支付宝' }
        ];
        var typeOptions = '';
        $.each(options, function(i, item){
            typeOptions += '<option value="' + item.value + '"' + (type === item.value ? ' selected' : '') + '>' + item.label + '</option>';
        });

        return '<div class="account-form"><form class="layui-form" lay-filter="accountForm">'
            + '<div class="layui-form-item"><label class="layui-form-label">账户类型</label><div class="layui-input-block">'
            + '<select name="type" lay-filter="accountType">' + typeOptions + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">收款人</label><div class="layui-input-block">'
            + '<input type="text" name="account_name" value="' + escapeHtml(data.account_name || '') + '" lay-verify="required" placeholder="请填写收款人姓名/账户名" class="layui-input"></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">收款账号</label><div class="layui-input-block">'
            + '<input type="text" name="account_no" value="' + escapeHtml(data.account_no || '') + '" lay-verify="required" placeholder="银行卡号/微信号/支付宝账号" class="layui-input"></div></div>'
            + '<div class="layui-form-item"' + (type === 1 ? '' : ' style="display:none;"') + ' id="accountBankItem"><label class="layui-form-label">开户银行</label><div class="layui-input-block">'
            + '<input type="text" name="bank_name" value="' + escapeHtml(data.bank_name || '') + '" placeholder="请填写开户银行" class="layui-input"></div></div>'
            + '<div class="layui-form-item"><div class="layui-input-block" style="text-align:right;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="accountCancel">取消</button>'
            + '<button class="layui-btn layui-btn-normal" lay-submit lay-filter="accountSave">保存</button>'
            + '</div></div></form></div>';
    }

    function escapeHtml(value) {
        return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function openAccountForm(data) {
        editingAccountId = data && data.id ? parseInt(data.id, 10) : 0;

        currentAccountIndex = layer.open({
            type: 1,
            title: editingAccountId ? '编辑收款账户' : '增加收款账户',
            area: ['460px', '430px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: buildAccountForm(data),
            success: function(){
                // 弹窗动态插入后渲染 layui 下拉
                form.render('select', 'accountForm');
            }
        });
    }

    // 增加账户
    $('#btnAddAccount').on('click', function(){
        if (!withdrawEnabled) {
            layer.msg('提现功能未开启', { icon: 2 });
            return;
        }
        openAccountForm(null);
    });

    $(document).on('click', '#accountCancel', function(){
        layer.close(currentAccountIndex);
    });

    // layui 下拉联动开户银行显示
    form.on('select(accountType)', function(data){
        if (data.value === '1') {
            $('#accountBankItem').show();
        } else {
            $('#accountBankItem').hide();
            $('input[name=bank_name]').val('');
        }
    });

    form.on('submit(accountSave)', function(data){
        var btn = $(data.elem);
        if (btn.hasClass('layui-btn-disabled')) {
            return false;
        }
        btn.addClass('layui-btn-disabled').attr('disabled', true);

        var payload = {
            type: $('select[name=type]').val(),
            account_name: $.trim($('input[name=account_name]').val()),
            account_no: $.trim($('input[name=account_no]').val()),
            bank_name: $.trim($('input[name=bank_name]').val()) || ''
        };

        $.ajax({
            url: editingAccountId ? '/api/user/finance/payout-accounts/' + editingAccountId : '/api/user/finance/payout-accounts',
            type: editingAccountId ? 'PUT' : 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(res){
                if (res.code === 0) {
                    layer.close(currentAccountIndex);
                    layer.msg(editingAccountId ? '保存成功' : '添加成功', { icon: 1, time: 1200 });
                    table.reload('user-account-table');
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: showAjaxError,
            complete: function(){
                btn.removeClass('layui-btn-disabled').removeAttr('disabled');
            }
        });
        return false;
    });

    // 资金提现
    $('#btnWithdraw').on('click', function(){
        if (!withdrawEnabled) {
            layer.msg('提现功能未开启', { icon: 2 });
            return;
        }

        if (payoutAccounts.length === 0) {
            layer.msg('请先增加收款账户', { icon: 2 });
            return;
        }

        if (balanceList.length === 0) {
            layer.msg('暂无可提现的资金类型', { icon: 2 });
            return;
        }

        var typeOptions = '';
        $.each(balanceList, function(i, item){
            var precision = parseInt(item.precision, 10);
            if (isNaN(precision) || precision < 0) {
                precision = 2;
            }
            typeOptions += '<option value="' + item.type_id + '" data-balance="' + parseFloat(item.balance || 0).toFixed(precision) + '">'
                + item.type_name + '（可用 ' + parseFloat(item.balance || 0).toFixed(precision) + (item.symbol || '') + '）</option>';
        });

        var accountOptions = '';
        $.each(payoutAccounts, function(i, item){
            if (item.status == 1) {
                accountOptions += '<option value="' + item.id + '">' + item.type_name + ' ' + item.account_name + ' ' + item.account_no_masked + '</option>';
            }
        });

        var html = '<div class="account-form"><form class="layui-form" lay-filter="withdrawForm">'
            + '<div class="layui-form-item"><label class="layui-form-label">资金类型</label><div class="layui-input-block">'
            + '<select name="currency_type_id" lay-filter="withdrawType" lay-verify="required">'
            + '<option value="">请选择资金类型</option>' + typeOptions + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">到账账户</label><div class="layui-input-block">'
            + '<select name="payout_account_id" lay-filter="withdrawAccount" lay-verify="required">'
            + '<option value="">请选择收款账户</option>' + accountOptions + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">提现金额</label><div class="layui-input-block">'
            + '<input type="number" name="amount" step="0.01" min="0.01" lay-verify="required" placeholder="请输入提现金额" class="layui-input">'
            + '<div class="layui-form-mid layui-word-aux" id="withdrawBalanceTip"></div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">备注</label><div class="layui-input-block">'
            + '<textarea name="remark" maxlength="200" placeholder="选填" class="layui-textarea"></textarea></div></div>'
            + '<div class="layui-form-item"><div class="layui-input-block" style="text-align:right;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="withdrawCancel">取消</button>'
            + '<button class="layui-btn" lay-submit lay-filter="withdrawSave">提交提现</button>'
            + '</div></div></form></div>';

        currentWithdrawIndex = layer.open({
            type: 1,
            title: '资金提现',
            area: ['480px', '470px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: html,
            success: function(){
                // 弹窗动态插入后渲染 layui 下拉
                form.render('select', 'withdrawForm');
            }
        });
    });

    $(document).on('click', '#withdrawCancel', function(){
        layer.close(currentWithdrawIndex);
    });

    // 按资金类型 ID 从余额列表取对应项
    function findBalanceItem(typeId) {
        var result = null;
        $.each(balanceList, function(i, item){
            if (String(item.type_id) === String(typeId)) {
                result = item;
                return false;
            }
        });
        return result;
    }

    // layui 下拉联动可用余额提示
    form.on('select(withdrawType)', function(data){
        var item = findBalanceItem(data.value);
        if (item) {
            var precision = parseInt(item.precision, 10);
            if (isNaN(precision) || precision < 0) {
                precision = 2;
            }
            var text = parseFloat(item.balance || 0).toFixed(precision);
            $('#withdrawBalanceTip').html('当前可用余额：<b style="color:#1e9fff;">' + text + (item.symbol || '') + '</b>，申请提交后立即扣减');
        } else {
            $('#withdrawBalanceTip').html('');
        }
    });

    form.on('submit(withdrawSave)', function(data){
        var btn = $(data.elem);
        if (btn.hasClass('layui-btn-disabled')) {
            return false;
        }

        var amount = parseFloat($('input[name=amount]').val() || 0);
        if (!amount || amount <= 0) {
            layer.msg('请输入正确的提现金额', { icon: 2 });
            return false;
        }

        var currencyTypeId = $('select[name=currency_type_id]').val();
        var payoutAccountId = $('select[name=payout_account_id]').val();
        if (!currencyTypeId) {
            layer.msg('请选择资金类型', { icon: 2 });
            return false;
        }
        if (!payoutAccountId) {
            layer.msg('请选择收款账户', { icon: 2 });
            return false;
        }

        var item = findBalanceItem(currencyTypeId);
        var balance = item ? parseFloat(item.balance || 0) : 0;
        if (amount > balance) {
            layer.msg('提现金额不能大于可用余额', { icon: 2 });
            return false;
        }

        btn.addClass('layui-btn-disabled').attr('disabled', true);
        var loading = layer.load();
        $.ajax({
            url: '/api/user/finance/withdrawals',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({
                currency_type_id: currencyTypeId,
                payout_account_id: payoutAccountId,
                amount: amount,
                remark: $.trim($('textarea[name=remark]').val() || '')
            }),
            success: function(res){
                layer.close(loading);
                if (res.code === 0) {
                    layer.close(currentWithdrawIndex);
                    layer.msg('提现申请已提交，等待审核', { icon: 1, time: 1800 }, function(){
                        loadBalances();
                    });
                } else {
                    layer.msg(res.message || '提交失败', { icon: 2, time: 2000 });
                }
            },
            error: function(xhr){
                layer.close(loading);
                showAjaxError(xhr);
            },
            complete: function(){
                btn.removeClass('layui-btn-disabled').removeAttr('disabled');
            }
        });
        return false;
    });

    // 行内操作：编辑 / 删除
    table.on('tool(user-account-table)', function(obj){
        if (obj.event === 'edit') {
            if (!withdrawEnabled) {
                layer.msg('提现功能未开启', { icon: 2 });
                return;
            }
            openAccountForm(obj.data);
            return;
        }

        if (obj.event === 'del') {
            layer.confirm('确认删除该收款账户？', { icon: 3, title: '删除确认' }, function(index){
                layer.close(index);
                $.ajax({
                    url: '/api/user/finance/payout-accounts/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res){
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1200 });
                            table.reload('user-account-table');
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: showAjaxError
                });
            });
        }
    });

    loadBalances();
    loadSetting();
});
</script>
</body>
</html>
