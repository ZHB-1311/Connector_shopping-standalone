(function ($) {

    'use strict';
    // Mean Menu
    // $('.mean-menu').meanmenu({
    //     meanScreenWidth: "991"
    // });

    // Header Sticky, Go To Top JS
    $(window).on('scroll', function () {
        // Go To Top JS
        var scrolled = $(window).scrollTop();

        if (scrolled > 300) $('.go-top').addClass('active');
        if (scrolled < 300) $('.go-top').removeClass('active');
    });

    // Click Event JS
    $('.go-top').on('click', function () {
        $("html, body").animate({scrollTop: "0"}, 50);
    });
})(jQuery);

$(".search-btn").click(function () {
    var word = $("#search-input").val();
    if(!word){
        var $searchBox = $(".middle-header .search-box .form-control");

        // 添加闪烁类
        $searchBox.addClass('blink-red');

        // 动画结束后移除类
        setTimeout(function() {
            $searchBox.removeClass('blink-red');
        }, 1200); // 0.4s * 3 = 1.2s

        return false;

    }

})
function numberFormat(nums, s) {
    var num;
    var result = '';
    var dot = '';
    var minus = '';
    if (nums || Number(nums) === 0) {
        num = (nums * 1).toFixed(s).toString();
        if (num.indexOf('-') > -1) {
            minus = '-';
            num = num.split('-')[1];
        }
        if (num.indexOf('.') > -1) {
            var newnum = num.split('.');
            num = newnum[0];
            dot = newnum[1];
        }
        while (num.length > 3) {
            result = ',' + num.slice(-3) + result;
            num = num.slice(0, num.length - 3);
        }
        if (num) {
            s ? (result = minus + num + result + '.' + dot) : (result = minus + num + result);
        }
    }
    return result;
}

function addFavorite() {
    var url = window.location;
    var title = document.title;
    var ua = navigator.userAgent.toLowerCase();
    if (ua.indexOf("360se") > -1) {
        alert("由于360浏览器功能限制，请按 Ctrl+D 手动收藏！");
    } else if (ua.indexOf("msie 8") > -1) {
        window.external.AddToFavoritesBar(url, title); //IE8
    } else if (document.all) {
        try {
            window.external.addFavorite(url, title);
        } catch (e) {
            alert('您的浏览器不支持,请按 Ctrl+D 手动收藏!');
        }
    } else if (window.sidebar) {
        window.sidebar.addPanel(title, url, "");
    } else {
        alert('您的浏览器不支持,请按 Ctrl+D 手动收藏!');
    }
}


$(document).ready(function() {
    // 鼠标进入购物车图标时显示预览
    $('.cartbox').hover(
        function() {
            $('.cart-preview').addClass('active');
        },
        function() {
            // 设置延迟隐藏，以便用户能够移动到预览框
            setTimeout(function() {
                if (window._cartPreviewLocked) { return; }
                if (!$('.cartbox').is(':hover') && !$('.cart-preview').is(':hover')) {
                    $('.cart-preview').removeClass('active');
                }
            }, 200);
        }
    );

    // 鼠标进入预览框时保持显示
    $('.cart-preview').hover(
        function() {
            $(this).addClass('active');
        },
        function() {
            setTimeout(function() {
                if (window._cartPreviewLocked) { return; }
                if (!$('.cartbox').is(':hover') && !$('.cart-preview').is(':hover')) {
                    $('.cart-preview').removeClass('active');
                }
            }, 200);
        }
    );

    // 数量加减按钮
    $('.quantity-btn.plus').click(function() {
        var input = $(this).siblings('.quantity-input');
        var value = parseInt(input.val()) || 0;
        input.val(value + 1);
        updateCartTotal();
    });

    $('.quantity-btn.minus').click(function() {
        var input = $(this).siblings('.quantity-input');
        var value = parseInt(input.val()) || 0;
        if (value > 1) {
            input.val(value - 1);
            updateCartTotal();
        }
    });

    // 输入框变化
    $('.quantity-input').change(function() {
        var value = parseInt($(this).val()) || 1;
        if (value < 1) {
            $(this).val(1);
        }
        updateCartTotal();
    });

    // 删除商品(事件委托, 兼容动态渲染的行)
    $(document).on('click', '.item-remove', function() {
        var $row = $(this).closest('tr');
        var id = $(this).attr('data-id');
        if (!id) { return; }
        layui.use('layer', function() {
            var layer = layui.layer;
            var index = layer.load(0, {shade: false});
            $.getJSON('/index/cart/remove', {id: id}, function(res) {
                layer.close(index);
                if (res.code == 0) {
                    if (typeof notify !== 'undefined') { notify.success(res.msg); }
                    $row.remove();
                    updateCartCount();
                    updateCartTotal();
                    if ($('.cart-items-table tbody tr').length === 0) {
                        showEmptyCart();
                    }
                } else {
                    if (typeof notify !== 'undefined') { notify.error(res.msg); }
                }
            });
        });
    });

    // 更新购物车总价
    function updateCartTotal() {
        var total = 0;
        $('.cart-items-table tbody tr').each(function() {
            var price = parseFloat($(this).find('.item-price').text().replace('¥', '').replace(/\s/g, '')) || 0;
            var quantity = parseInt($(this).find('.item-quantity').text()) || 0;
            total += price * quantity;
        });
        $('.cart-summary .zj').text(total.toFixed(2) + '元');
    }

    // 更新购物车数量
    function updateCartCount() {
        var count = $('.cart-items-table tbody tr').length;
        count > 0 ? $("#cartType1Count").html(count).show() : $("#cartType1Count").hide();
        $('.cart-count').text(count);
        $('.cart-preview h3').text('购物车 (' + count + '件商品)');
    }

    // 模拟空购物车状态
    function showEmptyCart() {
        $('.cart-items').html(`
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>购物车是空的</p>
                    </div>
                `);
        $('.cart-summary').hide();
        $('.cart-count').text('0');
        $('.cart-preview h3').text('购物车 (0件商品)');
    }

    // 按钮点击事件
    $('.btn-view').click(function() {
        alert('跳转到购物车页面');
    });

    $('.btn-checkout').click(function() {
        alert('跳转到结算页面');
    });

    // 初始化计算总价
    updateCartTotal();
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

$(document).ready(function() {

    // 展开/关闭右侧工具栏
    $('.rs-toggle-btn').click(function() {
        $('.right-sidebar').toggleClass('show');
    });

    $('.rs-close-btn').click(function() {
        $('.right-sidebar').removeClass('show');
    });

    // 点击工具栏项的效果
    $('#customer-service').click(function() {
        $(".opencur").show();
        $('.right-sidebar').toggleClass('show');
        // 实际项目中可以替换为打开在线聊天窗口的代码
    });

    $('.kfkf').click(function() {
        var id = $(this).attr('data-id');
        $('#qrcode'+id).fadeIn();
    });


    // 关闭二维码弹窗
    $('.qrcode-popup .close-btn').click(function() {
        $(this).closest('.qrcode-popup').fadeOut();
    });

    // 点击弹窗外部关闭
    $(document).mouseup(function(e) {
        var container = $(".qrcode-popup");
        if (!container.is(e.target) && container.has(e.target).length === 0) {
            container.fadeOut();
        }
    });



    $('.closx').click(function() {
        $(".opencur").hide();

        // 实际项目中可以替换为打开在线聊天窗口的代码
    });

    $(".zhedienav").click(function (){
        var obj = $(this).find('.un-nav'); // 添加点号表示类选择器
        var db = $(this).find('.menu-op');

        if(obj.hasClass('is_hide')){
            db.html('关闭 <i class="layui-icon">&#x1006;</i>');
            obj.removeClass('is_hide');
            obj.addClass('is_show');
        } else {
            db.html('更多 <i class="layui-icon">&#xe602;</i>');
            obj.removeClass('is_show');
            obj.addClass('is_hide');
        }
    });








});
