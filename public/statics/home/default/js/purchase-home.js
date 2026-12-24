$(function() {
    // 初始化Layui模块
    layui.use(['layer', 'form', 'upload', 'laydate'], function() {
        var layer = layui.layer,
            form = layui.form,
            upload = layui.upload,
            laydate = layui.laydate;

        // 初始化日期选择器
        laydate.render({
            elem: '.date-picker input',
            format: 'yyyy-MM-dd',
            min: 0
        });

        // 数量加减按钮
        $(document).on('click', '.quantity-btn', function() {
            var $input = $(this).siblings('input');
            var currentVal = parseFloat($input.val()) || 0;

            if ($(this).hasClass('minus-num')) {
                if (currentVal > 1) {
                    $input.val(currentVal - 1);
                }
            } else if ($(this).hasClass('plus-num')) {
                $input.val(currentVal + 1);
            } else if ($(this).hasClass('minus-price')) {
                var step = currentVal >= 100 ? 10 : (currentVal >= 10 ? 5 : 1);
                $input.val((currentVal - step).toFixed(2));
            } else if ($(this).hasClass('plus-price')) {
                var step = currentVal >= 100 ? 10 : (currentVal >= 10 ? 5 : 1);
                $input.val((currentVal + step).toFixed(2));
            }

            calculateRowAmount($input.closest('tr'));
            calculateTotalAmount();
            return false;
        });

        // 输入框变化时计算金额
        $(document).on('change', '.quantity-control input', function() {
            calculateRowAmount($(this).closest('tr'));
            calculateTotalAmount();
        });

        // 计算行金额
        function calculateRowAmount($row) {
            var quantity = parseFloat($row.find('.quantity-control input').val()) || 0;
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

            $('.total-amount').text(total.toFixed(2)+' 元');
            $('.amount-in-words').text('大写: ' + convertCurrency(total));
        }

        // 金额转中文大写
        function convertCurrency(money) {
            // 实现金额转中文大写的逻辑
            // 这里是一个简化版的实现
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

            return result;
        }

        // 初始化计算
        $('.product-row').each(function() {
            calculateRowAmount($(this));
        });
        calculateTotalAmount();

        // 文件上传
        upload.render({
            elem: '.upload-area',
            url: '/index/Upload/file',
            accept: 'file',
            multiple: true,
            auto: false,
            size:1024*1024*10,
            bindAction: '#upload-btn',
            choose: function(obj) {
                var files = obj.pushFile();
                var $fileList = $('.file-list');
                $fileList.empty();

                $.each(files, function(i, file) {

                    var fileItem = $('<div class="file-item" id="p'+i+'">' +
                        '<i class="file-icon">' + getFileIcon(file.name) + '</i>' +
                        '<span class="file-name">' + file.name + '</span>' +
                        '<span class="file-size">' + formatFileSize(file.size) + '</span>' +
                        '<button class="file-action">×</button>' +
                        '</div>');

                    $fileList.append(fileItem);
                });
            },
            done: function(res, index, upload) {

                if (res.code === 0) {
                    layer.msg('上传成功');
                    // 可以将返回的文件信息保存到隐藏域中，提交表单时一起提交


                        // 更新对应文件的隐藏域，添加服务器返回的文件路径等信息
                      //  var $fileItem = $('.file-item').eq(0);

                    $fileItem =$("#p"+index);

                        $fileItem.append(
                            '<input type="hidden" class="file-data" name="attachments[' + index + '][name]" value="' + res.data.name + '">'+
                            '<input type="hidden" class="file-data" name="attachments[' + index + '][path]" value="' + res.data.url + '">'+
                           '<input type="hidden" class="file-data" name="attachments[' + index + '][size]" value="' + res.data.size + '">' +
                            '<input type="hidden" class="file-data" name="attachments[' + index + '][type]" value="' + res.data.type + '">'
                        );


                        // 添加上传成功标记
                        $fileItem.addClass('upload-success');

                        // 禁用删除按钮，防止误删已上传的文件
                        $fileItem.find('.file-action').addClass('layui-btn-disabled').removeClass('layui-btn-danger');

                } else {
                    layer.msg(res.msg || '上传失败');
                }
            },
            error: function() {
                layer.msg('上传失败');
            }
        });

        // 获取文件图标
        function getFileIcon(filename) {
            var ext = filename.split('.').pop().toLowerCase();
            var icons = {
                'pdf': '📄',
                'doc': '📝',
                'docx': '📝',
                'xls': '📊',
                'xlsx': '📊',
                'ppt': '📑',
                'pptx': '📑',
                'jpg': '🖼️',
                'jpeg': '🖼️',
                'png': '🖼️',
                'gif': '🖼️',
                'zip': '🗜️',
                'rar': '🗜️',
                'txt': '📋'
            };
            return icons[ext] || '📎';
        }

        // 格式化文件大小
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // 删除文件
        $(document).on('click', '.file-action', function() {
            $(this).closest('.file-item').remove();
            return false;
        });

        // 表单提交
        form.on('submit(submit)', function(data) {
            var formData = data.field;
            var products = [];

            $('.product-row').each(function() {
                var $row = $(this);
                products.push({
                    product_name: $row.find('.product-name-input').text(),
                    category_name: $row.find('td:eq(2)').text(),
                    unit: $row.find('td:eq(3)').text(),
                    quantity: $row.find('.quantity-control input').val(),
                    unit_price: $row.find('.price-input').val(),
                    remarks: $row.find('td:eq(7)').text()
                });
            });

            formData.products = products;
            formData.status = 1; // 提交状态

            $.ajax({
                url: '/index/quotation/save',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    if (res.code === 1) {
                        layer.msg('提交成功', {icon: 1}, function() {
                            window.location.href = '/index/quotation/view/id/' + res.data.id;
                        });
                    } else {
                        layer.msg(res.msg || '提交失败', {icon: 2});
                    }
                },
                error: function() {
                    layer.msg('网络错误，请稍后再试', {icon: 2});
                }
            });

            return false;
        });

        // 保存草稿
        $('.save-btn').on('click', function() {
            var formData = form.val('quotation-form');
            var products = [];

            $('.product-row').each(function() {
                var $row = $(this);
                products.push({
                    product_name: $row.find('.product-name-input').text(),
                    category_name: $row.find('td:eq(2)').text(),
                    unit: $row.find('td:eq(3)').text(),
                    quantity: $row.find('.quantity-control input').val(),
                    unit_price: $row.find('.price-input').val(),
                    remarks: $row.find('td:eq(7)').text()
                });
            });

            formData.products = products;
            formData.status = 0; // 草稿状态

            $.ajax({
                url: '/index/quotation/save',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    if (res.code === 1) {
                        layer.msg('保存成功', {icon: 1}, function() {
                            window.location.href = '/index/purchase/buyquotation.html?id=' + res.data.id+'&code='+res.data.code;

                        });
                    } else {
                        layer.msg(res.msg || '保存失败', {icon: 2});
                    }
                },
                error: function() {
                    layer.msg('网络错误，请稍后再试', {icon: 2});
                }
            });

            return false;
        });

        // 打印按钮
        $('.print-btn').on('click', function() {
            var quotationId = $(this).data('id') || '';
            window.open('/index/quotation/print/' + quotationId, '_blank');
        });
    });
});