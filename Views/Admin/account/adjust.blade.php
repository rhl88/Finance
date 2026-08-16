<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>资金调整</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label {
        padding: 9px 4px;
        width: unset;
    }
    .layui-input, .layui-textarea {
        width: 98%;
    }
</style>
<body>
    <form class="layui-form" action="">
        <input type="hidden" id="user_id" name="user_id" value="">
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">用户</label>
                            <div class="layui-input-block">
                                <input type="text" id="username_display" class="layui-input" readonly style="background:#f2f2f2;">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">资金类型</label>
                            <div class="layui-input-block">
                                <select id="currency_type_id" name="currency_type_id" lay-verify="required" lay-reqText="请选择资金类型">
                                    <option value="">请选择资金类型</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">变动金额</label>
                            <div class="layui-input-block">
                                <input type="number" id="amount" name="amount" step="0.01" lay-verify="required" lay-reqText="变动金额不能为空" placeholder="正数增加，负数扣减" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">描述</label>
                            <div class="layui-input-block">
                                <textarea id="description" name="description" placeholder="请输入调整原因" lay-verify="required" lay-reqText="描述不能为空" class="layui-textarea"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['form', 'jquery'], function() {
            var form = layui.form;
            var $ = layui.jquery;

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            var userId = new URLSearchParams(window.location.search).get('user_id');

            $.get('/admin/finance/api/currency-types/all', function(res) {
                if (res.code === 0 && res.data) {
                    var items = res.data || [];
                    var options = '<option value="">请选择资金类型</option>';
                    $.each(items, function(i, ct) {
                        options += '<option value="' + ct.id + '">' + ct.name + '(' + (ct.symbol || '') + ')</option>';
                    });
                    $('#currency_type_id').html(options);
                    form.render('select');
                }
            });

            if (userId) {
                $('#user_id').val(userId);
                $.get('/admin/finance/api/accounts?user_id=' + userId, function(res) {
                    if (res.code === 0 && res.data) {
                        var items = res.data.items || res.data || [];
                        if (items.length > 0) {
                            $('#username_display').val(items[0].username || items[0].nickname || '用户ID:' + userId);
                        } else {
                            $('#username_display').val('用户ID:' + userId);
                        }
                    }
                });
            }

            form.on('submit(save)', function(data) {
                $.ajax({
                    url: '/admin/finance/api/accounts/adjust',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(data.field),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('调整成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.layui.table.reload('account-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
                return false;
            });
        });
    </script>
</body>
</html>
