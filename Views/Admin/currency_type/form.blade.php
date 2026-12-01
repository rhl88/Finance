<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>资金类型表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<style>
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }
    *, *::before, *::after {
        box-sizing: border-box;
    }
    .layui-form-label {
        padding: 9px 4px;
        width: unset;
    }
    .layui-input, .layui-textarea {
        width: 98%;
    }
    .layui-form {
        height: 100%;
    }
    .layui-form > .layui-row {
        height: calc(100vh - 52px);
        overflow-y: auto;
        padding: 15px;
        margin: 0;
    }
    .bottom {
        height: 52px;
        background: #fff;
        border-top: 1px solid #e6e6e6;
        text-align: right;
    }
    .bottom .button-container {
        display: inline-block;
    }
    .bottom .button-container button {
        margin-left: 10px;
    }
</style>
<body>
    <form class="layui-form" action="">
        <input type="hidden" id="id" name="id" value="">
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">名称</label>
                            <div class="layui-input-block">
                                <input type="text" id="name" name="name" lay-verify="required" lay-reqText="名称不能为空" placeholder="请输入类型名称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">编码</label>
                            <div class="layui-input-block">
                                <input type="text" id="code" name="code" lay-verify="required" lay-reqText="编码不能为空" placeholder="请输入类型编码" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">符号</label>
                            <div class="layui-input-block">
                                <input type="text" id="symbol" name="symbol" placeholder="请输入货币符号" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">精度</label>
                            <div class="layui-input-block">
                                <input type="number" id="precision" name="precision" value="2" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-block">
                                <input type="number" id="sort" name="sort" value="0" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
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
        layui.use(['form', 'layer', 'jquery'], function() {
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

            var editId = new URLSearchParams(window.location.search).get('id');
            var isEdit = !!editId;

            if (isEdit) {
                $('#code').attr('readonly', true).css('background', '#f2f2f2');
                $.ajax({
                    url: '/admin/finance/api/currency-types/' + editId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#name').val(d.name);
                            $('#code').val(d.code);
                            $('#symbol').val(d.symbol);
                            $('#precision').val(d.precision);
                            $('#sort').val(d.sort);
                            if (d.status == 1) {
                                $('#status').prop('checked', true);
                            } else {
                                $('#status').prop('checked', false);
                            }
                            form.render();
                        }
                    },
                    error: showAjaxError
                });
            }

            form.on('submit(save)', function(data) {
                var btn = $(data.elem);
                if (btn.hasClass('layui-btn-disabled')) {
                    return false;
                }
                btn.addClass('layui-btn-disabled').attr('disabled', true);

                var url = isEdit ? '/admin/finance/api/currency-types/' + editId : '/admin/finance/api/currency-types';
                var method = isEdit ? 'PUT' : 'POST';
                data.field.status = data.field.status ? 1 : 0;
                $.ajax({
                    url: url,
                    type: method,
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(data.field),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                if (parent.layui && parent.layui.table) {
                                    parent.layui.table.reload('currency-type-table');
                                }
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: showAjaxError,
                    complete: function() {
                        btn.removeClass('layui-btn-disabled').removeAttr('disabled');
                    }
                });
                return false;
            });
        });
    </script>
</body>
</html>
