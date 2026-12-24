$(document).ready(function() {
    // 购物车功能
    $('.btn-cart').click(function() {
        const cart = $('.cart-count');
        const count = parseInt(cart.text());

        // 动画效果
        $(this).css({
            transform: 'scale(1.05)'
        }).animate({
            transform: 'scale(1)'
        }, 300);

        // 更新购物车数量
        cart.text(count + 1);

        // 购物车图标动画
        $('.action-icon:has(.fa-shopping-cart)').css({
            transform: 'scale(1.2)'
        }).animate({
            transform: 'scale(1)'
        }, 300);

        // 显示添加成功消息
        const productName = $(this).closest('.product-card').find('.product-title').text();
        const toast = $('<div class="toast">已添加 "' + productName + '" 到购物车</div>');
        $('body').append(toast);

        toast.css({
            position: 'fixed',
            bottom: '30px',
            right: '30px',
            background: 'var(--electric-blue)',
            color: 'white',
            padding: '15px 25px',
            borderRadius: '10px',
            boxShadow: '0 5px 15px rgba(0,0,0,0.3)',
            zIndex: '1000',
            opacity: '0',
            transform: 'translateY(20px)'
        });

        toast.animate({
            opacity: '1',
            transform: 'translateY(0)'
        }, 300);

        setTimeout(function() {
            toast.animate({
                opacity: '0',
                transform: 'translateY(20px)'
            }, 300, function() {
                toast.remove();
            });
        }, 3000);
    });

    // 导航栏滚动效果


    // 分类卡片动画
    $('.category-card, .advantage-card').hover(
        function() {
            $(this).css('transform', 'translateY(-15px)');
        },
        function() {
            $(this).css('transform', 'translateY(0)');
        }
    );

    // 主导航当前项指示
    $('.nav-container a').click(function() {
        $('.nav-container a').removeClass('active');
        $(this).addClass('active');
    });
});



// 表单验证
function validateForm() {
    let isValid = true;
    const phoneReg = /^1[3-9]\d{9}$/;

    // 验证姓名
    if($('#name').val().trim() === '') {
        layer.msg('姓名不能为空');
        isValid = false;
    } else {

    }

    // 验证手机号
    if(!phoneReg.test($('#phone').val())) {
        layer.msg('请输入正确的手机号');
        isValid = false;
    } else {

    }

    // 验证留言内容
    if($('#message').val().trim() === '') {
        layer.msg('留言内容不能为空');
        isValid = false;
    } else {

    }

    return isValid;
}
// 提交表单
$('#submitBtn2').click(function() {
    if(!validateForm()) return;

    // 收集表单数据
    const formData = {

        name: $('#name').val().trim(),
        phone: $('#phone').val().trim(),
        message: $('#message').val().trim()
    };
    // 发送AJAX请求
    $.ajax({
        url: '/index/store/submitConsult',
        method: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                layer.msg('留言提交成功！');
                $('#consultForm').reset();

            } else {
                alert('提交失败: ' + response.message);
            }


        },
        error: function() {
            layer.msg('提交失败: ' + response.message);


        }
    });
});

$("#bnt").click(function () {
    var wd = $("#wd").val();
    var id = $(this).attr('data-id');
    if(!wd){
        layer.msg('搜索内容不能为空！');
        return false;
    }

    var url = '/index/store/product/?id='+id+'&wd='+wd;
    location.href=url;

})