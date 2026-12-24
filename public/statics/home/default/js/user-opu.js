layui.use(['form', 'laydate', 'upload', 'table'], function(){
    var form = layui.form;
    var laydate = layui.laydate;
    var upload = layui.upload;
    var table = layui.table;
    var $ = layui.jquery;

    // 日期范围选择
    laydate.render({
        elem: '#date-range',
        range: true
    });

    // 有效期选择
    laydate.render({
        elem: '#valid-until',
        min: 0
    });

    // 表单提交
    form.on('submit(search)', function(data){
        console.log(data.field);
        return false;
    });

    // 产品行计数器
    var productIndex = 2;

    // 添加产品行
    $('#add-product').on('click', function(){
        productIndex++;
        var newRow = `
            <tr class="product-row">
                <td>${productIndex}</td>
                <td>
                    <input type="text" name="products[${productIndex-1}][product_name]" lay-verify="required" placeholder="请输入产品名称" class="layui-input">
                </td>
                <td>
                    <input type="text" name="products[${productIndex-1}][category_name]" placeholder="请输入类目" class="layui-input">
                </td>
                <td>
                    <select name="products[${productIndex-1}][unit]" class="layui-input">
                        <option value="个">个</option>
                        <option value="台">台</option>
                        <option value="套">套</option>
                        <option value="箱">箱</option>
                        <option value="件">件</option>
                        <option value="千克">千克</option>
                    </select>
                </td>
                <td>
                    <div class="quantity-control">
                        <button type="button" class="layui-btn layui-btn-primary layui-btn-xs minus-num">-</button>
                        <input type="text" name="products[${productIndex-1}][quantity]" value="1" lay-verify="required|number" class="layui-input">
                        <button type="button" class="layui-btn layui-btn-primary layui-btn-xs plus-num">+</button>
                    </div>
                </td>
                <td>
                    <div class="quantity-control">
                        <button type="button" class="layui-btn layui-btn-primary layui-btn-xs minus-price">-</button>
                        <input type="text" name="products[${productIndex-1}][unit_price]" value="0.00" lay-verify="required|number" class="layui-input price-input">
                        <button type="button" class="layui-btn layui-btn-primary layui-btn-xs plus-price">+</button>
                    </div>
                </td>
                <td class="amount-cell">0.00</td>
                <td>
                    <input type="text" name="products[${productIndex-1}][remarks]" placeholder="备注" class="layui-input">
                </td>
                <td>
                    <button type="button" class="layui-btn layui-btn-danger layui-btn-xs delete-product">
                        <i class="layui-icon layui-icon-delete"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#product-table tbody').append(newRow);
        form.render();
    });

    // 删除产品行
    $(document).on('click', '.delete-product', function(){
        var $row = $(this).closest('tr');
        layer.confirm('确定要删除该产品吗？', function(index){
            $row.remove();
            // 重新计算总金额
            calculateTotalAmount();
            layer.close(index);
        });
    });

    // 数量加减
    $(document).on('click', '.minus-num', function(){
        var $input = $(this).siblings('input');
        var currentVal = parseInt($input.val()) || 0;
        if (currentVal > 1) {
            $input.val(currentVal - 1);
            calculateRowAmount($(this).closest('tr'));
            calculateTotalAmount();
        }
    });

    $(document).on('click', '.plus-num', function(){
        var $input = $(this).siblings('input');
        var currentVal = parseInt($input.val()) || 0;
        $input.val(currentVal + 1);
        calculateRowAmount($(this).closest('tr'));
        calculateTotalAmount();
    });

    // 单价加减
    $(document).on('click', '.minus-price', function(){
        var $input = $(this).siblings('input');
        var currentVal = parseFloat($input.val()) || 0;
        var step = currentVal >= 100 ? 10 : (currentVal >= 10 ? 5 : 1);
        $input.val((currentVal - step).toFixed(2));
        calculateRowAmount($(this).closest('tr'));
        calculateTotalAmount();
    });

    $(document).on('click', '.plus-price', function(){
        var $input = $(this).siblings('input');
        var currentVal = parseFloat($input.val()) || 0;
        var step = currentVal >= 100 ? 10 : (currentVal >= 10 ? 5 : 1);
        $input.val((currentVal + step).toFixed(2));
        calculateRowAmount($(this).closest('tr'));
        calculateTotalAmount();
    });

    // 输入变化时计算金额
    $(document).on('change', '.quantity-control input', function(){
        calculateRowAmount($(this).closest('tr'));
        calculateTotalAmount();
    });

    // 计算行金额
    function calculateRowAmount($row) {
        var quantity = parseInt($row.find('.quantity-control input').val()) || 0;
        var price = parseFloat($row.find('.price-input').val()) || 0;
        var amount = quantity * price;
        $row.find('.amount-cell').text(amount.toFixed(2));
    }

    // 计算总金额
    function calculateTotalAmount() {
        var total = 0;
        $('.product-row').each(function() {
            var amountText = $(this).find('.amount-cell').text();
            total += parseFloat(amountText) || 0;
        });

        $('#total-amount').text('¥' + total.toFixed(2));
        $('#amount-in-words').text('大写：' + convertCurrency(total));
    }

    // 金额转中文大写
    function convertCurrency(money) {
        // 简化版的金额转中文大写实现
        var cnNums = ["零", "壹", "贰", "叁", "肆", "伍", "陆", "柒", "捌", "玖"];
        var cnIntRadice = ["", "拾", "佰", "仟"];
        var cnIntUnits = ["", "万", "亿", "兆"];
        var cnDecUnits = ["角", "分", "毫", "厘"];
        var cnInteger = "整";
        var cnIntLast = "元";

        var result = "";
        var parts = (money + "").split(".");
        var intPart = parts[0];
        var decPart = parts.length > 1 ? parts[1].substr(0, 4) : '00';

        // 处理整数部分
        if (parseInt(intPart, 10) > 0) {
            var zeroCount = 0;
            var intLen = intPart.length;
            for (var i = 0; i < intLen; i++) {
                var n = intPart.substr(i, 1);
                var p = intLen - i - 1;
                var q = p / 4;
                var m = p % 4;
                if (n == "0") {
                    zeroCount++;
                } else {
                    if (zeroCount > 0) {
                        result += cnNums[0];
                    }
                    zeroCount = 0;
                    result += cnNums[parseInt(n)] + cnIntRadice[m];
                }
                if (m == 0 && zeroCount < 4) {
                    result += cnIntUnits[q];
                }
            }
            result += cnIntLast;
        }

        // 处理小数部分
        if (decPart != '00') {
            var decLen = decPart.length;
            for (var i = 0; i < decLen; i++) {
                var n = decPart.substr(i, 1);
                if (n != '0') {
                    result += cnNums[Number(n)] + cnDecUnits[i];
                }
            }
        } else {
            result += cnInteger;
        }

        return "人民币" + result;
    }

    // 初始化计算
    $('.product-row').each(function() {
        calculateRowAmount($(this));
    });
    calculateTotalAmount();

    // 文件上传
    upload.render({
        elem: '#upload-area',
        url: '/upload/',
        accept: 'file',
        multiple: true,
        auto: false,
        bindAction: '#upload-btn',
        choose: function(obj){
            var files = obj.pushFile();
            var $fileList = $('#file-list tbody');
            $fileList.empty();

            $.each(files, function(i, file){
                var tr = $(`
                    <tr>
                        <td>${file.name}</td>
                        <td>${(file.size/1024/1024).toFixed(2)}MB</td>
                        <td><span class="layui-badge">等待上传</span></td>
                        <td>
                            <a href="javascript:;" class="layui-btn layui-btn-xs layui-btn-danger delete-file">
                                <i class="layui-icon layui-icon-delete"></i> 删除
                            </a>
                        </td>
                    </tr>
                `);
                $fileList.append(tr);
            });
        },
        done: function(res, index, upload){
            if(res.code == 0){
                var $tr = $('#file-list tbody tr').eq(index);
                $tr.find('td').eq(2).html('<span class="layui-badge layui-bg-green">已上传</span>');
                $tr.find('.delete-file').removeClass('layui-btn-danger').addClass('layui-btn-disabled');
                layer.msg('上传成功');
            } else {
                layer.msg(res.msg || '上传失败');
            }
        },
        error: function(index, upload){
            var $tr = $('#file-list tbody tr').eq(index);
            $tr.find('td').eq(2).html('<span class="layui-badge layui-bg-red">上传失败</span>');
        }
    });

    // 删除文件
    $(document).on('click', '.delete-file:not(.layui-btn-disabled)', function(){
        var $tr = $(this).closest('tr');
        layer.confirm('确定要删除该文件吗？', function(index){
            $tr.remove();
            layer.close(index);
        });
    });

    // 打印功能
    $('#print-btn').on('click', function(){
        window.print();
    });

    // 表单提交
    form.on('submit(submit)', function(data){
        console.log(data.field);
        layer.msg('提交成功', {icon: 1});
        return false;
    });

    // 保存草稿
    $('#save-draft-btn').on('click', function(){
        layer.msg('已保存为草稿', {icon: 1});
    });

    // 取消按钮
    $('#cancel-btn').on('click', function(){
        layer.confirm('确定要取消编辑吗？所有未保存的更改将会丢失', function(index){
            window.location.href = 'quotation-list.html';
            layer.close(index);
        });
    });

    $(".deleted").click(function () {
        var id = $(this).attr('data-id');
        layer.confirm('是否删除该条信息？', {
            btn: ['确定', '取消']

        }, function(index, layero){
            $.post('/index/quotation/del',{'id':id},function (res) {
                window.location.reload();
            })
            
        }, function(index){
            //按钮【按钮二】的回调
        });
        
    })
});


$(function() {
    // 初始化消息详情为空状态
    initEmptyDetail();

    // 标签切换
    $('.message-tab').click(function() {
        var type = $(this).data('type');
        window.location.href = "/index/user/note/?type=" + type;
    });

    // 消息搜索
    $('#message-search').on('keyup', function(e) {
        if (e.keyCode === 13) {
            var keyword = $(this).val();
            searchMessages(keyword);
        }
    });

    // 消息项点击
    $(document).on('click', '.message-item', function() {
        var messageId = $(this).data('id');

        loadMessageDetail(messageId);

        // 标记为已读
        if ($(this).hasClass('unread')) {
            markAsRead(messageId, $(this));
        }
    });

    // 标记为已读按钮
    $(document).on('click', '.mark-as-read-btn', function() {
        var messageId = $(this).data('id');
        markAsRead(messageId, $('.message-item[data-id="'+messageId+'"]'));
    });

    // 删除消息按钮
    $(document).on('click', '.delete-message-btn', function() {
        var messageId = $(this).data('id');
        deleteMessage(messageId);
    });
});

// 初始化空详情状态
function initEmptyDetail() {
    $('#message-detail').html(`
        <div class="empty-message">
            <i class="fas fa-envelope-open-text empty-message-icon"></i>
            <div class="empty-message-text">请选择一条消息查看详情</div>
        </div>
    `);
}

// 加载消息详情
function loadMessageDetail(messageId) {
    $.ajax({
        url: "/index/message/detail",
        type: "GET",
        data: {id: messageId},
        dataType: "json",
        success: function(res) {
            if (res.code == 1) {
                var message = res.data;
                var detailHtml = `
                    <div class="message-detail-header">
                        <h1 class="message-detail-title">${message.title}</h1>
                        <div class="message-detail-meta">
                            <div class="message-detail-meta-item">
                                <i class="fas fa-user"></i>
                                <span>${message.sender_name || '系统管理员'}</span>
                            </div>
                            <div class="message-detail-meta-item">
                                <i class="fas fa-clock"></i>
                                <span>${message.created_at}</span>
                            </div>
                            <div class="message-detail-meta-item">
                                <i class="fas fa-tag"></i>
                                <span>${getMessageTypeText(message.message_type)}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="message-detail-content">
                        ${message.content}
                    </div>
                    
                    <div class="message-detail-footer">
                        <button class="message-action-btn delete-message-btn" data-id="${message.id}">
                            <i class="fas fa-trash"></i> 删除
                        </button>
                        ${message.is_read == 0 ? `
                        <button class="message-action-btn primary mark-as-read-btn" data-id="${message.id}">
                            <i class="fas fa-check"></i> 标记为已读
                        </button>
                        ` : ''}
                    </div>
                `;
                $('#message-detail').html(detailHtml);

                // 高亮当前选中的消息
                $('.message-item').removeClass('active');
                $(`.message-item[data-id="${messageId}"]`).addClass('active');
            } else {
                layer.msg(res.msg);
            }
        },
        error: function() {
            layer.msg('加载消息详情失败');
        }
    });
}

// 获取消息类型文本
function getMessageTypeText(type) {
    var map = {
        'system': '系统消息',
        'order': '订单消息',
        'security': '安全提醒'
    };
    return map[type] || '系统消息';
}

// 搜索消息
function searchMessages(keyword) {
    $.ajax({
        url: "/index/message/search",
        type: "GET",
        data: {keyword: keyword},
        dataType: "json",
        success: function(res) {
            if (res.code == 1) {
                var html = '';
                if (res.data.length > 0) {
                    res.data.forEach(function(item) {
                        html += `
                            <div class="message-item ${item.is_read == 0 ? 'unread' : ''}" data-id="${item.id}">
                                <div class="message-item-header">
                                    <span class="message-sender">${item.is_broadcast == 1 ? '系统管理员' : item.sender_name}</span>
                                    <span class="message-time">${item.created_at}</span>
                                </div>
                                <div class="message-title">${item.title}</div>
                                <div class="message-preview">${item.txt}</div>
                            </div>
                        `;
                    });
                } else {
                    html = '<div class="empty-message">没有找到相关消息</div>';
                }
                $('#message-list').html(html);
            } else {
                layer.msg(res.msg);
            }
        },
        error: function() {
            layer.msg('搜索失败');
        }
    });
}

// 标记为已读
function markAsRead(messageId, element) {
    $.ajax({
        url: "/index/message/markRead",
        type: "POST",
        data: {id: messageId},
        dataType: "json",
        success: function(res) {
            if (res.code == 1) {
                element.removeClass('unread');
                $('.mark-as-read-btn').remove();
                // 更新未读数量
                var unreadCount = parseInt($('.message-tab-badge').text());
                if (unreadCount > 0) {
                    $('.message-tab-badge').text(unreadCount - 1);
                }
            } else {
                layer.msg(res.msg);
            }
        },
        error: function() {
            layer.msg('操作失败');
        }
    });
}

// 删除消息
function deleteMessage(messageId) {
    layer.confirm('确定要删除这条消息吗？', {icon: 3, title:'提示'}, function(index){
        $.ajax({
            url: "/index/message/delete",
            type: "POST",
            data: {id: messageId},
            dataType: "json",
            success: function(res) {
                if (res.code == 1) {
                    layer.msg(res.msg, {icon: 1});
                    $(`.message-item[data-id="${messageId}"]`).remove();
                    initEmptyDetail();
                } else {
                    layer.msg(res.msg, {icon: 2});
                }
            },
            error: function() {
                layer.msg('删除失败', {icon: 2});
            }
        });
        layer.close(index);
    });
}


// 查看报价单


// 确认报价单
window.confirmQuotation = function(id) {
    layer.confirm('确定要确认这份报价单吗？', function(index){
        $.post('/index/quotation/confirm/id/' + id, function(res){
            if (res.code === 0) {
                layer.msg('报价单已确认', {icon: 1});
                setTimeout(function(){
                    location.reload();
                }, 1500);
            } else {
                layer.msg(res.msg, {icon: 2});
            }
        });
        layer.close(index);
    });
};

// 拒绝报价单
window.rejectQuotation = function(id) {
    layer.prompt({
        title: '请输入拒绝原因',
        formType: 2
    }, function(value, index){
        if (!value) {
            layer.msg('请填写拒绝原因', {icon: 2});
            return;
        }

        $.post('/index/quotation/reject/id/' + id, {reason: value}, function(res){
            if (res.code === 0) {
                layer.msg('报价单已拒绝', {icon: 1});
                setTimeout(function(){
                    location.reload();
                }, 1500);
            } else {
                layer.msg(res.msg, {icon: 2});
            }
        });
        layer.close(index);
    });
};

$(".btn-remove").click(function () {
    var id = $(this).attr('data-id');
    var data = {'id':id}
    var url ='/index/user/removecoll'

    $.post(url,data,function (res) {
        layui.use('layer', function() {
            var layer = layui.layer;

            layer.msg('取消成功！');
              setTimeout(function(){
                    location.reload();
                }, 1500);

        } )
    });

})