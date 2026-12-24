
$(document).ready(function() {
    // Handle click on search icon
    $('.ant-input-suffix .layui-icon').on('click', function() {
        performSearch();
    });

    // Also handle Enter key press in the input field
    $('.ant-input').on('keypress', function(e) {
        if (e.which === 13) { // 13 is Enter key
            performSearch();
        }
    });

    function performSearch() {
        // Remove any existing hover classes first
        $('.title2 a, .name a').removeClass('hover');

        // Get the search term and trim whitespace
        var searchTerm = $('.ant-input').val().trim().toLowerCase();

        if (searchTerm === '') {
            return; // Don't do anything if search is empty
        }

        // Search in title2 links
        $('.title2 a').each(function() {
            // Remove content within parentheses for comparison
            var text = $(this).text().replace(/（.*?）/g, '').trim().toLowerCase();
            if (text.indexOf(searchTerm) > -1) {
                $(this).addClass('hover');
            }
        });

        // Search in name links
        $('.name a').each(function() {
            // Remove content within parentheses for comparison
            var text = $(this).text().replace(/（.*?）/g, '').trim().toLowerCase();
            if (text.indexOf(searchTerm) > -1) {
                $(this).addClass('hover');
            }
        });
    }
});

$(function () {

    $(".hjk").click(function() {
        var id = $(this).attr('data-id');
        $(".hjk").removeClass('hover');
        $(this).addClass('hover');
        var lTop = $("#k100"+id).offset().top;
        $('.title2 a').css({'color':'#000'})
        $("#k100"+id+' .title2 a').css({'color':'#0094e8'})

        $('html, body').animate({scrollTop: lTop-10}, 200); // 添加平滑滚动效果
    });

// 预先定义CSS类
    var fixedStoreClass = 'fixed-store';
    var normalStoreClass = 'normal-store';
    var normalStoreClass2 = 'normal-store2';

// 使用requestAnimationFrame优化性能
    var ticking = false;
    var storeElement = $(".zm-store-l");
    var storeTopOffset = storeElement.offset().top;
    var ltop =  $(".rmore").offset().top;
    var h =$(".zm-store-r").height();
    var kh =$(".zm-store-l-cate").height();
    var magtop = (h-kh)*1;


    $(window).scroll(function() {
        if (!ticking) {
            window.requestAnimationFrame(function() {
                var scrollTop = $(window).scrollTop();


                if (scrollTop < (storeTopOffset - 20)) {
                    storeElement.css({'margin-top':0})
                    storeElement.removeClass(normalStoreClass2);
                    storeElement.removeClass(fixedStoreClass).addClass(normalStoreClass);
                }
                else if (scrollTop >= (storeTopOffset - 20) && scrollTop < (ltop - 966)) {
                    storeElement.css({'margin-top':0})
                    storeElement.removeClass(normalStoreClass2);
                    storeElement.addClass(fixedStoreClass).removeClass(normalStoreClass);
                }
                else {
                    storeElement.removeClass(fixedStoreClass).addClass(normalStoreClass2);
                    storeElement.css({'margin-top':magtop+'px'})

                }




                ticking = false;
            });
            ticking = true;
        }
    });

// 处理窗口大小变化时重新计算位置
    $(window).resize(function() {
        storeTopOffset = storeElement.offset().top;
    });







})


$(document).ready(function() {
    // 保存原始内容
    const originalHtml = $('#descs').html();
    const originalTotalCount = 12458;

    // 初始化计数
    updateCounts(originalTotalCount, originalTotalCount);

    // 搜索功能
    $('#searchInput').on('input', function() {
        const searchText = $(this).val().trim().toUpperCase();

        if (searchText === '') {
            resetSearch();
            return;
        }

        // 恢复原始内容
        $('#descs').html(originalHtml);

        let totalMatches = 0;
        let visibleCategories = 0;

        // 搜索并高亮
        $('.zm-box').each(function() {
            const $box = $(this);
            let categoryMatches = 0;

            // 搜索类别标题
            const categoryTitle = $box.find('.title2 a').text();
            const titleMatch = categoryTitle.includes(searchText);

            // 搜索子项
            $box.find('.name a').each(function() {
                const $link = $(this);
                const linkText = $link.find('span').text();

                if (linkText.includes(searchText)) {
                    categoryMatches++;
                    // 高亮匹配文本
                    const regex = new RegExp(searchText, 'g');
                    const highlightedText = linkText.replace(regex, '<span class="highlight">$&</span>');
                    $link.find('span').html(highlightedText);
                } else {
                    // 如果不匹配，隐藏该项
                    $link.hide();
                }
            });

            // 更新类别计数
            if (titleMatch || categoryMatches > 0) {
                totalMatches += categoryMatches;
                visibleCategories++;

                // 高亮类别标题
                if (titleMatch) {
                    const regex = new RegExp(searchText, 'g');
                    const originalTitle = $box.find('.title2 a').text();
                    const highlightedTitle = originalTitle.replace(regex, '<span class="highlight">$&</span>');
                    $box.find('.title2 a').html(highlightedTitle);
                }
            } else {
                // 如果没有匹配项，隐藏整个类别
                $box.hide();
            }
        });

        // 如果没有搜索结果
        if (visibleCategories === 0) {
            $('#descs').html('<div class="no-results"><i class="fa fa-search"></i>没有找到匹配的结果</div>');
            updateCounts(originalTotalCount, 0);
        } else {
            updateCounts(originalTotalCount, totalMatches);
        }
    });

    // 重置按钮
    $('#resetButton').click(function() {
        resetSearch();
    });

    // 重置搜索函数
    function resetSearch() {
        $('#searchInput').val('');
        $('#descs').html(originalHtml);
        updateCounts(originalTotalCount, originalTotalCount);
    }

    // 更新计数函数
    function updateCounts(total, filtered) {
        $('#total-count').text(total.toLocaleString());
        $('#shown-count').text(total.toLocaleString());
        $('#filtered-count').text(filtered.toLocaleString());
    }
});

