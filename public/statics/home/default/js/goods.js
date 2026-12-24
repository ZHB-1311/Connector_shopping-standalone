var selectedMap = [];
var type = 0;
$(function () {

    let checkedGoods = [{
        id: goods_id,
        price: 0,
        num: 1,
        rule_id: 0,
        type: orderType,
        pinname:''
    }];
    f();

    $('.content-bar div').click(function () {
        let index = $(this).index()
        $('.tab-content').hide();
        $('#tab-' + index).show();
        $(this).siblings().removeClass('bar-active');
        $(this).removeClass('bar-active').addClass('bar-active');
    });

    $('.goods-imgs .swiper-slide').hover(function () {
        $(this).addClass('slider-active').siblings().removeClass('slider-active');
        $(this).parents('.goods-imgs').siblings('.carousel').find('img').attr('src', $(this).find('img').attr('src'))
    });

    var mySwiper = new Swiper ('.swiper', {
        loop: false,
        slidesPerView: 4,
        spaceBetween: 12,
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
    });

    // 选择规格
    $('.item-items li').click(function () {
        if ($(this).hasClass('item-disabled')) {
            return false; // 暂时不让选禁用的
        }

        let index = $(this).parent().attr('data-idx');
        if (index == 0) {
            selectedMap = [];
            $('.item-items li').removeClass('item-active');
        }

        $(this).removeClass('item-active').addClass('item-active').siblings().removeClass('item-active');
        selectedMap[index]  = $(this).attr('data-item');
        let nextIndex = (parseInt(index) + 1)
        if (ruleJson[nextIndex]) {
            let item = ruleJson[nextIndex]
            for (var i = 0; i < item.length; i++) {
                let itemKey = selectedMap.join("※") + "※" + item[i];
                let $item = $('.item-items').filter('[data-idx="' + nextIndex + '"]').find('[data-item="' + item[i] + '"]');
                if (goodsRuleDetail[itemKey]) {
                    $item.removeClass('item-disabled');
                } else {
                    $item.removeClass('item-disabled').addClass('item-disabled');
                }
            }
        }

        if (selectedMap.length == totalItem) {
            $.getJSON(goodsRuleUrl, {
                goods_id: goods_id,
                sku: selectedMap.join("※")
            }, function (res) {
                if (res.code == 0) {
                    $('.attribute').removeClass('attribute-warning')
                    $('#del-price').text('￥' + res.data.original_price);
                    $('#price').text(res.data.price);
                    if (res.data.image != '') {
                        $('.carousel img').attr('src', res.data.image);
                    }
                    $('#stock').text(res.data.stock);
                    stock = res.data.stock;
                    checkedGoods[0].rule_id = res.data.id;
                }
            })
        }

    });



    $('#productNum').on('input', function() {
        var num = $(this).val();
        var np =   newPrice(num);
        $("#productPrice").html(np[0].price);
        $("#orderTotal").html((np[0].zprice).toFixed(2));
    });

    // 数量输入框输入
    $("#productNum").on("keyup", function () {

        var num = $(this).val();
        var np =   newPrice(num);
        $("#productPrice").html(np[0].price);
        $("#orderTotal").html((np[0].zprice).toFixed(2));
    });




    var newPrice = function (n,id){

        var price = [{'price':0,'zprice':0}];
        var i = 0;
        var minOrder = $("#minOrder"+id).val();

        if( minOrder > n ){

            layui.use('layer', function(){
                var layer = layui.layer;

                layer.msg('购买数量不可小于起订量！');

                // $('#productNum').val(minOrder);
            });

            return false;

        }
        $('#detailPri'+id+ ' tr').each(function(item,index){

            var num =  $(this).attr('data-step');
            var prices = $(this).attr('data-price');
            var id = $(this).attr('data-id');
            if(num){
                num = num.replace('+','');
            }


            if(num <= n){

                price[0].price = prices
                price[0].zprice = n*prices

            }

        })

        return price;

    }

    $(".detailAdd_num").on('input change', function(){
        var id = $(this).attr('data-id') || $(this).attr('id').replace('productNum', '');
        var stock = parseInt($("#stock"+id).val());
        var minOrder = parseInt($("#minOrder"+id).val());

        // 获取输入的值并转换为整数
        let num = parseInt($(this).val()) || 0;

        // 验证最小起订量
        // if(num < minOrder){
        //     notify.error('您要购买的数量小于最小起订量！');
        //     $(this).val(minOrder); // 自动调整为最小起订量
        //     num = minOrder;
        // }

        // 验证库存
        if(num > stock) {
            notify.error('您要购买的数量大于库存！');
            $(this).val(stock); // 自动调整为最大库存
            num = stock;

        }

        // 更新价格
        var np = newPrice(num, id);
        $("#productPrice"+id).html(np[0].price);
        $("#orderTotal"+id).html((np[0].zprice).toFixed(2));
        detailPrice1(id, num);
    });


    $(".detailAdd_add").click(function(){
        var id = $(this).attr('data-id');
        var stock = $("#stock"+id).val();
        var minOrder = $("#minOrder"+id).val();


        let num = parseInt($('#productNum'+id).val());
        if(num < minOrder){
            notify.error('您要购买的数量小于最小起订量！')
            return false;
        }
        num += 1;
        if (num > stock) {
            notify.error('您要购买的数量大于库存！')
            return false;
        }
        $('#productNum'+id).val(num);

        var np =   newPrice(num,id);

        $("#productPrice"+id).html(np[0].price);
        $("#orderTotal"+id).html((np[0].zprice).toFixed(2));
        detailPrice1(id,num);
    })

    $(".detailAdd_minus").click(function(){
        var id = $(this).attr('data-id');
        let num = parseInt($('#productNum'+id).val());
        var minOrder = $("#minOrder"+id).val();
        var stock = $("#stock"+id).val();





        if (num == 1) {
            num = 1;
        } else {
            num -= 1;
        }
        if(num < minOrder){
            notify.error('您要购买的数量小于最小起订量！')
            return false;
        }
        if (num > stock) {
            notify.error('您要购买的数量大于库存！')
            return false;
        }
        $('#productNum'+id).val(num);
        var np =   newPrice(num,id);
        $("#productPrice"+id).html(np[0].price);
        $("#orderTotal"+id).html((np[0].zprice).toFixed(2));
        detailPrice1(id,num);
    })


    var onLoadPrice = function(minOrder,price){
        $("#productPrice").html(price)
        $("#orderTotal").html((minOrder*price).toFixed(2));
    }





    // 开始购买
    $('.is-buy').click(function () {
        var id = $(this).attr('data-id');
        var stock =  $("#stock"+id).val()*1;
        var buynum =$('#productNum'+id).val()*1;
        var minOrder = $("#minOrder"+id).val();
        let num = parseInt($('#productNum'+id).val());
        if(num < minOrder){
            notify.error('您要购买的数量小于最小起订量！')
            return false;
        }

        if ($('#productNum'+id).val() <= 0 || $('#productNum'+id).val() == '') {
            notify.error('请选择正确的数量！')
            return false;
        }



        if (  buynum > stock) {
            notify.error('您要购买的数量大于该商品的库存数量，请重新选择！')
            return false;
        }
        checkedGoods[0].num =  $("#productNum"+id).val();
        checkedGoods[0].id = $(this).attr('data-id');
        checkedGoods[0].pinname = $(this).attr('data-pin');




        $('#order_data'+id).val(JSON.stringify(checkedGoods));

        $('#buy_goods'+id).click();
    });

    // 获取评论数据
    getCommentsList(1, 0);

    // 评论类型
    $('.comments li').click(function () {
        $(this).addClass('current').siblings().removeClass('current');
        type = $(this).attr('data-type');
        $('#moreComment').attr('data-page', 1)
        $('#user-comments-div').html('');
        getCommentsList(1, type);
    });

    // 获取可用的优惠券
    getValidCoupon();
})

// 获取可用的优惠券
function getValidCoupon() {
    $.getJSON('/addons/coupon/index.index/getCouponList', {goods_id: goods_id}, function (res) {
        if (res.code == 0 && res.data.length > 0) {
            let _html = '';
            $.each(res.data, function (k, v) {
                let type_txt = '满减券'
                if (v.type == 2) {
                    type_txt = '折扣券'
                }
                _html += '<li>';
                _html += '<div class="cell">' +
                    '        <div class="cell-left">' + type_txt + '</div>' +
                    '          <div class="cell-right">' + v.name + '</div>' +
                    '     </div>';
                if (v.received == 1) {
                    _html += '<span class="take" style="color:#999;border-bottom:none">已领取</span>';
                } else {
                    _html += '<span class="take" onclick="receive(' + v.id + ')">领取</span>';
                }
                _html += '</li>';
            });

            $('.quan').html(_html);
            $('#coupon-list').show();
        }
    }, 'json')
}

// 领取优惠券
function receive(couponId) {

    $.post('/addons/coupon/index.index/receive', {id: couponId}, function (res) {
        if (res.code == 0) {
            notify.success(res.msg);
            getValidCoupon();
        } else if (res.code == 403) {
            notify.error(res.msg);
            setTimeout(function () {
                window.location.href = '/index/login/index?back=/index/goods/' + goods_id
            }, 1000)
        } else {
            notify.error(res.msg);
        }
    }, 'json')
}

// 评论列表
function getCommentsList(page, type) {
    layui.use(['laytpl'], function () {
        var laytpl = layui.laytpl;

        var index = layer.load(0, {shade: false});
        $.getJSON('/index/goods/getComments', {
            page: page,
            limit: 10,
            type: type,
            goods_id: goods_id
        }, function (res) {
            layer.close(index);
            if (res.code == 0) {
                var getTpl = comments.innerHTML;
                laytpl(getTpl).render(res.data.list, function(html){
                    $('#user-comments-div').append(html)
                });

                $('#moreComment').attr('data-page', res.data.current_page)
                if (res.data.list.last_page == page || res.data.list.total == 0) {
                    $('#moreComment').hide();
                } else {
                    $('#moreComment').show();
                }
            }
        })
    })
}

// 更多评论
function getMore(obj) {
    let page = $(obj).attr('data-page')
    getCommentsList(parseInt(page) + 1, type);
}

function showBigPic(img) {

    layui.use('layer', function () {
        var layer = layui.layer;

        layer.photos({
            photos: {
                "title": "评论图片",
                "start": 0,
                "data": [
                    {
                        "alt": "图1",
                        "pid": 1,
                        "src": img
                    }
                ]
            },
            hideFooter: true // 是否隐藏底部栏 --- 2.8+
        });
    });
}


var clipboard = new ClipboardJS('.copy');

clipboard.on('success', function(e) {
    layui.use('layer', function(){
        var layer = layui.layer;

        layer.msg('内容已复制到剪切板');

    });
});


$(".addCart").click(function (e) {
    e.preventDefault();

    var id = $(this).attr('data-id');
    var type = $(this).attr('data-type');
    var name = $(this).attr('data-pin');
    var minOrder = $("#minOrder"+id).val();
    var stock = $("#stock"+id).val();
    var num = $('#productNum'+id).val();

    if(type == 1){
        // 验证逻辑保持不变
        if (num <= 0 || num == '') {
            notify.error('请选择正确的数量！');
            return false;
        }
        if(minOrder > num) {
            notify.error('购买数量不可小于起订量！');
            return false;
        }
        if (num > stock) {
            notify.error('您要购买的数量大于该商品的库存数量，请重新选择！');
            return false;
        }
    }


    // 获取按钮位置和目标位置
    var buttonPos = $(this).offset();
    if(type == 1){
        var targetPos = $("#cartType1Count").offset();
        var targetWidth = $("#cartType1Count").outerWidth();
    }
    if(type == 2){
        var targetPos = $("#cartType2Count").offset();
        var targetWidth = $("#cartType2Count").outerWidth();
    }
    if(type == 3){
        var targetPos = $("#cartType3Count").offset();
        var targetWidth = $("#cartType3Count").outerWidth();
    }
    if(type == 4){
        var targetPos = $("#cartType4Count").offset();
        var targetWidth = $("#cartType4Count").outerWidth();
    }


    // 创建飞行的数字元素
    var flyingNum = $('<div class="flying-num">+'+num+'</div>').css({
        'position': 'absolute',
        'left': buttonPos.left + $(this).outerWidth()/2,
        'top': buttonPos.top,
        'z-index': 9999,
        'background-color': '#ff6700',
        'color': '#fff',
        'border-radius': '50%',
        'width': '20px',
        'height': '20px',
        'text-align': 'center',
        'line-height': '20px',
        'font-size': '12px',
        'pointer-events': 'none'
    });

    $('body').append(flyingNum);

    // 执行动画
    flyingNum.animate({
        left: targetPos.left + targetWidth/2,
        top: targetPos.top,
        opacity: 0.7,
        'width': '16px',
        'height': '16px'
    }, 800, 'swing', function() {
        $(this).remove();

        // 动画完成后执行AJAX请求
        $.post('/index/cart/add', {
            goods_id: id,
            rule: selectedMap,
            num: num,
            type: type,
            name: name
        }, function (res) {

            if (res.code == 0) {

                layer.msg(res.msg)
                if(type == 1){
                    res.data.cartNum > 0 ? $('#cartType1Count').text(res.data.cartNum).show() : $('#cartType1Count').hide();
                    var html = '';
                    html +='<h3>购物车 ('+res.data.cartlist.length+'件商品)</h3> <div class="cart-items"> <table class="cart-items-table"> <thead><tr>  <th>商品</th> <th>SKU</th> <th>单价</th> <th>数量</th> <th>操作</th>  </tr></thead><tbody>';
                    var total = 0;
                    res.data.cartlist.forEach(function (item, index) {
                        total += parseFloat(item.total_amount) || 0;
                        html +='<tr>';
                        html +='<td class="item-namebox"><div className="item-name">'+item.title+'</div> </td>';
                        html +='<td class="item-sku">'+item.sku+'</td>';
                        html +='<td class="item-price">¥'+item.price+'</td>';
                        html +='<td class="item-quantity">'+item.goods_num+'</td>';
                        html +='<td class="item-remove" data-id="'+item.id+'"><i class="layui-icon">&#xe640;</i></td>';

                        html +='</tr>';
                    })
                    var formattedTotal = total.toFixed(2);
                    html +='</tbody> </table> </div> <div class="cart-summary"> <div class="cart-actions"> <a class="zs" href="/index/cart/detail/type/1.html">去结算</a> ' +
                        '<div className="fj">合计：<span class="zj">'+formattedTotal+'元</span></div></div>';

                    $(".cart-preview").html(html);
                    // 加购成功后主动弹出购物车预览(不依赖hover, 解决时灵时不灵)
                    $(".cart-preview").addClass("active");
                    // 锁定期间不因hover离开而隐藏(解决时灵时不灵)
                    window._cartPreviewLocked = true;
                    clearTimeout(window._cartPreviewTimer);
                    window._cartPreviewTimer = setTimeout(function(){
                        window._cartPreviewLocked = false;
                        var $cp = $(".cart-preview");
                        if (!$cp.is(":hover")) { $cp.removeClass("active"); }
                    }, 4000);
                }else{
                    res.data.cartNum > 0 ? $('#cartType2Count').text(res.data.cartNum).show() : $('#cartType2Count').hide();
                }
            } else if (res.code == 403) {
                notify.error(res.msg);
                setTimeout(function () {
                    window.location.href = '/index/login/index?back=/index/goods/' + id;
                }, 1000);
            }
        }, 'json');
    });

    return false;
});

$(".slide_page li").click(function () {
    $(this).addClass('is-active').siblings().removeClass('is-active');
    var src =  $(this).find('div img').attr('src');
    var index =  $(this).attr('data-index');
    var id = $(this).data('id');
    $(".js-v"+id).attr('src',src);
    $(".js-img").attr('data-index',index);

})

$(".slide_imgs").hover(function () {
    $(".zoomDetail").show();
    var src = $(this).find('.js-img').attr('src');
    $("#zoomimg").attr('src',src);

},function () {
    $(".zoomDetail").hide();
})




$(".onLogin").click(function (){
    layer.open({
        type: 1,
        content: $('.login-form')
        ,closeBtn:2
        ,title:false
    });

})



$('#login_type').click(function () {


    $('#phone_login').hide();
    $('#phone_code_login').show();
    $(this).text('账号密码登录');
    nowLoginType = 2;

});


// 登录
$('.login_btn').click(function () {
    layui.use('layer', function () {
        var layer = layui.layer;
        let loginForm = {};

        loginForm = {
            phone: $('.login_phone').val(),

            password: $('.login_pwd').val(),
            loginType: 1,
            type: 'login_sms_code'
        };

        if (loginForm.phone == '') {
            notify.error('请输入手机号')
            return false;
        }

        if (loginForm.code == '') {
            notify.error('请输入验证码')
            return false;
        }


        $.post(loginUrl, loginForm, function (res) {
            if (res.code == 0) {
                notify.success(res.msg);
                setTimeout(function () {
                    location.reload();

                }, 1000);
            } else {
                notify.error(res.msg);
            }
        }, 'json')
    })
});

function extractFileName(path) {
    // 获取路径中的文件名部分
    var filename = path.split('/').pop();
    // 去除文件扩展名
    return filename.replace(/\.[^/.]+$/, "");
}
function f() {
    var pinDefaults = {};
    $(".addpin").click(function () {
        var $this = $(this);
        var id = $this.attr('data-id');
        var name = $this.attr('data-name');

        if (!pinDefaults[id]) {
            pinDefaults[id] = {
                skuText: $("#sku"+id).html(),
                skuClip: $("#sku"+id).attr('data-clipboard-text'),
                nameHtml: $("#name"+id).html(),
                priceHtml: $("#price"+id).html(),
                productPrice: $("#productPrice"+id).html(),
                orderTotal: $("#orderTotal"+id).html()
            };
        }

        var isActive = $this.hasClass('act');
        $this.addClass('act').siblings().removeClass('act');

        if (isActive) {
            $this.removeClass('act');
            var d = pinDefaults[id];
            $("#buyNow"+id).attr('data-pin','');
            $("#addCart"+id).attr('data-pin','');
            $("#pinCar2t"+id).attr('data-pin','');
            $("#pinCar3t"+id).attr('data-pin','');
            $("#pinCar4t"+id).attr('data-pin','');
            $("#name"+id).html(d.nameHtml);
            $("#sku"+id).html(d.skuText);
            $("#sku"+id).attr('data-clipboard-text', d.skuClip);
            $("#productPrice"+id).html(d.productPrice);
            $("#orderTotal"+id).html(d.orderTotal);
            $("#price"+id).html(d.priceHtml);
            return;
        }

        var prices= {};
        var price = 0;

        $("#buyNow"+id).attr('data-pin',name);
        $("#addCart"+id).attr('data-pin',name);

        $("#pinCar2t"+id).attr('data-pin',name);
        $("#pinCar3t"+id).attr('data-pin',name);
        $("#pinCar4t"+id).attr('data-pin',name);
        $("#name"+id).html(" "+name);
        var minOrder = $("#minOrder"+id).val();
        var no=$this.attr('data-no');
        $('.slide_page img').each(function() {
            var imgSrc = $(this).attr('src');
            var fileName = extractFileName(imgSrc);
            if(no == fileName){
                $(this).click();
            }
        })

        $("#sku"+id).html(no);
         $("#sku"+id).attr('data-clipboard-text',no);
        var json =  JSON.parse($("#jsonpin"+id).html()) ;
        var num = $("#productNum"+id).val();
        var pinnum = 0;

        json.forEach(function (item,index) {
            if(item.name == name){
                prices = item.attr;
            }
        })
        var html=';'
        var xprice =0;
        prices.forEach(function (it) {
            var cl ='';
            var  price = it.price*1;
            var nnum = it.num.replace('+','')   ;

            if(nnum <= num ){
                cl = 'class="text-warning"';
                price = it.price*1;
                xprice =  it.price*1;
            }

            html +='<tr data-id="'+id+'" data-step="'+it.num+'" data-price="'+price+'" '+cl+' >' ;
            html +='<td class="td-num"><a href="javascript:void(0);" class="text-bold" data-pristep="'+it.num+'">'+it.num+'</a>' ;
            html +='</td>' ;
            html +='<td>￥'+price+'</td>' ;
            html +='</tr>' ;

        })

        $("#productPrice"+id).html(xprice)
        $("#orderTotal"+id).html((minOrder*xprice).toFixed(2));

        $("#price"+id).html(html);

    })

}


var detailPrice1 = function (pid,minOrder){

    $('.kprice  tr').each(function(item,index){

        var num =  $(this).attr('data-step')*1;
        var price = $(this).attr('data-price')*1;
        var id = $(this).attr('data-id')*1;



        if(num <= minOrder){

            if(price){
                if(id == pid){

                    $(this).addClass('text-warning').siblings().removeClass('text-warning');
                }



            }


        }

    })

}

$(".coll").click(function () {
    var id = $(this).attr('data-id');
    var name = $(this).attr('data-name');
    var pic = $(this).attr('data-pic');
    var price = $(this).attr('data-price');
    var data = {'goods_id':id,'goods_name':name,'goods_pic':pic,'price':price}

    $.post(collurl,data,function (res) {
        layui.use('layer', function(){
            var layer = layui.layer;

            layer.msg('收藏成功！');


        });

    })

})

$(".bicon").hover(function () {

    $(this).find('.bimg').show();
},function () {
    $(this).find('.bimg').hide();
} )

getPdf();

function getPdf() {


    $(".pdf").click(function () {
        var url = $(this).attr('data-url');

        var id = $(this).attr('data-id');
        new PDFObject({ url: url }).embed("showpdf");

        layer.open({
            type:1,
            title:'PDF预览',
            area: ['880px', '900px'],
            content: $('#showpdf')
        });


    })
}


$(".addPoster").click(function () {
    var id = $(this).attr('data-id');
    var data = {'id':id}
    var collurl = '/index/index/addToPoster';

    var buttonPos = $(this).offset();
    var targetPos = $("#postercount").offset();
    var targetWidth = $("#postercount").outerWidth();

    // 创建飞行的数字元素
    var flyingNum = $('<div class="flying-num">+1</div>').css({
        'position': 'absolute',
        'left': buttonPos.left + $(this).outerWidth()/2,
        'top': buttonPos.top,
        'z-index': 9999,
        'background-color': '#ff6700',
        'color': '#fff',
        'border-radius': '50%',
        'width': '20px',
        'height': '20px',
        'text-align': 'center',
        'line-height': '20px',
        'font-size': '12px',
        'pointer-events': 'none'
    });

    $('body').append(flyingNum);

    // 执行动画
    flyingNum.animate({
        left: targetPos.left + targetWidth/2,
        top: targetPos.top,
        opacity: 0.7,
        'width': '16px',
        'height': '16px'
    }, 800, 'swing', function() {
        $(this).remove();


        $.post(collurl, data, function (res) {
            if(res.code == 0 ) {
                $("#postercount").html(res.data);
                layui.use('layer', function () {
                    var layer = layui.layer;

                    layer.msg('加入成功！');


                });
            }else{
                layui.use('layer', function () {
                    var layer = layui.layer;

                    layer.msg('该产品已存在！');

                });
            }


        })
    })

})



$(function() {
    // 一级分类变化时加载二级分类
    $('#parent_id').change(function () {

        var parentId = $(this).val();
        var $subCategory = $('#category_id');

        if (parentId) {
            $subCategory.prop('disabled', true).html('<option value="">加载中...</option>');

            $.get('/index/supply/getsubcategories', {parent_id: parentId}, function (data) {
                if (data.code == 1) {
                    var options = '<option value="">请选择二级分类...</option>';
                    $.each(data.data, function (key, val) {
                        options += '<option value="' + val.id + '">' + val.name + '</option>';
                    });
                    $subCategory.html(options).prop('disabled', false);
                } else {
                    $subCategory.html('<option value="">' + data.msg + '</option>').prop('disabled', true);
                }
            }, 'json');
        } else {
            $subCategory.html('<option value="">请先选择一级分类</option>').prop('disabled', true);
        }
    });
})


