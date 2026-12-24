
    // 轮播图功能
    let currentSlide = 0;
    const slides = $('.slide');
    const dots = $('.slider-dot');
    const slideCount = slides.length;

    function showSlide(index) {
        slides.removeClass('active');
        dots.removeClass('active');

        slides.eq(index).addClass('active');
        dots.eq(index).addClass('active');

        currentSlide = index;
    }

    dots.click(function() {
        const index = $(this).index();
        showSlide(index);
    });

    // 自动轮播
    setInterval(function() {
        let nextSlide = (currentSlide + 1) % slideCount;
        showSlide(nextSlide);
    }, 5000);

    // 购物车动画
    $('.btn-cart').click(function() {
        const cart = $('.cart-count');
        const count = parseInt(cart.text());

        // 动画效果
        $(this).find('i').css({
            transform: 'scale(1.5)'
        }).animate({
            transform: 'scale(1)'
        }, 300);

        // 更新购物车数量
        cart.text(count + 1);

        // 购物车动画
        cart.css({
            transform: 'scale(1.5)'
        }).animate({
            transform: 'scale(1)'
        }, 300);

        // 显示添加成功消息
        const productName = $(this).closest('.product-card').find('.product-title').text();
        alert(`已成功将 ${productName} 加入购物车`);
    });

    // 导航栏滚动效果
    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            $('.main-header').css('box-shadow', '0 2px 10px rgba(0,0,0,0.1)');
        } else {
            $('.main-header').css('box-shadow', 'none');
        }
    });

