var mySwiper = new Swiper('.swiper', {
    loop: true,
    pagination: {
        el: ".swiper-pagination",
        clickable: true
    },
    speed: 100,
    autoplay: {
        delay: 5000
    },
    navigation: {
        nextEl: ".swiper-button-next",
        prevEl: ".swiper-button-prev",
    },
})


$(function () {

    $('ul .cate-one').hover(function () {
        $(this).addClass('cate-active');
        var top = $(this).offset().top-290;
        $(this).find(".cate-menu").css({'top':top+'px'})

    }, function () {
        $(this).removeClass('cate-active')
    });
})

function tabGd1(gs1, gs2) {
    const $original = $('#' + gs1);
    const $clone = $('#' + gs2);
    const $rows = $original.find('tr');
    const rowHeight =  30;
    const totalHeight = $rows.length * rowHeight;
    let scrollPosition = 0;
    let isScrolling = true;
    let animationId = null; // 用于存储动画帧ID



    // 克隆初始内容
    $clone.html($original.html());

    function smoothScroll() {
        if (!isScrolling) {
            return; // 如果暂停，直接退出
        }

        scrollPosition -= 0.3; // 调整滚动速度



        // 滚动到末尾时重置位置
        if (scrollPosition <= -totalHeight+100 ) {
            scrollPosition = 0;
        }

        // 更新位置
        $original.css('transform', `translateY(${scrollPosition}px)`);
        $clone.css('transform', `translateY(${scrollPosition + totalHeight}px)`);

        // 递归调用，保持动画运行
        animationId = requestAnimationFrame(smoothScroll);
    }

    // 鼠标悬停暂停，移出继续
    $original.add($clone).hover(
        () => {
            isScrolling = false;
            cancelAnimationFrame(animationId); // 停止动画
            animationId = null;
        },
        () => {
            isScrolling = true;
            // 如果动画未运行，则重新启动
            if (!animationId) {
                animationId = requestAnimationFrame(smoothScroll);
            }
        }
    );

    // 初始启动动画
    animationId = requestAnimationFrame(smoothScroll);
}

tabGd1('gs5', 'gs6');
tabGd1('gs7', 'gs8');
tabGd1('gs9', 'gs10');
tabGd1('gs11', 'gs12');
tabGd1('gs13', 'gs14');


var lastClickTime = 0; // 添加变量声明

// 初始化时设置第一个为高亮
$(document).ready(function() {
    $(".floor_nav li").removeClass('on');
    $("#v1").addClass('on'); // 默认第一个高亮
    lastClickTime = 0;
});

$(".floor_nav li").click(function(){
    $(".floor_nav li").removeClass('on');
    $(this).addClass('on');
    var id = $(this).attr('data-id');
    var top = $("#index"+id).offset().top;
    lastClickTime = Date.now();
    $('html, body').stop(true).animate({
        scrollTop: top-100
    }, 300);
});

$(window).scroll(function() {
    if (Date.now() - lastClickTime < 200) {
        return;
    }

    var ttop = $(this).scrollTop();
    var windowHeight = $(this).height();
    var documentHeight = $(document).height();
    var isAtBottom = (ttop + windowHeight >= documentHeight - 10);

    // 获取所有楼层信息
    var floors = [];
    $('[id^="index"]').each(function() {
        floors.push({
            id: $(this).attr('id').replace('index', ''),
            top: $(this).offset().top
        });
    });

    // 按位置排序
    floors.sort(function(a, b) { return a.top - b.top; });

    // 找出当前所在的楼层
    var currentFloor = floors[0].id; // 默认第一个
    for (var i = 0; i < floors.length; i++) {
        if (ttop >= floors[i].top - 100) {
            currentFloor = floors[i].id;
        }
    }

    // 如果是底部，强制最后一个
    if (isAtBottom) {
        currentFloor = floors[floors.length-1].id;
    }

    $(".floor_nav li").removeClass('on');
    $("#v"+currentFloor).addClass('on');
});


$(".huoban .title h2 b").click(function (){
    $(this).addClass('cur').siblings().removeClass('cur');
    var id = $(this).attr('data-id');
    $("#ll"+id).addClass('cur').siblings().removeClass('cur');
})
$(document).ready(function() {
    // 页面加载完成后立即开始滚动
    function startScroll(listId, speed) {
        var $list = $(listId);
        var $originalItems = $list.children('li');
        var delay = speed || 3000;

        // 如果列表项数量不足以滚动，则不执行滚动
        if ($originalItems.length <= 6) {
            return;
        }

        // 计算每行的高度
        var firstItem = $originalItems.first();
        var itemHeight = firstItem.outerHeight(true);
        var rowHeight = itemHeight;

        // 复制前两行（6个项目）添加到列表末尾
        var itemsPerRow = 3;
        var rowsToCopy = 2;
        var itemsToCopy = $originalItems.slice(0, itemsPerRow * rowsToCopy).clone();
        $list.append(itemsToCopy);

        var totalOriginalItems = $originalItems.length;
        var totalRows = Math.ceil(totalOriginalItems / itemsPerRow);

        var scrollPosition = 0;
        var isScrolling = true;
        var animationInProgress = false;
        var scrollInterval;
        var hasStarted = false; // 标记是否已经开始滚动

        function scrollNext() {
            if (!isScrolling || animationInProgress) return;

            animationInProgress = true;

            // 如果是第一次滚动，先等待一小段时间确保DOM稳定
            if (!hasStarted) {
                hasStarted = true;
                setTimeout(function() {
                    performScroll();
                }, 100);
                return;
            }

            performScroll();
        }

        function performScroll() {
            scrollPosition += rowHeight;

            // 如果滚动到了原始内容的末尾
            if (scrollPosition >= totalRows * rowHeight) {
                // 瞬间跳回开头
                $list.css('transition', 'none');
                $list.css('transform', 'translateY(0)');
                scrollPosition = 0;

                // 强制重绘后继续滚动
                setTimeout(function() {
                    $list.css('transition', 'transform 0.8s ease-in-out');
                    scrollPosition += rowHeight;
                    $list.css('transform', 'translateY(-' + scrollPosition + 'px)');

                    setTimeout(function() {
                        animationInProgress = false;
                    }, 800);
                }, 50);
            } else {
                $list.css('transform', 'translateY(-' + scrollPosition + 'px)');

                setTimeout(function() {
                    animationInProgress = false;
                }, 800);
            }
        }

        // 等待DOM完全稳定后再开始滚动
        setTimeout(function() {
            // 先设置好transition属性
            $list.css('transition', 'transform 0.8s ease-in-out');

            // 立即开始第一次滚动
            scrollNext();

            // 然后设置定时器继续滚动
            scrollInterval = setInterval(scrollNext, delay);
        }, 200); // 稍微延长等待时间确保DOM稳定

        // 鼠标悬停时暂停滚动
        $list.hover(
            function() {
                isScrolling = false;
            },
            function() {
                isScrolling = true;
            }
        );
    }

    // DOM准备好后启动滚动
    // startScroll('#purchase-list', 2000);
    // startScroll('#supply-list', 2000);
});





