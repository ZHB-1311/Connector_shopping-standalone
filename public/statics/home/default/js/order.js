$(function () {

    $('.options-item').click(function () {
        $('.options-item').removeClass('pay_selected');
        $(this).removeClass('pay_selected').addClass('pay_selected')
        trailData.pay_way = $(this).attr('data-way')
    });

    $('.cell_card:eq(0)').attr("style", "margin-left:50px")

    // 添加新地址
    $('.add-desc').click(function () {

        layui.use('layer', function () {
            var layer = layui.layer;

            layer.open({
                type: 2,
                title: '添加我的地址',
                shade: 0.4,
                area: ['800px', '550px'],
                content: '/index/address/add'
            });
        });
    })

    getAddressList();
    let totalTimes = 200; // 轮询最高 200次
    let nowStep = 0;
    let orderLock = 0;

    // 下单（点击后先弹二次确认，确认后才创建订单）
    $('.submit-order').click(function () {
        var that = $(this);
        layer.confirm('请再次确认您要提交该订单？', {
            title: '订单确认',
            icon: 3,
            btn: ['确认下单', '取消']
        }, function (index) {
            layer.close(index);
            doCreateOrder(that);
        });
    });

    // 真正创建订单
    function doCreateOrder(that) {
        if (orderLock == 1) {
            return false;
        }
        orderLock = 1;

        $(that).text('正在创建订单...');
        $(that).attr('style', "background: #FFB800");
        $.post('/index/order/createOrder', {order_data: JSON.stringify(trailData)}, function (res) {

            if (trailData.pay_way == 'balance') {
                if (res.code == 0) {
                    layer.msg('支付成功')
                    setTimeout(() => {
                        window.location.href = '/index/user'
                    }, 1000)
                } else {
                    orderLock = 0
                    that.text('立即下单');
                    that.attr('style', "");
                    layer.msg(res.msg)
                }
                return ;
            }

            if (res.code == 0) {
                that.text('立即下单');
                that.attr('style', "background: #E9332D");
                orderLock = 0;

                let title = '';
                if (trailData.pay_way == 'wechat_pay') {
                    title = '微信';
                } else {
                    title = '支付宝';
                }

                $('.goods-title').text('订单号：' + res.data.out_trade_no);
                $('.pay-box .header span').text(title);
                $('.order-price').text('￥' + $('#goods-real-pay').text());

                // 生成二维码
                $('#qrcode').html('')
                new QRCode(document.getElementById("qrcode"), {
                    text: res.data.qr_code,
                    width: 250,
                    height: 250,
                    correctLevel : QRCode.CorrectLevel.H
                });

                layer.open({
                    title: '',
                    closeBtn: 1,
                    id: 1,
                    type: 1,
                    area: ['550px', '550px'],
                    content: $('#pay-box'),
                    end : function() {
                        clearInterval(timer)
                    }
                });

                let timer = setInterval(function () {

                    nowStep += 1;
                    if (nowStep > totalTimes) {
                        clearInterval(timer);
                    }

                    $.getJSON('/index/order/checkOrderStatus', {order: res.data.out_trade_no}, function (res) {
                        if (res.data.pay_status && res.data.pay_status != 1) {
                            notify.success('支付成功');
                            setTimeout(function () {
                                window.location.href = '/index/user'
                            }, 1500)
                        }
                    })
                }, 3000);

            } else {
                orderLock = 0
                that.text('立即下单');
                that.attr('style', "");
            notify.error(res.msg)
        }
        }, 'json');
    }

    // 我已支付
    $('.payed').click(function () {
        window.location.href = '/index/user'
    });
})

// 获取地址
function getAddressList() {
    layui.use('laytpl', function () {
        var laytpl = layui.laytpl;

        $.getJSON('/index/address/getUserAddress', function (res) {
            $.each(res.data, function (k, v) {
                if (v.is_default == 1) {
                    $('.address-name').text(v.real_name + ' ' + v.phone);
                    $('.address-desc').text(v.province + v.city + v.county + v.detail);
                    trailData.address_id = v.id;
                }
            });
            var getTpl = addressItem.innerHTML;
            laytpl(getTpl).render(res, function(html) {
                $('#address-list').html(html);

                // 试算
                trial();

                // 设置默认的地址
                $('.address-item').click(function () {
                    let that = $(this)
                    let id = $(this).attr('data-id');
                    if (!id) {
                        return false;
                    }

                    $.getJSON('/index/address/setDefault', {id: id}, function (res) {
                        if (res.code == 0) {
                            $('.address-name').text(that.attr('data-name') + ' ' + that.attr('data-phone'));
                            $('.address-desc').text(that.attr('data-address'));
                            trailData.address_id = that.attr('data-id');
                            getAddressList();
                        }
                    })
                });
            });
        });
    });
}

// 删除地址
function removeAddress(obj) {

    let layIndex = layer.confirm('您确定要删除该地址吗？', {
        title: '友情提示',
        icon: 3,
        btn: ['确定', '取消']
    }, function () {
        let addressId = $(obj).attr('data-id');
        $.getJSON('/index/address/del', {id: addressId}, function (res) {
            layer.close(layIndex);
            if (res.code == 0) {
                notify.success(res.msg)
                if (addressId == trailData.address_id) {
                    $('.address-name').text('');
                    $('.address-desc').text('');
                }
                trailData.address_id = 0;
                getAddressList();
            } else {
                notify.error(res.msg)
            }
        })
    }, function () {

    });
}

// 编辑地址
function editAddress(obj) {
    event.stopPropagation();
    layui.use('layer', function () {
        var layer = layui.layer;

        layer.open({
            type: 2,
            title: '编辑我的地址',
            shade: 0.4,
            area: ['800px', '550px'],
            content: '/index/address/edit/id/' + $(obj).attr('data-id')
        });
    });
}

var totalPrice = 0;
var orderList = []
var nowCouponCode = ''
var platformCoupon = []
// 试算
function trial() {
     if(trailData.typey == 'supplyType'){
         var url ='/index/order/trialType';
     }else{
         var url ='/index/order/trial';
     }
    $.post(url, {order_data: JSON.stringify(trailData)}, function (res) {
        if (res.code == 0) {
            $('#goods-num').text(res.data.total_num + '件');
            $('#goods-price').text(res.data.total_amount + '元');
            $('#goods-coupon').text('-' + res.data.coupon_discount + '元');
            $('#store-coupon').text('-' + res.data.platform_coupon_discount + '元');
            $('#goods-vip').text('-' + res.data.total_vip_discount + '元');
            $('#goods-svip').text('-' + res.data.total_svip_discount + '元');
            $('#goods-postage').text(res.data.total_postage + '元');
            $('#goods-real-pay').text(res.data.total_real_pay);
            $('#balance').text(res.data.user_balance)
            totalPrice = res.data.totalPrice

            orderList = res.data.order_list
            if (res.data.platform_coupon_list.length == 0) {
                $('#platform-coupon').hide()
            }

            platformCoupon = res.data.platform_coupon_list

            layui.use(['laytpl'], function() {
                let laytpl = layui.laytpl

                var getTpl = document.getElementById('goods-list').innerHTML; // 获取模板字符
                var elemView = document.getElementById('order-detail-list'); // 视图对象
                // 渲染并输出结果
                laytpl(getTpl).render(orderList, function(str){
                    elemView.innerHTML = str;
                });
            })

            // 初始化备注
            if (trailData.remark.length == 0) {
                res.data.order_list.forEach(item => {
                    trailData.remark.push({
                        seller_id: item.seller_info.id,
                        remark: ""
                    })
                })
            }

        } else {
            $('.count-detail').html('<div style="font-size: 24px;' +
                '    margin-left: 100px;' +
                '    margin-top: 60px;' +
                '    color: #E9332D;">抱歉，您的订单存在0元价格的商品，管理员尚未维护，请联系我们购买。（邱先生：18988791292）感谢您的惠顾和支持！</div>');
        }
    }, 'json')
}

var couponLayer;
// 选择优惠券
function checkCoupon(obj) {
    let couponData = JSON.parse($(obj).attr('data-coupon'));
    layui.use(['layer', 'laytpl'], function () {
        var layer = layui.layer;
        var laytpl = layui.laytpl;

        var getTpl = couponList.innerHTML;
        laytpl(getTpl).render(couponData, function(html) {
            $('.coupon-list').html(html);
            couponLayer = layer.open({
                type: 1,
                title: '选择优惠券',
                shade: 0.4,
                area: ['400px', '650px'],
                content: $('.coupon-list'),
                cancel: function(index, layero, that){
                    $('.coupon-list').hide()
                    layer.close(index);
                    return false; // 阻止默认关闭行为
                }
            });
        });
    });
}

// 选择平台券
function checkPlatformCoupon() {
    let couponData = platformCoupon
    layui.use(['layer', 'laytpl'], function () {
        var layer = layui.layer;
        var laytpl = layui.laytpl;

        var getTpl = platformCouponList.innerHTML;
        laytpl(getTpl).render(couponData, function(html) {
            $('.coupon-list').html(html);
            couponLayer = layer.open({
                type: 1,
                title: '选择优惠券',
                shade: 0.4,
                area: ['400px', '650px'],
                content: $('.coupon-list'),
                cancel: function(index, layero, that){
                    $('.coupon-list').hide()
                    layer.close(index);
                    return false; // 阻止默认关闭行为
                }
            });
        });
    });
}

// 优惠券选定
function selectedCoupon(obj) {
    layer.close(couponLayer)
    let item = JSON.parse($(obj).attr('data-coupon'))

    // 设置商户选择的优惠券
    let has = false
    trailData.seller_coupon.forEach((item2, index) => {
        if (item2.seller_id == item.seller_id) {
            has = true
            trailData.seller_coupon[index].coupon = item.code
        }
    })

    if (!has) {
        trailData.seller_coupon.push({
            seller_id: item.seller_id,
            coupon: item.code
        })
    }

    // 选中的优惠券
    nowCouponCode = item.code

    $('.coupon-list').html('')
    // 重算
    trial();
}

// 使用平台券
function selectedPlatformCoupon(obj) {
    layer.close(couponLayer)
    let item = JSON.parse($(obj).attr('data-coupon'))

    trailData.platform_coupon = item.code
    $('.coupon-list').html('')
    $('#coupon_list').html(item.name).show()
    // 重算
    trial();
}

// 不使用店铺券
function unUseCoupon() {
    layer.close(couponLayer)
    let nowIndex = -1
    trailData.seller_coupon.forEach((item, index) => {
        if (item.code == nowCouponCode) {
            nowIndex = index
        }
    })

    trailData.seller_coupon.splice(nowIndex, 1)
    $('.coupon-list').html('')
    // 重算
    trial();
}

// 不使用平台券
function unUsePlatformCoupon() {
    layer.close(couponLayer)
    trailData.platform_coupon = ''
    $('.coupon-list').html('')
    $('#coupon_list').html('').hide()
    // 重算
    trial();
}