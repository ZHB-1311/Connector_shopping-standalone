let param = {
    limit: 10,
    page: 1,
    type:type
};

$(function () {

    getList(1)

    // 立即结算
    $('#setBuy').click(function () {

        if (checkedGoods.length == 0) {
            notify.success('请先选择商品')
            return false;
        }

        $('#order_data').val(JSON.stringify(checkedGoods));
        $('#buy_goods').click();
    });
});

// 移除购物车中的物品
function remove(id) {
    layui.use('layer', function () {

        var layer = layui.layer;

        var index = layer.load(0, {shade: false});
        $.getJSON('/index/cart/remove', {id: id}, function (res) {
            layer.close(index);
            if (res.code == 0) {
                notify.success(res.msg)
                setTimeout(function () {
                    window.location.reload();
                }, 800)
            } else {
                notify.error(res.msg)
            }
        });
    });
}

function sub(obj) {
    let num = $(obj).parents('.count').find('.input-num').val();
    if (num == 0) {
        num = 0;
    } else {
        num -= 1;
    }

    let price = $(obj).parents('.row-content').find('.cart-check').attr('data-price')
    let nowId = $(obj).parents('.row-content').find('.cart-check').attr('data-id')
    $(obj).parents('.row-content').find('.cart-list-total').text('￥' + numberFormat(price * parseInt(num), 2));
    $(obj).parents('.count').find('.input-num').val(num);
    $(obj).parents('.row-content').find('.cart-check').attr('data-num', num)

    for (var i = 0; i < checkedGoods.length; i++) {
        if (checkedGoods[i].cart_id == nowId) {
            checkedGoods[i].num = num;
        }
    }
    var id = $(obj).attr('data-id');
    var type = $(obj).attr('data-type');
    var url = '/index/cart/num';
    var data = {'id':id,'type':type,'num':num}
    $.post(url,data,function (res){
        console.log(res);
        if(type == 1){
            location.reload()
        }
        showSettlement()
    })


}

function add(obj) {
    let num = $(obj).parents('.count').find('.input-num').val();
    num = parseInt(num) + 1;

    let price = $(obj).parents('.row-content').find('.cart-check').attr('data-price')
    let nowId = $(obj).parents('.row-content').find('.cart-check').attr('data-id')
    $(obj).parents('.row-content').find('.cart-list-total').text('￥' + numberFormat(price * parseInt(num), 2));
    $(obj).parents('.count').find('.input-num').val(num);
    $(obj).parents('.row-content').find('.cart-check').attr('data-num', num)

    for (var i = 0; i < checkedGoods.length; i++) {
        if (checkedGoods[i].cart_id == nowId) {
            checkedGoods[i].num = num;
        }
    }

    var id = $(obj).attr('data-id');
    var type = $(obj).attr('data-type');
    var url = '/index/cart/num';
    var data = {'id':id,'type':type,'num':num}
    $.post(url,data,function (res){
        console.log(res);
        if(type == 1){
            location.reload()
        }

        showSettlement()
    })
}

let checkedGoods = [];

function getList(page) {

    layui.use(['layer', 'laytpl', 'laypage'], function () {
        var layer = layui.layer;
        var laytpl = layui.laytpl;
        var laypage = layui.laypage;

        var index = layer.load(0, {shade: false});
        param.page = page;

        param.type = type;
        console.log(param)


        $.getJSON('/index/cart/detail', param, function (res) {
            layer.close(index);
            if (res.code === 0) {

                var getTpl = cartTpl.innerHTML
                    ,view = document.getElementById('cart-list');
                laytpl(getTpl).render(res.data, function(html){
                    view.innerHTML = html;
                });

                laypage.render({
                    elem: 'pages'
                    ,limit: param.limit
                    ,curr: res.data.current_page
                    ,count: res.data.total
                    , jump: function(obj, first) {
                        // 首次不执行
                        if (!first) {
                            getList(obj.curr)
                        }
                    }
                });

                $(".cart-check").each(function(index,env){

                    $(env).prop('checked',true);

                    var $checkbox = $(this);
                    let item = {
                        id: $checkbox.attr('data-goods'),
                        cart_id: $checkbox.attr('data-id'),
                        price: $checkbox.attr('data-price'),
                        num: $checkbox.attr('data-num'),
                        rule_id: $checkbox.attr('data-rule'),
                        pinname: $checkbox.attr('data-pin')
                    };


                    addCheckedGoods(item);
                    showSettlement();



                })
                // 加载后默认全选，同步全选控件状态
                updateCartAllState();
                // 监听选则
                $(":checkbox").on("change",function(){

                    if ($(this).hasClass('cart-all')) { return; }

                    var $checkbox = $(this);
                    let item = {
                        id: $checkbox.attr('data-goods'),
                        cart_id: $checkbox.attr('data-id'),
                        price: $checkbox.attr('data-price'),
                        num: $checkbox.attr('data-num'),
                        rule_id: $checkbox.attr('data-rule')
                    };

                    if ($checkbox.prop("checked")) {
                        addCheckedGoods(item);
                    } else {
                        delCheckedGoods(item);
                    }

                    showSettlement();
                    updateCartAllState();
                });

                // 全选 / 取消全选
                $('.cart-all').on('change', function () {
                    var checked = $(this).prop('checked');
                    $('.cart-check').each(function () {
                        $(this).prop('checked', checked);
                    });
                    updateCartAllState();
                });

                // 监听数量
                $('.input-num').change(function () {
                    if ($(this).val() == '' || $(this).val() < 0) {
                        $(this).val(0);
                    }

                    $(this).parents('.row-content').find('.cart-check').attr('data-num', $(this).val())
                    let price = $(this).parents('.row-content').find('.cart-check').attr('data-price')
                    $(this).parents('.row-content').find('.cart-list-total').text('￥' + numberFormat(price * parseInt($(this).val()), 2));

                    if ($(this).parents('.row-content').find('.cart-check').prop("checked")) {
                        let $this = $(this).parents('.row-content').find('.cart-check');
                        let id = $this.attr('data-id')

                        for (var i = 0; i < checkedGoods.length; i++) {

                            if (checkedGoods[i].cart_id == id) {
                                checkedGoods[i].num = $(this).val();
                            }
                        }


                        var type = $(this).attr('data-type');
                        var url = '/index/cart/num';
                        var data = {'id':id,'type':type,'num':$(this).val()}
                        $.post(url,data,function (res){
                            if(type == 1){
                                location.reload()
                            }
                            showSettlement()
                        })
                    }
                });

                $('.input66').change(function () {

                    if ($(this).val() == '' || $(this).val() < 0) {
                        $(this).val(0);
                    }


                    $(this).parents('.row-content').find('.cart-check').attr('data-price', $(this).val())
                    let num = $(this).parents('.row-content').find('.cart-check').attr('data-num')

                    $(this).parents('.row-content').find('.cart-list-total').text('￥' + numberFormat(num * $(this).val() , 2));

                    if ($(this).parents('.row-content').find('.cart-check').prop("checked")) {
                        let $this = $(this).parents('.row-content').find('.cart-check');
                        let id = $this.attr('data-id')

                        for (var i = 0; i < checkedGoods.length; i++) {

                            if (checkedGoods[i].cart_id == id) {
                                checkedGoods[i].price = $(this).val();
                            }
                        }


                        var type = $(this).attr('data-type');
                        var url = '/index/cart/price';
                        var data = {'id':id,'type':type,'price':$(this).val()}
                        $.post(url,data,function (res){

                            showSettlement()
                        })
                    }
                });














            } else {
                notify.error(res.msg);
            }
        })
    })
}

// 增加订单
function addCheckedGoods(item) {

    checkedGoods.push(item);
}

// 删除选中的订单
function delCheckedGoods(item) {
    for (var i = 0; i < checkedGoods.length; i++) {
        if (checkedGoods[i].cart_id == item.cart_id) {
            checkedGoods.splice(i, 1);
            return false;
        }
    }
}

// 同步全选控件状态
function updateCartAllState() {
    var total = $('.cart-check').length;
    var checked = $('.cart-check:checked').length;
    var $all = $('#cartAll');
    if (total === 0) {
        $all.prop('checked', false).prop('indeterminate', false);
        return;
    }
    $all.prop('checked', checked === total);
    $all.prop('indeterminate', checked > 0 && checked < total);
}

// 结算
function showSettlement() {

    let totalNum = 0;
    let totalAmount = 0;

    for (var i = 0; i < checkedGoods.length; i++) {
        totalNum = totalNum + parseInt(checkedGoods[i].num);
        totalAmount = totalAmount + checkedGoods[i].price * parseInt(checkedGoods[i].num);
    }

    $('.total-number').text(totalNum);
    $('.total-amount').text('￥' + numberFormat(totalAmount, 2))

}

function setExcel(type) {
    // 获取表单数据
    const formData = getFormData();
    const { ctype } = formData;

    // 验证必填字段
    // if (!validateForm(type, formData)) {
    //     return false;
    // }

    // 构建并跳转URL
    const url = buildExcelUrl(type, ctype, formData);
    window.location.href = url;
}

/**
 * 获取表单数据
 */
function getFormData() {
    return {
        ctype: $('input[name="ctype"]:checked').val()||1,
        name: $("#name").val() || '',
        po: $("#po").val() || '',
        username: $("#username").val() || '',
        tel: $("#tel").val() || '',
        fax: $("#fax").val() || '',
        address: $("#address").val() || '',
        tax: $("#tax").val() || '',
        pay: $("#pay").val() || '',
        address1: $("#address1").val() || '',
        address2: $("#address2").val() || ''
    };
}

/**
 * 表单验证
 */
function validateForm(type, formData) {
    const { name, po, username, tel, address } = formData;

    if (type === 4) {
        const requiredFields = { name, po, username, tel, address };
        const missingFields = Object.keys(requiredFields).filter(key => !requiredFields[key]);

        if (missingFields.length > 0) {
            notify.success('所有内容均为必填项！');
            return false;
        }
    }
    return true;
}

/**
 * 构建Excel导出URL
 */
function buildExcelUrl(type, ctype, data) {
    const baseUrl = '/index/cart/excel';
    const typeParam = `/type/${type}/ctype/${ctype || ''}`;

    // 构建公共参数，过滤空值
    const commonParams = buildUrlParams({
        name: data.name,
        po: data.po,
        username: data.username,
        tel: data.tel
    });

    switch (type) {
        case 4:
            if (ctype == 1) {
                const additionalParams = buildUrlParams({
                    tax: data.tax,
                    pay: data.pay,
                    address: data.address,
                    address1: data.address1,
                    fax: data.fax,
                });
                return `${baseUrl}${typeParam}${commonParams}${additionalParams}`;
            } else {
                const additionalParams = buildUrlParams({
                    fax: data.fax,
                    address: data.address
                });
                return `${baseUrl}${typeParam}${commonParams}${additionalParams}`;
            }

        case 2:
            const additionalParams = buildUrlParams({
                tax: data.tax,
                pay: data.pay,
                address: data.address,
                address1: data.address1,
                address2: data.address2,
                fax: data.fax,

            });
            return `${baseUrl}${typeParam}${commonParams}${additionalParams}`;

        default:
            const defaultParams = buildUrlParams({
                fax: data.fax,
                address: data.address
            });
            return `${baseUrl}${typeParam}${commonParams}${defaultParams}`;
    }
}

/**
 * 构建URL参数字符串，自动过滤空值
 */
function buildUrlParams(params) {
    return Object.entries(params)
        .filter(([_, value]) => value !== undefined && value !== null && value !== '')
        .map(([key, value]) => `/${key}/${encodeURIComponent(value)}`)
        .join('');
}



// 获取选中的购物车ID
function getSelectedCartIds() {
    var selectedIds = [];
    $('.cart-check:checked').each(function() {
        selectedIds.push($(this).data('id'));
    });
    return selectedIds;
}

// 批量删除函数
function batchRemove(type) {
    var selectedIds = getSelectedCartIds();

    if (selectedIds.length === 0) {
        notify.error('请选择要删除的商品');
        return;
    }

    layui.use('layer', function () {
        var layer = layui.layer;

        // 确认对话框
        layer.confirm('确定要删除选中的 ' + selectedIds.length + ' 件商品吗？', {
            title: '确认删除',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);

            var loadIndex = layer.load(0, {shade: false});

            $.ajax({
                url: '/index/cart/batchRemove',
                type: 'POST',
                data: {
                    ids: selectedIds
                },
                success: function(res) {
                    layer.close(loadIndex);
                    if (res.code == 0) {
                        notify.success(res.msg);
                        setTimeout(function () {
                            window.location.reload();
                        }, 800);
                    } else {
                        notify.error(res.msg);
                    }
                },
                error: function() {
                    layer.close(loadIndex);
                    notify.error('删除失败，请重试');
                }
            });
        });
    });
}

$("#delall").click(function () {

    layer.confirm('确定清空报价/样品/采购单吗？', {
        title: '确认清空',
        btn: ['确定', '取消' ] //可以无限个按钮

    }, function(index, layero){
        layer.close(index);

        var loadIndex = layer.load(0, {shade: false});

        $.ajax({
            url: '/index/cart/batchRemove',
            type: 'POST',
            data: {
                ids: 'all'
            },
            success: function(res) {
                layer.close(loadIndex);
                if (res.code == 0) {
                    notify.success(res.msg);
                    setTimeout(function () {
                        window.location.reload();
                    }, 800);
                } else {
                    notify.error(res.msg);
                }
            },
            error: function() {
                layer.close(loadIndex);
                notify.error('删除失败，请重试');
            }
        });

    }, function(index){
        //按钮【按钮二】的回调
    });

})