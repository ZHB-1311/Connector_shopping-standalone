$(function() {
    // 初始化layui
    layui.use(['laytpl', 'laypage', 'element'], function() {
        var laytpl = layui.laytpl;
        var laypage = layui.laypage;
        var element = layui.element;

        var currentPage = 1;
        var limit = 8;
        var currentTimeId = dtime(); // 当前选中的场次ID
        var allTimeSlots = []; // 所有场次数据
        var currentTimeSlotIndex = 0; // 当前场次的索引

        // 1. 获取所有场次数据
        function getAllTimeSlots() {
            $.ajax({
                url: '/addons/seckill/index.index/getAllSeckillTimes',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        allTimeSlots = res.data;

                        // 根据当前时间找到对应的场次
                        findCurrentTimeSlot();

                        renderTimeTabs();
                        loadSeckillGoods(currentTimeId, 1);
                    }
                },
                error: function() {
                    console.error('获取场次数据失败');
                }
            });
        }

        // 查找当前时间对应的场次
        function findCurrentTimeSlot() {
            if (allTimeSlots.length === 0) return;

            // 获取当前时间
            var now = new Date();
            var currentHour = now.getHours();
            var currentMinutes = now.getMinutes();

            // 遍历所有场次，找到当前时间所在的场次
            for (var i = 0; i < allTimeSlots.length; i++) {
                var slot = allTimeSlots[i];
                var startHour = slot.start_hour;
                var endHour = startHour + slot.continue_hour;

                // 判断当前时间是否在该场次内
                if (currentHour >= startHour && currentHour < endHour) {
                    currentTimeId = slot.id;
                    currentTimeSlotIndex = i;
                    return;
                }
            }

            // 如果没有找到，默认使用第一个场次
            currentTimeId = allTimeSlots[0].id;
            currentTimeSlotIndex = 0;
        }

        // 判断场次状态：1-未开始，2-进行中，3-已结束
        function getTimeSlotStatus(timeSlot) {
            var now = new Date();
            var currentHour = now.getHours();
            var currentMinutes = now.getMinutes();
            var currentTimeInMinutes = currentHour * 60 + currentMinutes;

            var startTimeInMinutes = timeSlot.start_hour * 60;
            var endTimeInMinutes = (timeSlot.start_hour + timeSlot.continue_hour) * 60;

            if (currentTimeInMinutes < startTimeInMinutes) {
                return 1; // 未开始
            } else if (currentTimeInMinutes >= startTimeInMinutes && currentTimeInMinutes < endTimeInMinutes) {
                return 2; // 进行中
            } else {
                return 3; // 已结束
            }
        }

        // 2. 渲染时间标签页
        function renderTimeTabs() {
            if (allTimeSlots.length === 0) return;

            var tabHtml = '';
            var contentHtml = '';

            allTimeSlots.forEach(function(timeSlot, index) {
                // 获取场次状态
                var status = getTimeSlotStatus(timeSlot);

                // 判断是否是当前活跃的标签
                var isActive = timeSlot.id == currentTimeId ? 'active' : '';

                // 根据状态添加不同的class
                var statusClass = '';
                switch(status) {
                    case 1: // 未开始
                        statusClass = 'future';
                        break;
                    case 2: // 进行中
                        statusClass = 'ongoing';
                        break;
                    case 3: // 已结束
                        statusClass = 'ended';
                        break;
                }

                var hour = timeSlot.start_hour < 10 ? '0' + timeSlot.start_hour : timeSlot.start_hour;
                var endHour = timeSlot.start_hour + timeSlot.continue_hour;
                endHour = endHour < 10 ? '0' + endHour : endHour;

                // 标签页头部
                tabHtml += '<li class="nav-item">' +
                    '<a class="nav-link ' + isActive + ' ' + statusClass + '" ' +
                    'data-time-id="' + timeSlot.id + '" ' +
                    'data-start-hour="' + timeSlot.start_hour + '" ' +
                    'data-end-hour="' + endHour + '" ' +
                    'data-status="' + status + '" ' +
                    'data-index="' + index + '" ' +
                    'id="tab-' + timeSlot.id + '" href="javascript:;" ' +
                    'onclick="switchSeckillTime(' + timeSlot.id + ', ' + index + ', this)">' +
                    '<div class="time-range">' + hour + ':00-' + endHour + ':00</div>' +
                    '<div class="status-text">' + getStatusText(status) + '</div>' +
                    '</a>' +
                    '</li>';

                // 标签页内容区域
                var isContentActive = timeSlot.id == currentTimeId ? 'show active' : '';
                contentHtml += '<div class="tab-pane fade ' + isContentActive + '" ' +
                    'id="content-' + timeSlot.id + '" role="tabpanel" aria-labelledby="tab-' + timeSlot.id + '">' +
                    '<div class="time-countdown" id="countdown-' + timeSlot.id + '">' +
                    '<span class="countdown-title"></span>' +
                    '<span class="hour">00</span>:<span class="minutes">00</span>:<span class="seconds">00</span>' +
                    '</div>' +
                    '</div>';
            });

            $('#seckillTabs').html(tabHtml);
            $('#seckillContent').html(contentHtml);

            // 为每个场次启动倒计时
            allTimeSlots.forEach(function(timeSlot) {
                startCountdown(timeSlot);
            });

            // 初始化键盘导航
            initKeyboardNavigation();
        }

        // 获取状态文本
        function getStatusText(status) {
            switch(status) {
                case 1: return '未开始';
                case 2: return '进行中';
                case 3: return '已结束';
                default: return '';
            }
        }

        // 3. 开始倒计时
        function startCountdown(timeSlot) {
            updateCountdown(timeSlot);

            // 每秒更新倒计时
            var intervalId = setInterval(function() {
                updateCountdown(timeSlot);
            }, 1000);

            // 存储interval ID，以便清理
            timeSlot.intervalId = intervalId;
        }

        // 4. 更新倒计时显示
        function updateCountdown(timeSlot) {
            var now = new Date();
            var currentHour = now.getHours();
            var currentMinutes = now.getMinutes();
            var currentSeconds = now.getSeconds();
            var currentTimeInMinutes = currentHour * 60 + currentMinutes;

            var startTimeInMinutes = timeSlot.start_hour * 60;
            var endTimeInMinutes = (timeSlot.start_hour + timeSlot.continue_hour) * 60;
            var status = getTimeSlotStatus(timeSlot);

            var $countdown = $('#countdown-' + timeSlot.id);
            var $title = $countdown.find('.countdown-title');

            // 清除之前的倒计时
            if (timeSlot.intervalId && (status === 3 || (status === 1 && currentTimeInMinutes >= endTimeInMinutes))) {
                clearInterval(timeSlot.intervalId);
                timeSlot.intervalId = null;
            }

            switch(status) {
                case 1: // 未开始：显示距离开始的倒计时
                    var startTime = new Date();
                    startTime.setHours(timeSlot.start_hour, 0, 0, 0);

                    // 如果开始时间在今天已经过去，设置为明天
                    if (startTime <= now) {
                        startTime.setDate(startTime.getDate() + 1);
                    }

                    var timeDiff = startTime - now;
                    updateCountdownDisplay(timeSlot.id, timeDiff, '距离开始：');
                    $title.text('距离开始：');
                    break;

                case 2: // 进行中：显示距离结束的倒计时
                    var endTime = new Date();
                    endTime.setHours(timeSlot.start_hour + timeSlot.continue_hour, 0, 0, 0);

                    // 如果结束时间在今天已经过去，设置为明天
                    if (endTime <= now) {
                        endTime.setDate(endTime.getDate() + 1);
                    }

                    var timeDiff = endTime - now;
                    updateCountdownDisplay(timeSlot.id, timeDiff, '距离结束：');
                    $title.text('距离结束：');

                    // 如果倒计时结束，切换到下一个场次
                    if (timeDiff <= 0 && timeSlot.id == currentTimeId) {
                        autoSwitchToNextSlot();
                    }
                    break;

                case 3: // 已结束
                    updateCountdownDisplay(timeSlot.id, 0, '已结束');
                    $title.text('已结束');
                    $('#countdown-' + timeSlot.id + ' .hour, #countdown-' + timeSlot.id + ' .minutes, #countdown-' + timeSlot.id + ' .seconds').text('00');
                    break;
            }
        }

        // 更新倒计时显示
        function updateCountdownDisplay(timeId, timeDiff, title) {
            if (timeDiff <= 0) {
                $('#countdown-' + timeId + ' .hour').text('00');
                $('#countdown-' + timeId + ' .minutes').text('00');
                $('#countdown-' + timeId + ' .seconds').text('00');
                return;
            }

            var hours = Math.floor(timeDiff / (1000 * 60 * 60));
            var minutes = Math.floor((timeDiff % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((timeDiff % (1000 * 60)) / 1000);

            $('#countdown-' + timeId + ' .hour').text(hours.toString().padStart(2, '0'));
            $('#countdown-' + timeId + ' .minutes').text(minutes.toString().padStart(2, '0'));
            $('#countdown-' + timeId + ' .seconds').text(seconds.toString().padStart(2, '0'));
        }

        // 自动切换到下一个场次
        function autoSwitchToNextSlot() {
            if (allTimeSlots.length <= 1) return;

            // 找到下一个进行中或未开始的场次
            for (var i = currentTimeSlotIndex + 1; i < allTimeSlots.length; i++) {
                var slot = allTimeSlots[i];
                var status = getTimeSlotStatus(slot);
                if (status !== 3) { // 不是已结束的状态
                    switchSeckillTime(slot.id, i, null);
                    return;
                }
            }

            // 如果后面没有，从头开始找
            for (var i = 0; i < currentTimeSlotIndex; i++) {
                var slot = allTimeSlots[i];
                var status = getTimeSlotStatus(slot);
                if (status !== 3) {
                    switchSeckillTime(slot.id, i, null);
                    return;
                }
            }
        }

        // 5. 切换场次
        window.switchSeckillTime = function(timeId, index, obj) {
            // 更新当前场次信息
            currentTimeId = timeId;
            currentTimeSlotIndex = index;
            currentPage = 1;

            // 更新标签激活状态
            $(".nav-link").removeClass('active');
            if (obj) {
                $(obj).addClass('active');
            } else {
                $('#tab-' + timeId).addClass('active');
            }

            // 更新内容区域激活状态
            $(".tab-pane").removeClass('show active');
            $('#content-' + timeId).addClass('show active');

            // 加载商品
            loadSeckillGoods(timeId, 1);

            // 焦点管理
            if (obj) {
                $(obj).focus();
            }
        };

        // 6. 加载秒杀商品
        function loadSeckillGoods(timeId, page) {
            $.ajax({
                url: '/addons/seckill/index.index/getSeckillListByTime',
                type: 'GET',
                data: {
                    seckill_time_id: timeId,
                    page: page,
                    limit: limit
                },
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        renderGoodsList(res.data.list);
                        if (res.data.total > 0) {
                            renderPagination(res.data.total, page);
                        } else {
                            $('#pages').hide();
                        }
                    }
                },
                error: function() {
                    console.error('加载商品失败');
                    $('#goods-content').html('<div class="col-12 text-center py-5"><p style="color: #999;">加载商品失败，请稍后重试</p></div>');
                }
            });
        }

        // 7. 渲染商品列表
        function renderGoodsList(data) {
            var getTpl = document.getElementById('goodsTpl').innerHTML;
            laytpl(getTpl).render({
                data: data
            }, function(html) {
                $('#goods-content').html(html);
                element.render('progress');

                // 如果没有商品
                if (!data || data.length === 0) {
                    $('#goods-content').html('<div class="col-12 text-center py-5"><p style="color: #999;">该时段暂无秒杀商品</p></div>');
                }
            });
        }

        // 8. 渲染分页
        function renderPagination(total, curr) {
            $('#pages').show();
            laypage.render({
                elem: 'pages',
                count: total,
                curr: curr,
                limit: limit,
                layout: ['count', 'prev', 'page', 'next'],
                jump: function(obj, first) {
                    if (!first) {
                        currentPage = obj.curr;
                        loadSeckillGoods(currentTimeId, obj.curr);
                    }
                }
            });
        }

        // 9. 初始化键盘导航
        function initKeyboardNavigation() {
            $(document).on('keydown', function(e) {
                // 如果焦点在可输入元素上，不处理
                if ($(e.target).is('input, textarea, select, [contenteditable]')) {
                    return;
                }

                // 左箭头：切换到上一个场次
                if (e.keyCode === 37) {
                    e.preventDefault();
                    var prevIndex = (currentTimeSlotIndex - 1 + allTimeSlots.length) % allTimeSlots.length;
                    var prevSlot = allTimeSlots[prevIndex];
                    switchSeckillTime(prevSlot.id, prevIndex, $('#tab-' + prevSlot.id)[0]);
                }

                // 右箭头：切换到下一个场次
                if (e.keyCode === 39) {
                    e.preventDefault();
                    var nextIndex = (currentTimeSlotIndex + 1) % allTimeSlots.length;
                    var nextSlot = allTimeSlots[nextIndex];
                    switchSeckillTime(nextSlot.id, nextIndex, $('#tab-' + nextSlot.id)[0]);
                }

                // Tab键（需要阻止默认行为）
                if (e.keyCode === 9) {
                    e.preventDefault();
                    var newIndex;
                    if (e.shiftKey) { // Shift+Tab 向左
                        newIndex = (currentTimeSlotIndex - 1 + allTimeSlots.length) % allTimeSlots.length;
                    } else { // Tab 向右
                        newIndex = (currentTimeSlotIndex + 1) % allTimeSlots.length;
                    }
                    var newSlot = allTimeSlots[newIndex];
                    switchSeckillTime(newSlot.id, newIndex, $('#tab-' + newSlot.id)[0]);
                }
            });
        }

        // 定位当前时间段
        function dtime() {
            // 获取当前小时
            var currentHour = new Date().getHours();

            // 根据小时返回对应的场次ID
            if (currentHour >= 0 && currentHour < 8) {
                return 1;  // 0-8点场
            } else if (currentHour >= 8 && currentHour < 10) {
                return 2;  // 8-10点场
            } else if (currentHour >= 10 && currentHour < 12) {
                return 3;  // 10-12点场
            } else if (currentHour >= 12 && currentHour < 14) {
                return 4;  // 12-14点场
            } else if (currentHour >= 14 && currentHour < 16) {
                return 5;  // 14-16点场
            } else if (currentHour >= 16 && currentHour < 18) {
                return 6;  // 16-18点场
            } else if (currentHour >= 18 && currentHour < 20) {
                return 7;  // 18-20点场
            } else if (currentHour >= 20 && currentHour < 24) {
                return 8;  // 20-24点场
            } else {
                return 1;
            }
        }

        // 初始化
        getAllTimeSlots();

        // 每分钟检查一次是否需要切换场次
        setInterval(function() {
            if (allTimeSlots.length > 0) {
                var now = new Date();
                var currentSlot = allTimeSlots[currentTimeSlotIndex];
                var status = getTimeSlotStatus(currentSlot);

                // 如果当前场次已结束，自动切换到下一个
                if (status === 3) {
                    autoSwitchToNextSlot();
                }
            }
        }, 60000); // 每分钟检查一次
    });
});