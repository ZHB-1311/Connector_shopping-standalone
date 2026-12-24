getBalanceList(0)


function getBalanceList(type) {

    layui.use('table', function() {
        var table = layui.table;

        table.render({
            url: '/index/integral/integralindex',
            where: {
                type: type
            },
            parseData: function(res) {
                return {
                    "code": res.code,
                    "msg": res.msg,
                    "count": res.data.total,
                    "data": res.data.data
                };
            },
            elem: '#tableData',
            cols: [[
                {field: 'remark', title: '事项'},
                {field: 'create_time', title: '时间'},
                {field: 'integral', title: '变动积分'},
            ]],
            page: {
                limits: [10, 20, 30],
                limit: 10,
                count: 90
            },
            pagebar: '#table-page-bar'
        });
    });
}

function search() {
    getBalanceList($('#type').val())
}



$(function () {

    // 获取用户订单
    getOrderList();

    $('.search_btn').click(function () {
        nowPage = 1;
        getOrderList();
    });



})

let param = {
    status: -1,
    limit: 5,
    keywords: ""
};
let nowPage = 1;

function orderStatus(obj) {
    $(obj).parent('li').addClass('active').siblings('li').removeClass('active')
    param.status = $(obj).attr('data-status');
    nowPage = 1;
    getOrderList();
}

function getOrderList() {
    layui.use(['layer', 'laytpl', 'laypage'], function () {
        var layer = layui.layer;
        var laytpl = layui.laytpl;
        var laypage = layui.laypage;

        var index = layer.load(0, {shade: false});

        param.keywords = $('#search-order').val();
        param.page = nowPage;
        $.getJSON('/index/user/integralOrder', param, function (res) {
            layer.close(index);
            if (res.code === 0) {

                if (res.data.total == 0) {
                    var getTpl = orderEmpty.innerHTML
                        , view = document.getElementById('user_order_list');
                    laytpl(getTpl).render(res.data, function (html) {
                        view.innerHTML = html;
                    });
                    $('#pages').html('');
                } else {
                    var getTpl = orderList.innerHTML
                        , view = document.getElementById('user_order_list');
                    laytpl(getTpl).render(res.data, function (html) {
                        view.innerHTML = html;
                    });

                    if (res.data.total > param.limit) {
                        laypage.render({
                            elem: 'pages'
                            , limit: param.limit
                            , curr: res.data.current_page
                            , count: res.data.total
                            , jump: function (obj, first) {
                                // 首次不执行
                                if (!first) {
                                    nowPage = obj.curr
                                    getOrderList()
                                }
                            }
                        });
                    } else {
                        $('#pages').html('');
                    }
                }

            } else {
                notify.error(res.msg);
            }
        })
    })
}

// 商品退货退款
function refund(id) {
    window.location.href = '/index/refund/2/' + id;
}

// 评价
function comment(id, detailId) {
    window.location.href = '/index/appraise/' + id + '/' + detailId
}

// 取消订单
function cancel(id) {
    layui.use('layer', function () {
        var layer = layui.layer;

        let layIndex = layer.confirm('确定取消该订单吗？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            layer.close(layIndex);
            $.getJSON('/index/userOrder/cancel', {id: id}, function (res) {
                if (res.code == 0) {
                    notify.success(res.msg);
                    setTimeout(function () {
                        getOrderList();
                    }, 1000)
                } else {
                    notify.error(res.msg);
                }
            });
        }, function() {

        });
    })
}



// 订单退款
function goRefund(obj) {
    let order = JSON.parse($(obj).attr('data-order'))

    let orderDetailId = []
    let orderId = 0
    let orderNumData = []

    if (order.detail) {

        order.detail.forEach(item => {
            orderDetailId.push(item.id)
            orderId = item.order_id
            orderNumData.push({
                order_detail_id: item.id, num: item.cart_num
            });
        })
    } else {
        orderDetailId = [order.id]
        orderId = order.order_id
        orderNumData.push({
            order_detail_id: order.id, num: order.cart_num
        })
    }

    postForm('/index/userOrder/refund', {
        order_detail_id: orderDetailId.join(','),
        order_id: orderId,
        order_num_data: JSON.stringify(orderNumData)
    });
}

// 订单收货
function received(id) {
    layui.use('layer', function () {
        var layer = layui.layer;

        let layIndex = layer.confirm('确定收货吗？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            layer.close(layIndex);
            $.getJSON('/index/user/integralReceived', {id: id}, function (res) {
                if (res.code == 0) {
                    notify.success('操作成功');
                    setTimeout(function () {
                        getOrderList();
                    }, 1000)
                } else {
                    notify.error(res.msg);
                }
            });
        }, function() {

        });
    })
}

// 物流信息
function express(id) {
    window.location.href = '/index/express/' + id;
}

// 删除订单
function delOrder(id) {

    layui.use('layer', function () {

        var layer = layui.layer;

        layer.confirm('您确定要关闭该订单吗？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            var index = layer.load(0, {shade: false});
            $.post('/index/userOrder/close', {id: id}, function (res) {
                layer.close(index);
                if (res.code == 0) {
                    notify.success('操作成功');
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    notify.error(res.msg);
                }
            }, 'json')
        }, function() {

        });
    })
}

// 退款进度
function refundDetail(id) {
    window.location.href = '/index/refundDetail/' + id;
}

// 取消退款
function cancelRefund(id) {
    layui.use('layer', function () {
        var layer = layui.layer;

        let layIndex = layer.confirm('确定取消退款吗？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            layer.close(layIndex);
            $.getJSON('/index/userOrder/cancelRefund', {id: id}, function (res) {
                if (res.code == 0) {
                    notify.success('操作成功');
                    setTimeout(function () {
                        getOrderList();
                    }, 1000)
                } else {
                    notify.error(res.msg);
                }
            });
        }, function() {

        });
    })
}

function postForm(url, params1, paramName, params2) {
    var tempForm = document.createElement("form");
    tempForm.action = url;
    tempForm.method = "post";
    tempForm.style.display = "none"
    //创建input元素并设置提交的数据
    if (params1) {
        for (var x in params1) {
            var tempInput = document.createElement("input");
            tempInput.name = x;
            tempInput.value = params1[x];
            tempForm.appendChild(tempInput);
        }
    }
    if (params2 && params2 instanceof Array) {
        for (var y = 0; y < params2.length; y++) {
            for (var z in params2[y]) {
                var tempInput = document.createElement("input");
                tempInput.name = paramName + "[" + y + "]." + z;
                tempInput.value = params2[y][z];
                tempForm.appendChild(tempInput);
            }
        }
    }
    //创建提交按钮元素
    var tempInput = document.createElement("input");
    tempInput.type = "submit";
    tempForm.appendChild(tempInput);
    //创建完将所对应的表单删除
    document.body.appendChild(tempForm);
    tempForm.submit();
    document.body.removeChild(tempForm);
}
