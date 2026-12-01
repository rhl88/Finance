<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">功能控制</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="settingForm">
                <div class="layui-form-item">
                    <label class="layui-form-label" style="width:130px;">资金提现开关</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="withdraw_enabled" lay-skin="switch" lay-text="开启|关闭" lay-filter="withdraw-enabled">
                    </div>
                </div>
                <div class="layui-form-item" style="margin-bottom:0;">
                    <div class="layui-input-block">
                        <span style="color:#999;font-size:13px;line-height:2;">
                            开启后，用户端「我的财务」页面显示账户管理与提现入口，用户可绑定银行卡、微信、支付宝等收款账户并申请提现；关闭后该入口对用户隐藏，已提交的提现单仍可在「提现管理」中处理。
                        </span>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery'], function(){
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    function loadSetting() {
        $.get('/admin/finance/api/settings', function(res){
            if (res.code === 0 && res.data) {
                $('input[name=withdraw_enabled]').prop('checked', !!res.data.withdraw_enabled);
                form.render('checkbox');
            }
        });
    }

    form.on('switch(withdraw-enabled)', function(obj){
        var enabled = obj.elem.checked;
        $.ajax({
            url: '/admin/finance/api/settings',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ withdraw_enabled: enabled }),
            success: function(res){
                if (res.code === 0) {
                    layer.msg('资金提现已' + (enabled ? '开启' : '关闭'), { icon: 1, time: 1200 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                    obj.elem.checked = !enabled;
                    form.render('checkbox');
                }
            },
            error: function(){
                layer.msg('请求失败', { icon: 2, time: 1500 });
                obj.elem.checked = !enabled;
                form.render('checkbox');
            }
        });
    });

    loadSetting();
});
</script>
</body>
</html>
