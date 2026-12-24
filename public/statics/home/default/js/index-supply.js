(function($) {
    'use strict';

    // ========== 配置 ==========
    const CONFIG = {
        refreshInterval: 30000,      // 仪表板刷新间隔30秒
        noticeInterval: 8000,        // 通知轮播间隔8秒
        chartColors: {
            primary: '#4a6baf',
            secondary: '#3498db',
            success: '#4CAF50',
            warning: '#FF9800',
            danger: '#F44336',
            info: '#2196F3'
        },
        apiEndpoints: {
            dashboard: '/index/supply/dashboardData',
            getIntelligenceDetail: '/index/supply/getIntelligenceDetail',
            supplierRanking: '/index/supply/getSupplierRanking',
            categoryHotRank: '/index/supply/categoryHotRank', // 修正接口名称
            marketIntelligence: '/index/supply/marketIntelligence',
            personalizedRecommendations: '/index/supply/personalizedRecommendations',
            search: '/index/supply/search',
            compareProducts: '/index/supply/compareProducts',
            analyzeProcurement: '/index/supply/analyzeProcurement',
            bulkNegotiation: '/index/supply/bulkNegotiation',
            getPriceTrend: '/index/supply/getPriceTrend',
            applySample: '/index/supply/applySample',
            quickQuote: '/index/supply/quickQuote',
            getCommunityPosts: '/index/supply/getCommunityPosts',
            createCommunityPostx: '/index/supply/createCommunityPost',
            getCollaborationBoard: '/index/supply/getCollaborationBoard',
            getNotifications: '/index/supply/getNotifications',
            getRiskAssessment: '/index/supply/getRiskAssessment',
            getNews: '/index/supply/getNews',
            getPostDetail:'/index/supply/getPostDetail',
            replyToReply: '/index/supply/replyToReply',



        }
    };

    // ========== 全局状态管理 ==========
    const GlobalState = {
        compareList: [],             // 对比产品列表
        selectedProducts: new Set(), // 选中的产品ID
        notifications: [],           // 通知列表
        userPreferences: {},         // 用户偏好
        searchHistory: [],           // 搜索历史
        isInitialized: false,        // 初始化状态
        userId: null,                // 用户ID
        realData: {                  // 真实数据缓存
            dashboard: null,
            supplierRanking: null,
            categoryHotRank: null,
            marketIntelligence: null,
            personalizedRecommendations: null
        }
    };

    // ========== API请求工具 ==========
    class ApiClient {
        static async request(endpoint, data = {}, method = 'GET') {
            // 如果传入的是URL字符串，直接使用
            let url = endpoint;

            // 如果传入的是配置键名，获取对应的URL
            if (CONFIG.apiEndpoints[endpoint]) {
                url = CONFIG.apiEndpoints[endpoint];
            }

            // 处理GET请求的URL参数
            let requestUrl = url;
            if (method === 'GET' && Object.keys(data).length > 0) {
                const params = new URLSearchParams(data);
                requestUrl += (url.includes('?') ? '&' : '?') + params.toString();
            }

            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };

            if (method === 'POST') {
                options.body = JSON.stringify(data);
            }

            try {
                const response = await fetch(requestUrl, options);

                if (!response.ok) {
                    throw new Error(`HTTP错误: ${response.status}`);
                }

                const result = await response.json();

                if (result.code === 1) {
                    return result.data;
                } else {
                    throw new Error(result.msg || '请求失败');
                }
            } catch (error) {
                console.error(`API请求失败 [${endpoint}]:`, {
                    url: requestUrl,
                    method: method,
                    error: error.message
                });
                throw error;
            }
        }

        static async get(endpoint, data = {}) {
            return this.request(endpoint, data, 'GET');
        }

        static async post(endpoint, data = {}) {
            return this.request(endpoint, data, 'POST');
        }
    }

    // ========== 核心功能类 ==========
    class EnhancedSupplyPage {
        constructor() {
            this.init();
        }

        // 初始化所有功能
        async init() {
            console.log('🚀 启动增强版供应页面...');

            // 获取用户ID
            this.getUserId();

            // 检测必需库
            this.checkDependencies();

            // 初始化模块
            this.initModules();

            // 绑定全局事件
            this.bindGlobalEvents();

            // 启动定时任务
            this.startTimers();

            // 加载初始数据
            await this.loadInitialData();

            console.log('✅ 增强版供应页面初始化完成');
            GlobalState.isInitialized = true;
        }

        // 从session获取用户ID
        getUserId() {
            try {
                // 尝试从多个来源获取用户ID
                if (typeof window.home_user_id !== 'undefined') {
                    GlobalState.userId = window.home_user_id;
                    console.log('从全局变量获取用户ID:', GlobalState.userId);
                } else if ($('#userIdField').length) {
                    GlobalState.userId = $('#userIdField').val();
                    console.log('从隐藏字段获取用户ID:', GlobalState.userId);
                } else {
                    // 从URL或cookie中提取
                    const userId = this.extractUserIdFromCookie();
                    if (userId) {
                        GlobalState.userId = userId;
                        console.log('从Cookie获取用户ID:', GlobalState.userId);
                    }
                }
            } catch (e) {
                console.warn('获取用户ID失败:', e);
            }
        }

        extractUserIdFromCookie() {
            const cookies = document.cookie.split(';');
            for (let cookie of cookies) {
                const [name, value] = cookie.trim().split('=');
                if (name.includes('user_id') || name.includes('uid')) {
                    return parseInt(value);
                }
            }
            return null;
        }

        // 检测依赖
        checkDependencies() {
            const missing = [];

            if (typeof $ === 'undefined') missing.push('jQuery');
            if (typeof Chart === 'undefined') missing.push('Chart.js');
            if (typeof layui === 'undefined') missing.push('LayUI');

            if (missing.length > 0) {
                console.warn('⚠️ 缺少依赖库:', missing.join(', '));
                this.showMessage(`缺少必要依赖库: ${missing.join(', ')}`, 'warning');
            }
        }

        // 初始化各个模块
        initModules() {
            this.initBasicFunctions();
            this.initCompareSystem();
            this.initSearchAndFilter();
            this.initDashboard();
            this.initRankings();
            this.initTools();
            this.initNotifications();
            this.initCharts();
            this.initPersonalizedFeatures();
            this.initRiskAssessment();
            this.initMarketIntelligence();
            this.initCommunityFeatures();
            //  this.initCollaborationBoard();
            this.initPerformanceTracking();
        }

        // ========== 1. 基础功能 ==========
        initBasicFunctions() {
            console.log('🔧 初始化基础功能...');

            // 滚动列表
            this.initScrollLists();

            // 模态框
            this.initModal();

            // 分类联动
            this.initCategorySelect();

            // 返回顶部
            this.initScrollToTop();

            // 键盘快捷键
            this.initKeyboardShortcuts();
        }

        initScrollLists() {
            console.log('初始化滚动列表...');

            const initScroll = (id) => {
                const _i = document.getElementById(id);
                const _i_c = document.getElementById(id + '_cp');
                let containerId;

                if (id === 'item1') containerId = 'liScroll1';
                else if (id === 'item') containerId = 'liScroll';
                else return;

                const _o = document.getElementById(containerId);
                if (!_o || !_i) return;

                _i_c.innerHTML = _i.innerHTML;
                const speed = 40;
                let MyMar;

                function qMarquee() {
                    if (_i.offsetHeight - _o.scrollTop <= 0) {
                        _o.scrollTop = 0;
                    } else {
                        _o.scrollTop++;
                    }
                }

                MyMar = setInterval(qMarquee, speed);
                _o.onmouseover = () => clearInterval(MyMar);
                _o.onmouseout = () => MyMar = setInterval(qMarquee, speed);
            };

            // 延迟执行确保DOM加载完成
            setTimeout(() => {
                initScroll('item1');
                initScroll('item');
            }, 500);
        }

        initModal() {
            // 打开弹窗
            $(document).on('click', '#open-modal', (e) => {
                e.preventDefault();
                e.stopPropagation();
                $('#modal').fadeIn();
            });

            // 关闭弹窗
            $('.modal-close').on('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                $('#modal').fadeOut();
            });

            // 点击外部关闭
            $(document).on('click', (e) => {
                if ($('#modal').is(':visible') &&
                    !$(e.target).closest('.modal-content').length &&
                    !$(e.target).is('#open-modal')) {
                    $('#modal').fadeOut();
                }
            });

            // 阻止弹窗内容内的点击冒泡
            $('.modal-content').on('click', (e) => {
                e.stopPropagation();
            });
        }

        initCategorySelect() {
            $("#parent_id").on('change', function() {
                var parentId = $(this).val();
                var $subCategory = $("#category_id");

                if (parentId) {
                    $subCategory.prop("disabled", true).html('<option value="">加载中...</option>');

                    // 从后端获取分类数据
                    $.ajax({
                        url: '/index/supply/getSubCategories',
                        type: 'POST',
                        data: { parent_id: parentId },
                        dataType: 'json',
                        success: function(res) {
                            if (res.code === 1) {
                                let options = '<option value="">请选择二级分类...</option>';
                                res.data.forEach(item => {
                                    options += `<option value="${item.id}">${item.name}</option>`;
                                });
                                $subCategory.html(options).prop("disabled", false);
                            } else {
                                $subCategory.html('<option value="">加载失败</option>').prop("disabled", false);
                            }
                        },
                        error: function() {
                            $subCategory.html('<option value="">加载失败</option>').prop("disabled", false);
                        }
                    });
                } else {
                    $subCategory.html('<option value="">请先选择一级分类</option>').prop("disabled", true);
                }
            });
        }

        initScrollToTop() {
            $('.go-top').on('click', () => {
                $('html, body').animate({ scrollTop: 0 }, 800, 'swing');
            });

            $(window).on('scroll', () => {
                if ($(this).scrollTop() > 300) {
                    $('.go-top').fadeIn();
                } else {
                    $('.go-top').fadeOut();
                }
            });
        }

        initKeyboardShortcuts() {
            $(document).on('keydown', (e) => {
                // Esc 关闭所有模态框
                if (e.key === 'Escape') {
                    $('.modal-overlay, .notification-panel').fadeOut();
                }

                // Ctrl + F 聚焦搜索框
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    $('#searchInput').focus();
                }

                // Ctrl + C 打开计算器
                if (e.ctrlKey && e.key === 'c') {
                    e.preventDefault();
                    $('#toggleCalculatorBtn').click();
                }
            });
        }

        // ========== 2. 对比系统 ==========
        initCompareSystem() {
            console.log('🔍 初始化对比系统...');

            // 绑定事件
            $('#compareBtn').on('click', () => this.showCompareDialog());
            $('#clearCompareBtn').on('click', () => this.clearCompareList());

            // 为现有产品添加选择框
            this.addProductCheckboxes();

            // 监听选择变化
            $(document).on('change', '.select-product', (e) => {
                this.toggleProductForCompare(e.target);
            });

            // 加载存储的对比列表
            this.loadCompareListFromStorage();

            // 初始化拖放对比
            this.initDragAndDropCompare();
        }

        addProductCheckboxes() {
            $('.product-card, .recommendation-card').each((index, card) => {
                const $card = $(card);
                if (!$card.find('.select-checkbox').length) {
                    const productId = $card.data('id') || `product-${index}`;
                    $card.attr('data-id', productId);
                    $card.prepend(`
                        <div class="select-checkbox">
                            <input type="checkbox" class="select-product" data-id="${productId}">
                        </div>
                    `);
                }
            });
        }

        toggleProductForCompare(checkbox) {
            const $checkbox = $(checkbox);
            const productId = $checkbox.data('id');
            const $card = $checkbox.closest('.product-card, .recommendation-card');

            if ($checkbox.is(':checked')) {
                // 添加到对比列表
                const product = {
                    id: productId,
                    name: $card.find('.product-title, .recommendation-card h4').text().trim() || `产品${productId}`,
                    price: $card.find('.product-price, .stat-value').first().text().trim() || '面议',
                    element: $card
                };

                GlobalState.compareList.push(product);
                GlobalState.selectedProducts.add(productId);
                $card.addClass('selected-for-compare');
            } else {
                // 从对比列表移除
                GlobalState.compareList = GlobalState.compareList.filter(item => item.id !== productId);
                GlobalState.selectedProducts.delete(productId);
                $card.removeClass('selected-for-compare');
            }

            // 更新对比栏
            this.updateCompareBar();

            // 保存到本地存储
            this.saveCompareListToStorage();

            // 触发对比列表更新事件
            $(document).trigger('compareListUpdated');
        }

        updateCompareBar() {
            const count = GlobalState.compareList.length;
            const total = this.calculateCompareTotal();

            $('#compareCount').text(count);
            $('#compareBtnCount').text(count);

            if (total > 0) {
                $('#compareTotal').html(`总计: <strong style="color: #d14343;">¥${total.toLocaleString()}</strong>`);
            } else {
                $('#compareTotal').empty();
            }

            if (count > 0) {
                $('#compareBar').fadeIn();
            } else {
                $('#compareBar').fadeOut();
            }
        }

        calculateCompareTotal() {
            return GlobalState.compareList.reduce((total, item) => {
                const priceStr = item.price.replace(/[^0-9.]/g, '');
                const price = parseFloat(priceStr) || 0;
                return total + price;
            }, 0);
        }

        async showCompareDialog() {
            if (GlobalState.compareList.length < 2) {
                this.showMessage('请至少选择2个产品进行对比', 'warning');
                return;
            }

            try {
                const productIds = GlobalState.compareList.map(p => p.id);
                const comparisonData = await ApiClient.post('compareProducts', {
                    product_ids: productIds
                });

                const content = this.generateCompareTable(comparisonData.products, comparisonData.analysis);

                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 1,
                        title: '产品对比分析',
                        area: ['95%', '85%'],
                        content: content,
                        btn: ['导出对比结果', '分享对比', '关闭'],
                        btn1: () => {
                            this.exportCompareResults(comparisonData);
                        },
                        btn2: () => {
                            this.shareCompareResults(comparisonData);
                        }
                    });
                } else {
                    const win = window.open('', '_blank');
                    win.document.write(content);
                    win.document.close();
                }

            } catch (error) {
                this.showMessage('对比数据获取失败: ' + error.message, 'error');
            }
        }

        generateCompareTable(products, analysis) {
            let html = `
                <div style="padding: 20px; overflow-x: auto;">
                    <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 6px;">
                        <h5 style="margin-top: 0; color: #4a6baf;">对比分析总结</h5>
                        <p>${analysis.summary || '基于所选产品的详细对比分析'}</p>
                    </div>
                    <table style="width: 100%; border-collapse: collapse;" class="compare-table">
                        <thead>
                            <tr>
                                <th style="padding: 12px; border: 1px solid #ddd; background: #f5f5f5; text-align: center;">对比项目</th>
            `;

            products.forEach((product, index) => {
                const bgColor = index % 2 === 0 ? '#e8f5e9' : '#fff3e0';
                html += `<th style="padding: 12px; border: 1px solid #ddd; background: ${bgColor}; text-align: center;">${product.title}</th>`;
            });

            html += `
                            </tr>
                        </thead>
                        <tbody>
            `;

            // 基础信息
            const baseSpecs = [
                { label: '价格', key: 'price' },
                { label: '单位', key: 'unit' },
                { label: '品牌', key: 'brand' },
                { label: '型号', key: 'model' },
                { label: '供应商', key: 'supplier.name' },

                { label: '所在地', key: 'supplier.location' }
            ];

            baseSpecs.forEach(spec => {
                html += `<tr>`;
                html += `<td style="padding: 12px; border: 1px solid #ddd; background: #f8f9fa; font-weight: 500;">${spec.label}</td>`;

                products.forEach(product => {
                    const value = this.getNestedValue(product, spec.key);
                    let cellStyle = 'padding: 12px; border: 1px solid #ddd;';

                    // 为最佳值添加高亮
                    if (spec.key === 'price') {
                        const prices = products.map(p => {
                            const priceStr = String(p.price || '0').replace(/[^0-9.]/g, '');
                            return parseFloat(priceStr) || 0;
                        }).filter(p => p > 0);

                        if (prices.length > 0) {
                            const minPrice = Math.min(...prices);
                            const currentPrice = parseFloat(String(value || '0').replace(/[^0-9.]/g, '')) || 0;

                            if (currentPrice === minPrice && currentPrice > 0) {
                                cellStyle += 'background: #e8f5e9; color: #2e7d32; font-weight: bold;';
                            }
                        }
                    }

                    html += `<td style="${cellStyle}">${value || '--'}</td>`;
                });

                html += `</tr>`;
            });

            // 库存信息
            html += `<tr><td colspan="${products.length + 1}" style="padding: 12px; border: 1px solid #ddd; background: #f0f8ff; font-weight: 600;">库存与交货</td></tr>`;

            const stockSpecs = [
                { label: '库存数量', key: 'stock.quantity' },
                { label: '库存状态', key: 'stock.status' },
                { label: '最小起订量', key: 'stock.moq' },
                { label: '交货时间', key: 'delivery.time' },
                { label: '运输方式', key: 'delivery.method' }
            ];

            stockSpecs.forEach(spec => {
                html += `<tr>`;
                html += `<td style="padding: 12px; border: 1px solid #ddd; background: #f8f9fa; font-weight: 500;">${spec.label}</td>`;

                products.forEach(product => {
                    const value = this.getNestedValue(product, spec.key);
                    html += `<td style="padding: 12px; border: 1px solid #ddd;">${value || '--'}</td>`;
                });

                html += `</tr>`;
            });

            // 样品支持
            html += `<tr><td colspan="${products.length + 1}" style="padding: 12px; border: 1px solid #ddd; background: #f0f8ff; font-weight: 600;">样品与服务</td></tr>`;

            const sampleSpecs = [
                { label: '样品支持', key: 'sample.support' },
                { label: '样品费用', key: 'sample.cost' },
                { label: '质量认证', key: 'certifications' },
                { label: '匹配分数', key: 'match_score' }
            ];

            sampleSpecs.forEach(spec => {
                html += `<tr>`;
                html += `<td style="padding: 12px; border: 1px solid #ddd; background: #f8f9fa; font-weight: 500;">${spec.label}</td>`;

                products.forEach(product => {
                    let value = this.getNestedValue(product, spec.key);

                    if (spec.key === 'sample.support') {
                        value = value ? '支持' : '不支持';
                    } else if (spec.key === 'certifications') {
                        value = Array.isArray(value) ? value.join(', ') : value;
                    } else if (spec.key === 'match_score') {
                        value = value ? `${value}%` : '--';
                    }

                    html += `<td style="padding: 12px; border: 1px solid #ddd;">${value || '--'}</td>`;
                });

                html += `</tr>`;
            });

            // 操作行
            html += `
                        <tr>
                            <td style="padding: 12px; border: 1px solid #ddd; background: #f8f9fa; font-weight: 500;">操作</td>
            `;

            products.forEach(product => {
                html += `
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: center;">
                        <button class="layui-btn layui-btn-sm layui-btn-primary" onclick="enhancedSupplyPage.viewProduct('${product.id}')">
                            查看详情
                        </button>
                        <button class="layui-btn layui-btn-sm layui-btn-normal" onclick="enhancedSupplyPage.showPriceModal(${product.id},'${product.title}')">
                            立即询价
                        </button>
                    </td>
                `;
            });

            html += `
                        </tr>
                    </tbody>
                </table>
                
                <div style="margin-top: 20px; padding: 15px; background: #fff8e1; border-radius: 6px;">
                    <h5 style="color: #ff9800;">采购建议</h5>
                    <p>${analysis.recommendations || '根据对比结果，选择最适合您需求的产品'}</p>
                </div>
                
                <style>
                    .compare-table { width: 100%; border-collapse: collapse; }
                    .compare-table th, .compare-table td { border: 1px solid #ddd; }
                    .best-value { position: relative; }
                    .best-value::before { content: '★'; position: absolute; left: 5px; top: 50%; transform: translateY(-50%); color: #ffd700; }
                </style>
            </div>
            `;

            return html;
        }

        getNestedValue(obj, path) {
            return path.split('.').reduce((acc, part) => {
                return acc && typeof acc === 'object' ? acc[part] : undefined;
            }, obj);
        }

        exportCompareResults(data) {
            const table = document.querySelector('.compare-table');
            if (!table) return;

            const html = table.outerHTML;
            const blob = new Blob([`
                <html>
                    <head>
                        <title>产品对比结果_${new Date().toLocaleDateString()}</title>
                        <style>
                            body { font-family: 'Microsoft YaHei', Arial, sans-serif; padding: 20px; }
                            .compare-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                            .compare-table th, .compare-table td { border: 1px solid #ddd; padding: 10px; }
                            .compare-table th { background: #f5f5f5; }
                            .best-value { background: #e8f5e9 !important; }
                            .export-info { color: #666; font-size: 12px; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; }
                        </style>
                    </head>
                    <body>
                        <h2>产品对比结果</h2>
                        <div>导出时间: ${new Date().toLocaleString()}</div>
                        <div>对比产品数: ${data.products.length}</div>
                        <div>对比分析: ${data.analysis.summary || '详细对比分析'}</div>
                        ${html}
                        <div class="export-info">
                            导出自: 电子元器件B2B平台<br>
                            备注: ★ 标记表示该列最优值
                        </div>
                    </body>
                </html>
            `], { type: 'text/html' });

            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `产品对比_${new Date().getTime()}.html`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            this.showMessage('对比结果已导出', 'success');
        }

        shareCompareResults(data) {
            const products = data.products.map(p => p.title).join(' vs ');
            const message = `我正在对比以下电子元器件：\n${products}\n对比详情请查看：${window.location.href}`;

            if (navigator.share) {
                navigator.share({
                    title: '产品对比',
                    text: message,
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(message).then(() => {
                    this.showMessage('对比链接已复制到剪贴板', 'success');
                });
            }
        }

        clearCompareList() {
            GlobalState.compareList = [];
            GlobalState.selectedProducts.clear();
            $('.select-product').prop('checked', false);
            $('.selected-for-compare').removeClass('selected-for-compare');
            this.updateCompareBar();
            localStorage.removeItem('compareList');
            this.showMessage('对比列表已清空', 'success');
        }

        loadCompareListFromStorage() {
            try {
                const saved = localStorage.getItem('compareList');
                if (saved) {
                    const list = JSON.parse(saved);
                    GlobalState.compareList = list;
                    list.forEach(item => {
                        GlobalState.selectedProducts.add(item.id);
                        $(`.select-product[data-id="${item.id}"]`).prop('checked', true);
                        $(`.select-product[data-id="${item.id}"]`).closest('.product-card, .recommendation-card')
                            .addClass('selected-for-compare');
                    });
                    this.updateCompareBar();
                }
            } catch (e) {
                console.error('加载对比列表失败:', e);
            }
        }

        saveCompareListToStorage() {
            const simplifiedList = GlobalState.compareList.map(item => ({
                id: item.id,
                name: item.name,
                price: item.price,
                timestamp: new Date().toISOString()
            }));
            localStorage.setItem('compareList', JSON.stringify(simplifiedList));
        }

        initDragAndDropCompare() {
            if (!$('#compareBar')[0]) return;

            $('#compareBar')[0].addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
                $('#compareBar').addClass('drag-over');
            });

            $('#compareBar')[0].addEventListener('dragleave', () => {
                $('#compareBar').removeClass('drag-over');
            });

            $('#compareBar')[0].addEventListener('drop', (e) => {
                e.preventDefault();
                $('#compareBar').removeClass('drag-over');

                try {
                    const data = JSON.parse(e.dataTransfer.getData('text/plain'));
                    if (data.type === 'product') {
                        this.addProductToCompare(data.id);
                    }
                } catch (error) {
                    console.log('拖放数据格式错误');
                }
            });
        }

        addProductToCompare(productId) {
            if (!GlobalState.selectedProducts.has(productId)) {
                const $checkbox = $(`.select-product[data-id="${productId}"]`);
                if ($checkbox.length) {
                    $checkbox.prop('checked', true).trigger('change');
                    this.showMessage('产品已添加到对比列表', 'success');
                }
            }
        }

        viewProduct(productId) {
            window.location.href = `/index/supply/info?id=${productId}`;
        }

        quoteProduct(productId) {
            this.quickQuote(productId);
        }

        // ========== 3. 搜索和筛选 ==========
        initSearchAndFilter() {
            console.log('🔍 初始化搜索和筛选...');

            // 高级筛选切换
            $('#toggleFilter').on('click', () => {
                const $filterContent = $('#filterContent');
                const $arrow = $('#toggleFilter .filter-arrow');

                $filterContent.toggleClass('active');
                $arrow.html($filterContent.hasClass('active') ? '&#xe619;' : '&#xe61a;');
            });

            // 应用筛选
            $('#applyFilter').on('click', () => this.performSearchWithFilters());

            // 重置筛选
            $('#resetFilter').on('click', () => this.resetFilters());

            // 快速搜索标签
            $('.search-tag').on('click', (e) => {
                const keyword = $(e.target).data('keyword');
                $('#searchInput').val(keyword);
                this.performSearch(keyword);
            });

            // 搜索按钮
            $('#searchBtn').on('click', () => {
                const keyword = $('#searchInput').val().trim();
                if (keyword) {
                    this.performSearch(keyword);
                } else {
                    this.showMessage('请输入搜索关键词', 'warning');
                }
            });

            // 回车搜索
            $('#searchInput').on('keypress', (e) => {
                if (e.which === 13) {
                    const keyword = $(e.target).val().trim();
                    if (keyword) {
                        this.performSearch(keyword);
                    }
                }
            });

            // 排序
            $('.sort-btn').on('click', (e) => {
                e.preventDefault();
                $('.sort-btn').removeClass('active');
                $(e.target).addClass('active');

                const sortBy = $(e.target).data('sort');
                const keyword = $('#searchInput').val().trim();
                if (keyword) {
                    this.performSearch(keyword, sortBy);
                }
            });

            // 查看更多排行榜
            $('#viewMoreRanking').on('click', () => {
                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 2,
                        title: '完整供应商排行榜',
                        content: '/supply/ranking/full',
                        area: ['900px', '600px'],
                        maxmin: true
                    });
                }
            });

            // 查看更多品类
            $('#viewMoreCategories').on('click', () => {
                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 2,
                        title: '全部分类热度排行',
                        content: '/supply/category/ranking',
                        area: ['900px', '600px'],
                        maxmin: true
                    });
                }
            });
        }

        async performSearchWithFilters() {
            const keyword = $('#searchInput').val().trim();
            if (!keyword) {
                this.showMessage('请输入搜索关键词', 'warning');
                return;
            }

            const filters = this.getFilterParams();

            try {
                $('#searchBtn').html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate"></i> 搜索中...');

                const result = await ApiClient.post('search', {
                    keyword: keyword,
                    ...filters
                });

                this.displaySearchResults(result);

            } catch (error) {
                this.showMessage('搜索失败: ' + error.message, 'error');
            } finally {
                $('#searchBtn').html('<i class="layui-icon">&#xe615;</i> 搜索');
            }
        }

        getFilterParams() {
            const params = {};

            // 分类
            const category = $('#filterCategory').val();
            if (category) params.category = category;

            // 价格范围
            const minPrice = $('#minPrice').val();
            const maxPrice = $('#maxPrice').val();
            if (minPrice) params.min_price = minPrice;
            if (maxPrice) params.max_price = maxPrice;

            // 供应商等级
            const supplierLevels = [];
            $('input[name="supplierLevel"]:checked').each(function() {
                supplierLevels.push($(this).val());
            });
            if (supplierLevels.length > 0) params.supplier_levels = supplierLevels;

            // 地区
            const region = $('#filterRegion').val();
            if (region) params.region = region;

            // 库存状态
            const stockStatus = [];
            $('input[name="stockStatus"]:checked').each(function() {
                stockStatus.push($(this).val());
            });
            if (stockStatus.length > 0) params.stock_status = stockStatus;

            // 交易方式
            const tradeTypes = [];
            $('input[name="tradeType"]:checked').each(function() {
                tradeTypes.push($(this).val());
            });
            if (tradeTypes.length > 0) params.trade_types = tradeTypes;

            return params;
        }

        displaySearchResults(results) {
            if (!results || !results.list) {
                this.showMessage('未找到相关产品', 'info');
                return;
            }

            $('#resultsCount').text(results.total || results.list.length);
            $('#inStockCount').text(results.in_stock_count || 0);
            $('#resultsInfo').show();

            // 渲染搜索结果
            this.renderSearchResults(results.list);

            // 显示分页
            if (results.pages) {

                var pg ={};
                pg.totalPages =results.pages
                pg.currentPage=results.page;

                this.renderPagination(pg);
            }
            if(results.page<=1){
                this.showMessage(`找到 ${results.total || results.list.length} 个相关产品`, 'success');
            }


            // 滚动到结果区域
            $('html, body').animate({
                scrollTop: $('.search-results-info').offset().top - 100
            }, 500);
        }

        renderSearchResults(products) {
            let $container = $('.search-results-container');
            if ($container.length === 0) {
                $container = $(`
                    <div class="search-results-container">
                        <div class="results-grid" id="resultsGrid"></div>
                        <div class="result-pagination" id="resultPagination"></div>
                    </div>
                `).insertAfter('.search-results-info');
            }

            $('#resultsGrid').empty();

            products.forEach(product => {
                const isSelected = GlobalState.selectedProducts.has(product.id);
                const stockStatus = product.num > 100 ? 'in' : product.num > 0 ? 'low' : 'out';
                const stockTexts = {
                    'in': '有现货',
                    'low': '货源紧张',
                    'out': '缺货'
                };

                const html = `
                    <div class="result-item ${isSelected ? 'selected' : ''}" data-id="${product.id}">
                        <div class="compare-checkbox">
                            <input type="checkbox" class="select-product" 
                                   data-id="${product.id}" ${isSelected ? 'checked' : ''}>
                        </div>
                        
                        ${product.ist === 1 ? `
                            <div style="position: absolute; top: 10px; right: 10px;">
                                <span style="background: #ff5722; color: white; padding: 2px 6px; 
                                      border-radius: 3px; font-size: 11px;">热门</span>
                            </div>
                        ` : ''}
                        
                        <div class="result-header">
                            <h3 class="result-title" title="${product.title}">
                                <a href="/supply/info?id=${product.id}">
                                    ${product.title}
                                </a>
                            </h3>
                            <div class="result-price">  ${product.price > 0 ? `¥${product.price}` : '面议'}</div>
                        </div>
                        
                        <div class="result-specs">
                            ${product.miaoshu || product.sku || '产品详情'}<br>
                            <small>品牌：${product.brand || '--'} | 最小起订：${product.num}</small>
                        </div>
                        
                        <div class="result-supplier">
                            <i class="layui-icon">&#xe612;</i>
                            ${product.supplier_name || '供应商'} · ${product.province || ''}${product.city || ''}
                            <span class="stock-badge stock-${stockStatus}">${stockTexts[stockStatus]}</span>
                        </div>
                        
                        <div class="result-actions">
                            <button class="btn-quote" onclick="enhancedSupplyPage.showPriceModal(${product.id},'${product.title}')">
                                <i class="layui-icon">&#xe60a;</i>询价
                            </button>
                           <button onclick="window.open('/index/supply/info?id=${product.id}', '_blank')">
    <i class="layui-icon">&#xe615;</i>详情
</button>
                            <button onclick="enhancedSupplyPage.toggleCompare('${product.id}')">
                                <i class="layui-icon">&#xe670;</i>选择
                            </button>
                        </div>
                    </div>
                `;

                $('#resultsGrid').append(html);
            });
        }

        toggleCompare(productId) {
            const $checkbox = $(`.select-product[data-id="${productId}"]`);
            if ($checkbox.length) {
                $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
            }
        }

        renderPagination(pages) {

            if (!pages || pages.totalPages <= 1) {
                $('#resultPagination').hide();
                return;
            }

            let html = `
                <div class="pagination">
                    ${pages.currentPage > 1 ? `
                        <button class="page-btn prev" data-page="${pages.currentPage - 1}">上一页</button>
                    ` : ''}
                    
                    <span class="page-info">${pages.currentPage} / ${pages.totalPages}</span>
                    
                    ${pages.currentPage < pages.totalPages ? `
                        <button class="page-btn next" data-page="${pages.currentPage + 1}">下一页</button>
                    ` : ''}
                </div>
            `;

            $('#resultPagination').html(html).show();

            $('.page-btn').on('click', (e) => {
                const page = $(e.target).data('page');
                this.loadSearchResultsPage(page);
            });
        }

        async loadSearchResultsPage(page) {
            const keyword = $('#searchInput').val().trim();
            const filters = this.getFilterParams();

            try {
                const result = await ApiClient.post('search', {
                    keyword: keyword,
                    page: page,
                    ...filters
                });

                this.displaySearchResults(result);
            } catch (error) {
                this.showMessage('加载失败: ' + error.message, 'error');
            }
        }

        async performSearch(keyword, sortBy = 'default') {
            $('#searchBtn').html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate"></i> 搜索中...');

            // 保存搜索历史
            this.saveSearchHistory(keyword);

            try {
                const result = await ApiClient.post('search', {
                    keyword: keyword,
                    sort_by: sortBy
                });

                this.displaySearchResults(result);
            } catch (error) {
                this.showMessage('搜索失败: ' + error.message, 'error');
            } finally {
                $('#searchBtn').html('<i class="layui-icon">&#xe615;</i> 搜索');
            }
        }

        resetFilters() {
            $('#filterCategory').val('');
            $('#minPrice').val('');
            $('#maxPrice').val('');
            $('#filterRegion').val('');
            $('input[type="checkbox"]').prop('checked', false);
            $('input[name="stockStatus"][value="in_stock"]').prop('checked', true);
            $('input[name="tradeType"][value="sample"]').prop('checked', true);

            this.showMessage('筛选条件已重置', 'success');
        }

        saveSearchHistory(keyword) {
            const history = JSON.parse(localStorage.getItem('searchHistory') || '[]');
            history.unshift({
                keyword: keyword,
                timestamp: new Date().toISOString()
            });

            localStorage.setItem('searchHistory', JSON.stringify(history.slice(0, 20)));
        }

        // ========== 4. 仪表板 ==========
        initDashboard() {
            console.log('📊 初始化仪表板...');

            // 仪表板点击事件
            $('.dashboard-card').on('click', (e) => {
                const metric = $(e.currentTarget).data('metric');
                this.showAnalytics(metric);
            });
        }

        async updateDashboardData() {
            try {
                const data = await ApiClient.get('dashboard');
                GlobalState.realData.dashboard = data;

                // 更新仪表板卡片
                this.updateDashboardCards(data);

            } catch (error) {
                console.error('更新仪表板数据失败:', error);
                // 显示错误状态
                this.showDashboardError();
            }
        }

        updateDashboardCards(data) {
            const metrics = {
                'totalTransactions': {
                    label: '今日成交额',
                    format: (value) => `¥ ${Number(value).toLocaleString()}`,
                    change: data.totalTransactions?.change || 0
                },
                'activeSuppliers': {
                    label: '活跃供应商',
                    format: (value) => value.toLocaleString(),
                    change: data.activeSuppliers?.change || 0
                },
                'pendingQuotes': {
                    label: '待处理报价',
                    format: (value) => value.toLocaleString(),
                    change: data.pendingQuotes?.change || 0
                },
                'avgResponseTime': {
                    label: '平均响应时间',
                    format: (value) => `${value}分钟`,
                    change: data.avgResponseTime?.change || 0
                }
            };

            Object.keys(metrics).forEach(metric => {
                const $card = $(`.dashboard-card[data-metric="${metric}"]`);
                if ($card.length) {
                    const value = data[metric]?.value || 0;
                    const config = metrics[metric];
                    const change = config.change || 0;

                    $card.find('.dashboard-value').html(config.format(value));

                    const $change = $card.find('.dashboard-change');
                    const sign = change > 0 ? '+' : '';
                    $change.text(`${sign}${change}%`);
                    $change.toggleClass('positive', change > 0);
                    $change.toggleClass('negative', change < 0);
                }
            });
        }

        showDashboardError() {
            $('.dashboard-card').each(function() {
                $(this).find('.dashboard-value').html('<span style="color:#999">数据加载中...</span>');
                $(this).find('.dashboard-change').text('--');
            });
        }

        showAnalytics(metric) {
            const titles = {
                'totalTransactions': '今日成交额详情',
                'activeSuppliers': '活跃供应商分析',
                'pendingQuotes': '待处理报价统计',
                'avgResponseTime': '响应时间分析'
            };

            const content = `
                <div style="padding: 20px;">
                    <h4>${titles[metric] || '详细分析'}</h4>
                    <div style="margin: 15px 0;">
                        <div id="analyticsChartContainer" style="height: 200px;"></div>
                    </div>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px;">
                        <p><strong>分析说明：</strong></p>
                        <p>从后端获取详细的数据分析内容...</p>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                layui.layer.open({
                    type: 1,
                    title: titles[metric] || '详细分析',
                    area: ['600px', '400px'],
                    content: content,
                    success: () => {
                        this.renderAnalyticsChart(metric);
                    }
                });
            }
        }

        renderAnalyticsChart(metric) {
            const container = document.getElementById('analyticsChartContainer');
            if (!container) return;

            // 这里可以调用后端API获取详细图表数据
            // 暂时显示加载状态
            container.innerHTML = '<div style="text-align:center; padding:60px 0; color:#999;">图表数据加载中...</div>';
        }

        // ========== 5. 排行榜 ==========
        initRankings() {
            console.log('🏆 初始化排行榜...');

            // 加载排行榜数据
            this.loadSupplierRanking();
            this.loadCategoryHotRank();

            // 绑定事件
            this.bindRankingEvents();
        }

        async loadSupplierRanking() {
            try {
                const response = await ApiClient.get('supplierRanking');
                GlobalState.realData.supplierRanking = response;
                this.renderSupplierRanking(response || []);

            } catch (error) {
                console.error('加载供应商排行榜失败:', error);
                // 显示错误状态
                $('#rankingBody').html(`
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: #999;">
                            <i class="layui-icon" style="font-size: 24px;">&#xe69c;</i>
                            <div>数据加载失败</div>
                        </td>
                    </tr>
                `);
            }
        }

        renderSupplierRanking(ranking) {
            let html = '';

            if (!ranking || ranking.length === 0) {
                html = `
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: #999;">
                            暂无排行数据
                        </td>
                    </tr>
                `;
            } else {
                ranking.forEach((item, index) => {
                    const rank = index + 1;
                    let badgeHtml = '';

                    if (item.badges) {
                        if (item.badges.includes('gold')) {
                            badgeHtml += '<span class="ranking-badge gold">金牌</span> ';
                        }
                        if (item.badges.includes('silver')) {
                            badgeHtml += '<span class="ranking-badge silver">银牌</span> ';
                        }
                        if (item.badges.includes('bronze')) {
                            badgeHtml += '<span class="ranking-badge bronze">铜牌</span> ';
                        }
                        if (item.badges.includes('verified')) {
                            badgeHtml += '<span class="trust-badge"><i class="layui-icon">&#xe605;</i> 认证</span> ';
                        }
                        if (item.badges.includes('top')) {
                            badgeHtml += '<span class="trust-badge" style="background: #fff3e0; color: #f57c00;"><i class="layui-icon">&#xe657;</i> 优选</span>';
                        }
                    }

                    html += `
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center;">
                                    <div style="width: 24px; height: 24px; background: ${rank === 1 ? '#ffd700' : rank === 2 ? '#c0c0c0' : '#cd7f32'};
                                        color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                                        font-weight: bold; font-size: 12px;">
                                        ${rank}
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;">${item.supplier_name || item.title}</div>
                                <div style="margin-top: 5px;">${badgeHtml}</div>
                            </td>
                            <td style="color: #d14343; font-weight: 600;">¥ ${Number(item.total_revenue || 0).toLocaleString()}</td>
                            <td>${item.avg_response_time || 0}分钟</td>
                            <td>
                                <div style="display: flex; align-items: center;">
                                    <div style="flex: 1; margin-right: 10px;">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: ${item.credibility || 0}%"></div>
                                        </div>
                                    </div>
                                    <span style="font-weight: 600; color: #4a6baf;">${item.credibility || 0}%</span>
                                </div>
                            </td>
                            
                        </tr>
                    `;
                });
            }

            $('#rankingBody').html(html);
            $('#rankingUpdateTime').text(new Date().toLocaleTimeString());
        }

        async loadCategoryHotRank() {
            try {
                const response = await ApiClient.get('categoryHotRank');
                GlobalState.realData.categoryHotRank = response;
                this.renderCategoryHotRank(response || []);

            } catch (error) {
                console.error('加载品类热度榜失败:', error);
                // 显示错误状态
                $('#categoryRankBody').html(`
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="layui-icon" style="font-size: 24px;">&#xe69c;</i>
                        <div>数据加载失败</div>
                    </div>
                `);
            }
        }

        renderCategoryHotRank(categories) {
            let html = '';

            if (!categories || categories.length === 0) {
                html = `
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        暂无品类热度数据
                    </div>
                `;
            } else {
                categories.forEach((category, index) => {
                    const rankClass = index < 3 ? `top${index + 1}` : 'other';
                    const heatClass = (category.heat || 0) >= 70 ? 'high' : (category.heat || 0) >= 40 ? 'medium' : 'low';
                    const trendIcon = category.trend === 'up' ? '&#xe619;' : category.trend === 'down' ? '&#xe61a;' : '&#xe618;';

                    html += `
                        <div class="category-item" data-id="${category.id}">
                            <div class="category-rank ${rankClass}">${index + 1}</div>
                            <div class="category-info">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="category-name" title="${category.name}">${category.name}</span>
                                    <span class="trend-badge ${category.trend || 'stable'}">
                                        <i class="layui-icon" style="font-size: 10px;">${trendIcon}</i>
                                        ${Math.abs(category.growth || 0)}%
                                    </span>
                                </div>
                                <div class="category-stats">
                                    <span class="supplier-count">
                                        <i class="layui-icon" style="font-size: 10px;">&#xe612;</i>
                                        ${category.supplier_count || 0}家供应商
                                    </span>
                                    <span class="transaction-count">
                                        <i class="layui-icon" style="font-size: 10px;">&#xe60d;</i>
                                        ${category.transaction_count || 0}笔交易
                                    </span>
                                </div>
                                <div class="heat-indicator">
                                    <div class="heat-bar ${heatClass}" style="width: ${category.heat || 0}%"></div>
                                </div>
                                <div class="category-growth">
                                    ${(category.growth || 0) >= 0 ? '+' : ''}${category.growth || 0}% 较上月
                                </div>
                            </div>
                            <button class="view-detail-btn" data-id="${category.id}">
                                查看
                            </button>
                        </div>
                    `;
                });
            }

            $('#categoryRankBody').html(html);
        }

        bindRankingEvents() {
            // 刷新排行榜
            $('#refreshRanking').on('click', () => {
                const $btn = $('#refreshRanking');
                const originalHtml = $btn.html();
                $btn.html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate"></i>');

                setTimeout(() => {
                    this.loadSupplierRanking();
                    $btn.html(originalHtml);
                    this.showMessage('供应商排行榜已更新', 'success');
                }, 800);
            });

            // 刷新品类热度榜
            $('#refreshCategoryRank').on('click', () => {
                const $btn = $('#refreshCategoryRank');
                const originalHtml = $btn.html();
                $btn.html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate"></i>');
                const activePeriod = $('.filter-btn.active').data('period') || 'month';

                setTimeout(() => {
                    this.loadCategoryHotRank();
                    $btn.html(originalHtml);
                    this.showMessage('品类热度榜已更新', 'success');
                }, 800);
            });

            // 品类筛选
            $('.filter-btn').on('click', (e) => {
                $('.filter-btn').removeClass('active');
                $(e.target).addClass('active');
                const period = $(e.target).data('period');
                // 重新加载品类数据
                this.loadCategoryHotRank();
            });

            // 查看供应商详情
            $(document).on('click', '.view-supplier', (e) => {
                const id = $(e.target).data('id');
                this.showSupplierDetail(id);
            });

            // 查看品类详情
            $(document).on('click', '.view-detail-btn', (e) => {
                e.stopPropagation();
                const id = $(e.target).data('id');
                this.showCategoryDetail(id);
            });
        }

        async showSupplierDetail(id) {
            try {
                // 这里可以调用获取供应商详情的API
                // 暂时显示基本信息
                const content = `
                    <div style="padding: 20px;">
                        <h4>供应商详情</h4>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 15px 0;">
                            <div style="font-size: 18px; font-weight: 600; color: #4a6baf;">供应商 ID: ${id}</div>
                            <div style="color: #666; margin: 10px 0;">详细供应商信息需要调用后端API获取</div>
                            
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin: 15px 0;">
                                <div style="background: white; padding: 10px; border-radius: 4px;">
                                    <div style="font-size: 12px; color: #666;">成交额</div>
                                    <div style="font-size: 18px; color: #d14343; font-weight: 600;">¥ --</div>
                                </div>
                                <div style="background: white; padding: 10px; border-radius: 4px;">
                                    <div style="font-size: 12px; color: #666;">响应速度</div>
                                    <div style="font-size: 18px; color: #4CAF50; font-weight: 600;">--分钟</div>
                                </div>
                            </div>
                        </div>
                        
                        <div style="text-align: center;">
                            <button class="layui-btn layui-btn-primary" onclick="enhancedSupplyPage.contactSupplier(${id})">
                                联系供应商
                            </button>
                        </div>
                    </div>
                `;

                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 1,
                        title: '供应商详情',
                        area: ['500px', '500px'],
                        content: content
                    });
                }
            } catch (error) {
                this.showMessage('获取供应商详情失败', 'error');
            }
        }

        contactSupplier(id) {
            window.open(`/index/user/chat?supplier_id=${id}`, '_blank');
        }

        showCategoryDetail(id) {
            window.open(`/index/supply/cates?cid=${id}`, '_blank');
        }

        // ========== 6. 工具功能 ==========
        initTools() {
            console.log('🛠️ 初始化工具功能...');

            // 采购分析工具
            this.initProcurementTool();

            // 计算器
            this.initCalculator();

            // 批量议价
            this.initBulkNegotiation();

            // 样品管理
            this.initSampleManagement();
        }

        initCalculator() {
            // 计算器切换
            $('#toggleCalculatorBtn').on('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                $('#batchCalculator').toggleClass('active');

                const $icon = $('#toggleCalculatorBtn .layui-icon');
                $icon.html($('#batchCalculator').hasClass('active') ? '&#xe619;' : '&#xe61a;');
            });

            // 计算按钮
            $('#calculateBtn').on('click', () => {
                const unitPrice = parseFloat($('#unitPrice').val()) || 0;
                const quantity = parseInt($('#purchaseQuantity').val()) || 0;
                const discountRate = parseFloat($('#discountRate').val()) || 0;
                const shippingCost = parseFloat($('#shippingCost').val()) || 0;

                if (!unitPrice || !quantity) {
                    this.showMessage('请输入单价和数量', 'warning');
                    return;
                }

                this.calculateTotalPrice(unitPrice, quantity, discountRate, shippingCost);
            });

            // 阻止计算器内部点击冒泡
            $('#batchCalculator').on('click', (e) => {
                e.stopPropagation();
            });

            // 点击外部关闭计算器
            $(document).on('click', (e) => {
                if (!$(e.target).closest('#batchCalculator').length &&
                    !$(e.target).closest('#toggleCalculatorBtn').length &&
                    $('#batchCalculator').hasClass('active')) {
                    $('#batchCalculator').removeClass('active');
                    $('#toggleCalculatorBtn').find('.layui-icon').html('&#xe61a;');
                }
            });
        }

        calculateTotalPrice(unitPrice, quantity, discountRate, shippingCost) {
            const productTotal = unitPrice * quantity;
            const discountAmount = productTotal * (discountRate / 100);
            const finalTotal = productTotal - discountAmount + shippingCost;

            // 格式化金额
            const formatCurrency = (amount) => {
                return `¥ ${amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')}`;
            };

            $('#productTotal').text(formatCurrency(productTotal));
            $('#discountAmount').text(formatCurrency(discountAmount));
            $('#shippingTotal').text(formatCurrency(shippingCost));
            $('#finalTotal').text(formatCurrency(finalTotal));

            $('#calculationResult').slideDown();

            // 添加动画效果
            $('#finalTotal').css({
                'animation': 'pulse 1s ease-in-out'
            }).on('animationend', function() {
                $(this).css('animation', '');
            });
        }

        initBulkNegotiation() {
            $('#startNegotiation').on('click', () => {
                const targetPrice = $('#targetPrice').val();
                const quantity = $('#bulkQuantity').val();
                const type = $('#negotiationType').val();

                if (!targetPrice || !quantity) {
                    this.showMessage('请输入目标价格和采购数量', 'warning');
                    return;
                }

                if (GlobalState.compareList.length === 0) {
                    this.showMessage('请先选择要议价的产品', 'warning');
                    return;
                }

                // 显示议价确认对话框
                this.showNegotiationConfirmation(targetPrice, quantity, type);
            });
        }

        showNegotiationConfirmation(targetPrice, quantity, type) {
            const productNames = GlobalState.compareList.map(p => p.name).join(', ');

            const content = `
                <div style="padding: 20px;">
                    <h4>批量议价确认</h4>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 15px 0;">
                        <p><strong>议价产品：</strong>${productNames}</p>
                        <p><strong>目标价格：</strong>¥${targetPrice}</p>
                        <p><strong>采购数量：</strong>${quantity}</p>
                        <p><strong>议价方式：</strong>${type === 'email' ? '邮件议价' : type === 'phone' ? '电话沟通' : '在线洽谈'}</p>
                    </div>
                    <div style="text-align: center;">
                        <button class="layui-btn layui-btn-primary" id="confirmNegotiation">确认发起议价</button>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                const layerIndex = layui.layer.open({
                    type: 1,
                    title: '批量议价确认',
                    area: ['500px', '300px'],
                    content: content
                });

                $('#confirmNegotiation').on('click', () => {
                    this.sendBulkNegotiation(targetPrice, quantity, type);
                    layui.layer.close(layerIndex);
                });
            }
        }

        async sendBulkNegotiation(targetPrice, quantity, type) {
            try {
                const productIds = GlobalState.compareList.map(p => p.id);

                const result = await ApiClient.post('bulkNegotiation', {
                    product_ids: productIds,
                    target_price: targetPrice,
                    quantity: quantity,
                    negotiation_type: type
                });

                this.showMessage('批量议价请求已发送', 'success');
            } catch (error) {
                this.showMessage('议价请求失败: ' + error.message, 'error');
            }
        }

        initProcurementTool() {
            $('#analyzeBtn').on('click', async () => {
                const budget = parseFloat($('#budgetInput').val());
                const quantity = parseInt($('#quantityInput').val());
                const productType = $('#productTypeInput').val();

                if (!budget || !quantity || !productType) {
                    this.showMessage('请填写完整的分析信息', 'warning');
                    return;
                }

                const $btn = $('#analyzeBtn');
                $btn.html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate"></i> 分析中...');

                try {
                    const analysis = await ApiClient.post('analyzeProcurement', {
                        budget: budget,
                        quantity: quantity,
                        product_type: productType
                    });

                    this.displayAnalysisResult(analysis);
                    $btn.html('<i class="layui-icon">&#xe628;</i> 重新分析');

                } catch (error) {
                    this.showMessage('分析失败: ' + error.message, 'error');
                    $btn.html('<i class="layui-icon">&#xe628;</i> 开始分析');
                }
            });
        }

        displayAnalysisResult(analysis) {
            let html = `
                <div style="margin-bottom: 20px;">
                    <h5 style="color: #4a6baf; border-bottom: 1px solid #eee; padding-bottom: 10px;">分析摘要</h5>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 15px 0;">
                        <div style="background: #f8f9fa; padding: 10px; border-radius: 4px;">
                            <div style="font-size: 12px; color: #666;">预算总额</div>
                            <div style="font-size: 18px; color: #4a6baf; font-weight: 600;">¥ ${Number(analysis.budget).toLocaleString()}</div>
                        </div>
                        <div style="background: #f8f9fa; padding: 10px; border-radius: 4px;">
                            <div style="font-size: 12px; color: #666;">采购数量</div>
                            <div style="font-size: 18px; color: #4a6baf; font-weight: 600;">${analysis.quantity.toLocaleString()} 件</div>
                        </div>
                        <div style="background: #f8f9fa; padding: 10px; border-radius: 4px;">
                            <div style="font-size: 12px; color: #666;">平均单价</div>
                            <div style="font-size: 18px; color: #d14343; font-weight: 600;">¥ ${analysis.avg_price || 0}</div>
                        </div>
                    </div>
                </div>
                
                <div style="background: #e8f5e9; padding: 15px; border-radius: 6px; margin-bottom: 15px;">
                    <div style="color: #2e7d32; font-weight: 500; margin-bottom: 10px;">
                        <i class="layui-icon">&#xe60c;</i> ${analysis.procurement_strategy || analysis.recommendation || '采购方案建议'}
                    </div>
                    <ul style="color: #333; margin: 10px 0; padding-left: 20px;">
            `;

            (analysis.suggestions || []).forEach(suggestion => {
                html += `<li style="margin-bottom: 8px;">${suggestion}</li>`;
            });

            html += `
                    </ul>
                </div>
                
                <div style="font-size: 14px;">
                    <div style="margin-bottom: 10px;">
                        <i class="layui-icon" style="color: #4a6baf;">&#xe60e;</i>
                        <span style="font-weight: 500;">市场平均价格：</span>
                        ¥ ${analysis.market_avg_price || '--'}
                        <span style="color: ${(analysis.price_comparison || 0) > 0 ? '#d14343' : '#4CAF50'}">
                            (${(analysis.price_comparison || 0) >= 0 ? '+' : ''}${analysis.price_comparison || 0}%)
                        </span>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <i class="layui-icon" style="color: #4a6baf;">&#xe60e;</i>
                        <span style="font-weight: 500;">预计成本节省：</span>
                        <span style="color: #4CAF50; font-weight: 600;">¥ ${Number(analysis.estimated_savings || 0).toLocaleString()}</span>
                    </div>
                    <div>
                        <i class="layui-icon" style="color: #4a6baf;">&#xe60e;</i>
                        <span style="font-weight: 500;">建议操作：</span>
                        <button class="layui-btn layui-btn-sm layui-btn-primary" onclick="enhancedSupplyPage.publishProcurementNeed()">
                            立即发布采购需求
                        </button>
                    </div>
                </div>
            `;

            $('#analysisContent').html(html);
            $('#analysisResult').show();

            $('html, body').animate({
                scrollTop: $('#analysisResult').offset().top - 100
            }, 500);
        }

        publishProcurementNeed() {
            $('#open-modal').click();
        }

        initSampleManagement() {
            $('#applySampleBtn').on('click', () => this.showSampleApplication());
            $('#trackSampleBtn').on('click', () => this.showSampleTracking());
            $('#sampleHistoryBtn').on('click', () => this.showSampleHistory());
            $('#sampleGuideBtn').on('click', () => this.showSampleGuide());
        }

        showSampleApplication() {
            if (GlobalState.compareList.length === 0) {
                this.showMessage('请先选择产品', 'warning');
                return;
            }

            const content = `
                <div style="padding: 20px;">
                    <h4>申请样品</h4>
                    <div style="margin: 15px 0;">
                        <label style="display: block; margin-bottom: 5px;">样品数量</label>
                        <input type="number" id="sampleQuantity" class="layui-input" value="1" min="1" max="10">
                    </div>
                    <div style="margin: 15px 0;">
                        <label style="display: block; margin-bottom: 5px;">申请用途</label>
                        <textarea id="samplePurpose" class="layui-textarea" placeholder="请说明样品用途..." rows="3"></textarea>
                    </div>
                    <div style="text-align: center;">
                        <button class="layui-btn layui-btn-primary" id="submitSampleApplication">提交申请</button>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                const layerIndex = layui.layer.open({
                    type: 1,
                    title: '样品申请',
                    area: ['500px', '300px'],
                    content: content
                });

                $('#submitSampleApplication').on('click', () => {
                    const quantity = $('#sampleQuantity').val();
                    const purpose = $('#samplePurpose').val();
                    this.submitSampleApplication(quantity, purpose);
                    layui.layer.close(layerIndex);
                });
            }
        }

        async submitSampleApplication(quantity, purpose) {
            try {
                // 获取第一个产品的ID
                const productId = GlobalState.compareList[0]?.id;
                if (!productId) {
                    this.showMessage('未选择产品', 'error');
                    return;
                }

                const result = await ApiClient.post('applySample', {
                    product_id: productId,
                    quantity: quantity,
                    purpose: purpose
                });

                this.showMessage('样品申请已提交', 'success');
            } catch (error) {
                this.showMessage('样品申请失败: ' + error.message, 'error');
            }
        }

        showSampleTracking() {
            this.showMessage('样品跟踪功能开发中...', 'info');
        }

        showSampleHistory() {
            this.showMessage('样品历史记录功能开发中...', 'info');
        }

        showSampleGuide() {
            const content = `
                <div style="padding: 20px;">
                    <h4>样品申请指南</h4>
                    <div style="color: #666; line-height: 1.6;">
                        <p><strong>申请条件：</strong></p>
                        <ul>
                            <li>注册用户可申请样品</li>
                            <li>每个产品最多申请3个样品</li>
                            <li>样品费用根据产品价值而定</li>
                            <li>部分产品可能需要支付运费</li>
                        </ul>
                        
                        <p><strong>申请流程：</strong></p>
                        <ol>
                            <li>选择需要测试的产品</li>
                            <li>填写样品数量和用途</li>
                            <li>提交申请等待审核</li>
                            <li>支付样品费用（如需）</li>
                            <li>供应商发货</li>
                            <li>收到样品后确认</li>
                        </ol>
                        
                        <p><strong>注意事项：</strong></p>
                        <ul>
                            <li>样品仅用于测试验证，不得用于商业用途</li>
                            <li>收到样品后请在7天内完成测试</li>
                            <li>如对样品不满意可申请退货</li>
                            <li>恶意申请将被限制样品功能</li>
                        </ul>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                layui.layer.open({
                    type: 1,
                    title: '样品申请指南',
                    area: ['600px', '500px'],
                    content: content
                });
            }
        }

        // ========== 7. 通知系统 ==========
        initNotifications() {
            console.log('🔔 初始化通知系统...');

            // 加载通知
            this.loadNotifications();

            // 绑定通知按钮事件
            $('.notification-btn').on('click', () => this.toggleNotificationPanel());
            $('.notification-btn1').on('click', () => this.toggleNotificationPanel());

            // 加载实时通知
            this.loadRealTimeNotice();

            // 关闭通知栏
            $('#closeNotice').on('click', () => {
                $('.real-time-notice').slideUp();
            });
        }

        toggleNotificationPanel() {
            const $panel = $('#notificationPanel');
            if ($panel.is(':visible')) {
                $panel.hide();
            } else {
                $panel.show();
                this.loadNotifications();
            }
        }

        async loadNotifications() {
            try {
                const notifications = await ApiClient.get('getNotifications');
                GlobalState.notifications = notifications || [];
                this.renderNotifications();
            } catch (error) {
                console.error('加载通知失败:', error);
            }
        }

        renderNotifications() {
            let html = '';

            if (GlobalState.notifications.length === 0) {
                html = `
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="layui-icon" style="font-size: 48px;">&#xe6b2;</i>
                        <div style="margin-top: 10px;">暂无新通知</div>
                    </div>
                `;
            } else {
                GlobalState.notifications.forEach(notification => {
                    let icon = '';
                    let iconBg = '';
                    let iconColor = '';

                    switch(notification.message_type) {
                        case 'quote':
                            icon = '&#xe60a;';
                            iconBg = '#4a6baf';
                            iconColor = 'white';
                            break;
                        case 'system':
                            icon = '&#xe756;';
                            iconBg = '#ff9800';
                            iconColor = 'white';
                            break;
                        case 'price':
                            icon = '&#xe65e;';
                            iconBg = '#4CAF50';
                            iconColor = 'white';
                            break;
                        case 'order':
                            icon = '&#xe60d;';
                            iconBg = '#9C27B0';
                            iconColor = 'white';
                            break;
                        default:
                            icon = '&#xe667;';
                            iconBg = '#666';
                            iconColor = 'white';
                    }

                    html += `
                        <div class="notification-item ${notification.is_read ? '' : 'unread'}" data-id="${notification.id}">
                            <div class="notification-icon" style="background: ${iconBg}; color: ${iconColor};">
                                <i class="layui-icon">${icon}</i>
                            </div>
                            <div class="notification-content">
                                <h5>${notification.title}</h5>
                                <p>${notification.content}</p>
                                <div class="notification-time">${notification.created_at}</div>
                            </div>
                            ${!notification.is_read ? '<div class="notification-unread-dot"></div>' : ''}
                        </div>
                    `;
                });
            }

            $('.notification-list').html(html);
            this.updateNotificationBadge();
        }

        updateNotificationBadge() {
            const unreadCount = GlobalState.notifications.filter(n => !n.is_read).length;
            $('.notification-badge').text(unreadCount).toggle(unreadCount > 0);
        }

        async loadRealTimeNotice() {
            try {
                const newsData = await ApiClient.get('getNews');
                if (newsData && newsData.length > 0) {
                    this.startNoticeRotation(newsData);
                }
            } catch (error) {
                console.error('加载实时通知失败:', error);
            }
        }

        startNoticeRotation(data) {
            const $noticeText = $('#noticeText');
            let notices = [];
            let noticeIndex = 0;

            // 生成带链接的HTML
            notices = data.map(item =>
                `<a href="/index/article/detail/?id=${item.id}" 
            style="color: inherit; text-decoration: none;" 
            title="${item.title}"
            ${item.id ? 'target="_blank"' : ''}>
            ${item.title}
        </a>`
            );

            // 立即显示第一条
            if (notices.length > 0) {
                $noticeText.html(notices[0]);
            }

            // 设置轮播定时器
            const intervalId = setInterval(() => {
                if (notices.length === 0) return;

                noticeIndex = (noticeIndex + 1) % notices.length;

                // 切换时使用.html()方法
                $noticeText.fadeOut(200, () => {
                    $noticeText.html(notices[noticeIndex]).fadeIn(200);
                });
            }, CONFIG.noticeInterval);

            return intervalId;
        }

        // ========== 8. 图表功能 ==========
        initCharts() {
            console.log('📈 初始化图表...');

            if (typeof Chart === 'undefined') {
                console.warn('Chart.js 未加载，图表功能不可用');
                return;
            }

            // 延迟初始化，确保DOM加载完成
            setTimeout(() => {
                this.initMonthlyChart();
                this.initDailyChart();
                this.initCategoryChart();
                this.initPriceTrendChart();
            }, 1000);
        }

        async initMonthlyChart() {
            const ctx = document.getElementById('monthlyChart');
            if (!ctx) return;

            try {
                // 这里可以调用后端API获取数据
                // 暂时生成模拟数据（实际应该从后端获取）
                const months = ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'];
                const inquiryData = [120, 190, 150, 210, 180, 230, 250, 220, 240, 260, 280, 300];
                const orderData = [40, 63, 50, 70, 60, 77, 83, 73, 80, 87, 93, 100];

                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: months,
                        datasets: [{
                            label: '询盘数（次）',
                            data: inquiryData,
                            backgroundColor: 'rgba(54, 162, 235, 0.7)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1,
                            borderRadius: 4
                        }, {
                            label: '成交数量 (笔)',
                            data: orderData,
                            backgroundColor: 'rgba(255, 159, 64, 0.7)',
                            borderColor: 'rgba(255, 159, 64, 1)',
                            borderWidth: 1,
                            type: 'line',
                            tension: 0.3,
                            yAxisID: 'y1'
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) label += ': ';
                                        if (context.datasetIndex === 0) {
                                            label += context.raw + ' 次';
                                        } else {
                                            label += context.raw + ' 笔';
                                        }
                                        return label;
                                    }
                                }
                            },
                            legend: {
                                position: 'top',
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: false,
                                title: {
                                    display: true,
                                    text: '数量 (次)'
                                }
                            },
                            y1: {
                                beginAtZero: false,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: '数量 (笔)'
                                },
                                grid: {
                                    drawOnChartArea: false
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('初始化月度图表失败:', error);
            }
        }

        initDailyChart() {
            const ctx = document.getElementById('dailyChart');
            if (!ctx) return;

            try {
                // 生成30天数据
                const days = 30;
                const labels = [];
                const data = [];

                for (let i = days - 1; i >= 0; i--) {
                    const date = new Date();
                    date.setDate(date.getDate() - i);
                    labels.push(date.getDate() + '日');
                    data.push(Math.floor(Math.random() * 50) + 50);
                }

                new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '日成交数 (笔)',
                            data: data,
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: true,
                            pointBackgroundColor: 'rgba(75, 192, 192, 1)',
                            pointRadius: 3,
                            pointHoverRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: '日期'
                                }
                            },
                            y: {
                                beginAtZero: false,
                                title: {
                                    display: true,
                                    text: '数量 (笔)'
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('初始化日度图表失败:', error);
            }
        }

        initCategoryChart() {
            const ctx = document.getElementById('categoryChart');
            if (!ctx) return;

            try {
                // 这里应该从后端获取品类数据
                const categoryData = {
                    labels: ['USB插座', 'TYPE-C', '开关', '端子', '卡座', '其他'],
                    data: [85, 120, 65, 95, 75, 110]
                };

                new Chart(ctx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: categoryData.labels,
                        datasets: [{
                            data: categoryData.data,
                            backgroundColor: [
                                'rgba(255, 99, 132, 0.7)',
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(255, 206, 86, 0.7)',
                                'rgba(75, 192, 192, 0.7)',
                                'rgba(153, 102, 255, 0.7)',
                                'rgba(255, 159, 64, 0.7)'
                            ],
                            borderColor: [
                                'rgba(255, 99, 132, 1)',
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(75, 192, 192, 1)',
                                'rgba(153, 102, 255, 1)',
                                'rgba(255, 159, 64, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.raw;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = Math.round((value / total) * 100);
                                        return `${label}: ${value} 万元 (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('初始化品类图表失败:', error);
            }
        }

        initPriceTrendChart() {
            const ctx = document.getElementById('priceTrendChart');
            if (!ctx) return;

            try {
                // 初始渲染
                this.updatePriceTrendChart();

                // 监听时间段变化
                $('#trendPeriod').on('change', () => this.updatePriceTrendChart());
            } catch (error) {
                console.error('初始化价格趋势图表失败:', error);
            }
        }

        async updatePriceTrendChart() {
            const period = $('#trendPeriod').val();
            const ctx = document.getElementById('priceTrendChart');

            if (!ctx) return;

            try {
                // 获取价格趋势数据
                const trendData = await this.getPriceTrendData(period);

                // 销毁旧图表
                if (this.priceTrendChart) {
                    this.priceTrendChart.destroy();
                }

                this.renderTrendChart(ctx, trendData, period);
                this.updateTrendInsights(trendData);
            } catch (error) {
                console.error('更新价格趋势图表失败:', error);
            }
        }

        async getPriceTrendData(period) {
            try {
                // 这里可以调用后端API获取价格趋势
                const result = await ApiClient.get('getPriceTrend', { period: period });
                return result || this.generateMockPriceTrend(period);
            } catch (error) {
                console.error('获取价格趋势数据失败:', error);
                return this.generateMockPriceTrend(period);
            }
        }

        generateMockPriceTrend(period) {
            const days = period === '7d' ? 7 : period === '30d' ? 30 : 90;
            const data = [];
            let basePrice = 1.00;

            for (let i = 0; i < days; i++) {
                const date = new Date();
                date.setDate(date.getDate() - (days - i - 1));

                const change = (Math.random() * 0.06 - 0.03);
                basePrice *= (1 + change);

                data.push({
                    date: date,
                    price: basePrice,
                    change: change
                });
            }

            return data;
        }

        renderTrendChart(ctx, data, period) {
            const labels = data.map(d =>
                period === '7d' ? d.date.getDate() + '日' :
                    period === '30d' ? d.date.getDate() + '日' :
                        `${d.date.getMonth() + 1}/${d.date.getDate()}`
            );

            const prices = data.map(d => d.price);

            this.priceTrendChart = new Chart(ctx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: '平均价格趋势',
                        data: prices,
                        borderColor: CONFIG.chartColors.primary,
                        backgroundColor: 'rgba(74, 107, 175, 0.1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: CONFIG.chartColors.primary,
                        pointRadius: 2,
                        pointHoverRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: (context) => `¥${context.raw.toFixed(2)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            title: {
                                display: true,
                                text: '价格 (元)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: '日期'
                            }
                        }
                    }
                }
            });
        }

        updateTrendInsights(data) {
            if (data.length < 2) return;

            const firstPrice = data[0].price;
            const lastPrice = data[data.length - 1].price;
            const changePercent = ((lastPrice - firstPrice) / firstPrice * 100).toFixed(1);

            let insight = '';
            let insightClass = '';

            if (changePercent > 5) {
                insight = `价格上涨${changePercent}%，建议寻找替代供应商或延迟采购`;
                insightClass = 'warning';
            } else if (changePercent < -5) {
                insight = `价格下降${Math.abs(changePercent)}%，是采购的好时机`;
                insightClass = 'success';
            } else {
                insight = `价格相对稳定，波动${Math.abs(changePercent)}%，可按计划采购`;
                insightClass = 'info';
            }

            $('#trendInsights').html(`
                <p class="${insightClass}">
                    <i class="layui-icon">&#xe60c;</i> ${insight}
                </p>
                <div style="font-size: 12px; color: #666; margin-top: 5px;">
                    当前价格: ¥${lastPrice.toFixed(2)} | 周期变化: ${changePercent >= 0 ? '+' : ''}${changePercent}%
                </div>
            `);
        }

        // ========== 9. 个性化功能 ==========
        initPersonalizedFeatures() {
            console.log('🎯 初始化个性化功能...');

            // 个性化推荐
            this.initPersonalizedRecommendations();

            // 需求匹配分析
            this.initMatchAnalysis();

            // 用户偏好
            this.initUserPreferences();
        }

        initPersonalizedRecommendations() {
            // 绑定标签切换事件
            $('.tab-btn').on('click', (e) => {
                const type = $(e.target).data('type');
                this.loadPersonalizedRecommendations(type);
            });

            // 加载默认推荐
            this.loadPersonalizedRecommendations('browsing');
        }

        async loadPersonalizedRecommendations(type) {
            $('.tab-btn').removeClass('active');
            $(`.tab-btn[data-type="${type}"]`).addClass('active');

            try {
                let recommendations = [];

                if (GlobalState.userId) {
                    const response = await ApiClient.get('personalizedRecommendations', {
                        user_id: GlobalState.userId
                    });
                    recommendations = response[type] || [];
                }

                this.renderPersonalizedRecommendations(recommendations, type);
            } catch (error) {
                console.error('加载个性化推荐失败:', error);
                this.renderEmptyRecommendations(type);
            }
        }

        renderPersonalizedRecommendations(recommendations, type) {
            let html = '';

            if (!recommendations || recommendations.length === 0) {
                html = `
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="layui-icon" style="font-size: 48px;">&#xe6b2;</i>
                        <div style="margin-top: 10px;">暂无${this.getRecommendationTypeName(type)}推荐</div>
                    </div>
                `;
            } else {
                html = '<div class="recommendation-grid">';

                recommendations.forEach(item => {
                    html += `
                        <div class="recommendation-card" data-id="${item.id}">
                            <div class="recommendation-content">
                                <h4>${item.name}</h4>
                                <div style="font-size: 13px; color: #666; margin: 5px 0;">
                                    <i class="layui-icon" style="font-size: 12px;">&#xe60c;</i> ${item.reason}
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                    <span style="color: #d14343; font-weight: 600;">${item.price}</span>
                                    <div>
                                        <button class="add-to-compare layui-btn layui-btn-xs layui-btn-primary" 
                                                data-id="${item.id}" title="加入对比">
                                            <i class="layui-icon">&#xe615;</i>
                                        </button>
                                        <button class="quick-quote layui-btn layui-btn-xs layui-btn-normal" 
                                                data-id="${item.id}" title="快速询价">
                                            <i class="layui-icon">&#xe60a;</i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                html += '</div>';
            }

            $('#personalizedRecommendations').html(html);

            // 绑定事件
            $('.add-to-compare').on('click', (e) => {
                const productId = $(e.target).closest('button').data('id');
                this.addProductToCompare(productId);
            });

            $('.quick-quote').on('click', (e) => {
                const productId = $(e.target).closest('button').data('id');
                this.quickQuote(productId);
            });
        }

        renderEmptyRecommendations(type) {
            const typeName = this.getRecommendationTypeName(type);
            const html = `
                <div style="text-align: center; padding: 40px 20px; color: #999;">
                    <i class="layui-icon" style="font-size: 48px;">&#xe6b2;</i>
                    <div style="margin-top: 10px;">${typeName}推荐加载失败</div>
                </div>
            `;
            $('#personalizedRecommendations').html(html);
        }

        getRecommendationTypeName(type) {
            const names = {
                'browsing': '浏览历史',
                'purchase': '采购偏好',
                'similar': '相似用户',
                'hot': '热门趋势'
            };
            return names[type] || type;
        }

        initMatchAnalysis() {
            // 当对比列表变化时更新匹配分析
            $(document).on('compareListUpdated', () => {
                if (GlobalState.compareList.length > 0) {
                    this.updateMatchAnalysis();
                } else {
                    $('#matchAnalysis').hide();
                }
            });
        }

        updateMatchAnalysis() {
            // 计算匹配度
            const matchScore = this.calculateMatchScore();
            const scorePercent = matchScore + '%';

            // 显示组件
            $('#matchAnalysis').show();

            // 更新圆形进度条
            const $scoreCircle = $('.score-circle');
            $scoreCircle.css('--score-percent', scorePercent);
            $scoreCircle.find('.score-value').text(scorePercent);

            // 更新匹配详情
            const details = this.generateMatchDetails(matchScore);
            $('.match-details ul').html(details);
        }

        calculateMatchScore() {
            if (GlobalState.compareList.length === 0) return 0;

            // 基础分
            let score = 70;

            // 根据产品数量加分
            if (GlobalState.compareList.length >= 3) score += 10;
            if (GlobalState.compareList.length >= 5) score += 5;

            // 价格分散度加分
            const prices = GlobalState.compareList.map(p => {
                const priceStr = p.price.replace(/[^0-9.]/g, '');
                return parseFloat(priceStr) || 0;
            }).filter(p => p > 0);

            if (prices.length > 1) {
                const maxPrice = Math.max(...prices);
                const minPrice = Math.min(...prices);
                const priceRange = maxPrice - minPrice;
                if (priceRange > 0) {
                    score += Math.min(15, priceRange * 5);
                }
            }

            return Math.min(95, score);
        }

        generateMatchDetails(score) {
            const details = [];

            if (score >= 90) {
                details.push('✓ 完美匹配您的采购需求');
                details.push('✓ 供应商质量优秀');
                details.push('✓ 价格竞争力强');
                details.push('✓ 交货期有保障');
                details.push('✓ 样品支持全面');
            } else if (score >= 80) {
                details.push('✓ 需求匹配度良好');
                details.push('✓ 供应商信誉可靠');
                details.push('✓ 价格在合理范围');
                details.push('✓ 交货期可接受');
                details.push('✓ 建议进行样品测试');
            } else if (score >= 70) {
                details.push('✓ 基本满足采购需求');
                details.push('✓ 供应商资质合格');
                details.push('✓ 价格需要进一步协商');
                details.push('✓ 交货期需确认');
                details.push('✓ 建议继续寻找更多选项');
            } else {
                details.push('✓ 初步匹配，需要进一步筛选');
                details.push('✓ 建议扩大搜索范围');
                details.push('✓ 价格和交货期需要重点关注');
                details.push('✓ 考虑样品测试验证质量');
                details.push('✓ 建议咨询采购顾问');
            }

            return details.map(detail => `<li>${detail}</li>`).join('');
        }

        initUserPreferences() {
            // 从本地存储加载用户偏好
            const preferences = JSON.parse(localStorage.getItem('userPreferences') || '{}');
            GlobalState.userPreferences = preferences;

            // 应用用户偏好
            this.applyUserPreferences();
        }

        applyUserPreferences() {
            // 应用主题偏好
            if (GlobalState.userPreferences.theme === 'dark') {
                $('body').addClass('dark-mode');
            }

            // 应用其他偏好...
        }

        // ========== 10. 风险评估 ==========
        initRiskAssessment() {
            console.log('⚠️ 初始化风险评估...');

            // 加载风险评估
            this.loadRiskAssessment();

            // 绑定点击事件
            $('.risk-item').on('click', (e) => {
                const riskType = $(e.currentTarget).data('risk');
                this.showRiskDetail(riskType);
            });
        }

        async loadRiskAssessment() {
            try {
                // 这里可以调用后端API获取风险评估数据
                // 暂时使用默认数据
                const riskData = {
                    delivery: { value: 92, title: '交货准时率' },
                    quality: { value: 98, title: '质量合格率' },
                    price: { value: 85, title: '价格稳定性' },
                    response: { value: 88, title: '服务响应度' }
                };

                this.initRiskProgressBars(riskData);
            } catch (error) {
                console.error('加载风险评估失败:', error);
            }
        }

        initRiskProgressBars(riskData) {
            $('.risk-progress').each((index, bar) => {
                const $bar = $(bar);
                const riskType = $bar.data('risk');
                const riskItem = riskData[riskType];

                if (riskItem) {
                    $bar.data('value', riskItem.value);

                    // 设置CSS变量
                    $bar.css('--progress-width', `${riskItem.value}%`);

                    // 根据数值设置颜色
                    let color = CONFIG.chartColors.success;
                    if (riskItem.value < 70) color = CONFIG.chartColors.danger;
                    else if (riskItem.value < 85) color = CONFIG.chartColors.warning;

                    $bar.find('.progress-fill').css('background', color);

                    // 更新标题
                    $bar.closest('.risk-item').find('.risk-title').text(riskItem.title);
                }
            });
        }

        async showRiskDetail(riskType) {
            try {
                // 可以调用后端API获取详细风险评估
                const detail = await this.getRiskDetail(riskType);
                this.showRiskDetailModal(detail, riskType);
            } catch (error) {
                console.error('获取风险详情失败:', error);
                this.showRiskDetailModal(this.getDefaultRiskDetail(riskType), riskType);
            }
        }

        async getRiskDetail(riskType) {
            // 这里可以调用后端API
            try {
                const response = await ApiClient.get('getRiskAssessment', { type: riskType });
                return response;
            } catch (error) {
                return this.getDefaultRiskDetail(riskType);
            }
        }

        getDefaultRiskDetail(riskType) {
            const details = {
                delivery: {
                    title: '交货准时率分析',
                    content: '基于最近100次交货记录，92%的订单在承诺时间内完成交付。表现良好的供应商准时率达98%以上。',
                    suggestions: [
                        '建议优先选择准时率95%以上的供应商',
                        '对于紧急订单，选择有加急服务保障的供应商',
                        '建立供应商交货准时率考核机制',
                        '考虑设置交货期违约金条款'
                    ]
                },
                quality: {
                    title: '质量合格率分析',
                    content: '客户反馈数据显示，98%的产品质量符合要求。主要质量问题集中在包装和运输损坏。',
                    suggestions: [
                        '要求供应商提供产品质量检测报告',
                        '建立来料检验（IQC）流程',
                        '对于关键部件，考虑进行样品测试',
                        '选择有ISO质量认证的供应商'
                    ]
                },
                price: {
                    title: '价格稳定性分析',
                    content: '近90天价格波动分析显示，价格相对稳定，主要供应商价格变化在±5%以内。',
                    suggestions: [
                        '建议签订长期价格协议',
                        '关注原材料价格波动',
                        '建立价格预警机制',
                        '多元化供应商策略'
                    ]
                },
                response: {
                    title: '服务响应度分析',
                    content: '询价响应时间和质量分析显示，平均响应时间良好，88%的询价在24小时内得到回复。',
                    suggestions: [
                        '建立供应商响应时间考核',
                        '设置紧急联络通道',
                        '定期评估供应商服务质量',
                        '优化询价模板提高效率'
                    ]
                }
            };

            return details[riskType] || {
                title: '风险评估详情',
                content: '暂无详细数据',
                suggestions: []
            };
        }

        showRiskDetailModal(detail, riskType) {
            const content = `
                <div style="padding: 20px;">
                    <h4>${detail.title}</h4>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 15px 0;">
                        <p>${detail.content}</p>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <h5>改进建议：</h5>
                        <ul style="list-style: none; padding-left: 0;">
                            ${detail.suggestions.map(s => `<li style="margin-bottom: 8px;">✓ ${s}</li>`).join('')}
                        </ul>
                    </div>
                    
                    <div style="margin-top: 20px; text-align: center;">
                        <button class="layui-btn layui-btn-primary" onclick="enhancedSupplyPage.applyRiskSuggestions('${riskType}')">
                            应用建议
                        </button>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                layui.layer.open({
                    type: 1,
                    title: detail.title,
                    area: ['500px', '400px'],
                    content: content
                });
            }
        }

        applyRiskSuggestions(riskType) {
            this.showMessage('风险建议已应用', 'success');
        }

        // ========== 11. 市场情报 ==========
        initMarketIntelligence() {
            console.log('📰 初始化市场情报...');

            // 加载市场情报
            this.loadMarketIntelligence();

            // 定时更新情报
            setInterval(() => this.updateMarketIntelligence(), 300000);
        }

        async loadMarketIntelligence() {
            try {
                const intelligence = await ApiClient.get('marketIntelligence');
                GlobalState.realData.marketIntelligence = intelligence;
                this.renderMarketIntelligence(intelligence || []);
            } catch (error) {
                console.error('加载市场情报失败:', error);
            }
        }

        renderMarketIntelligence(intelligence) {
            let html = '';

            if (!intelligence || intelligence.length === 0) {
                html = `
                    <div style="text-align: center; padding: 20px; color: #999;">
                        暂无市场情报
                    </div>
                `;
            } else {
                intelligence.forEach(item => {
                    let icon = '';
                    let priorityClass = '';

                    switch(item.type) {
                        case 'price':
                            icon = '📈';
                            break;
                        case 'supply':
                            icon = '⚠️';
                            break;
                        case 'tech':
                            icon = '🎯';
                            break;
                        case 'policy':
                            icon = '📜';
                            break;
                        default:
                            icon = '📰';
                    }

                    switch(item.priority) {
                        case 'high':
                            priorityClass = 'intel-high';
                            break;
                        case 'medium':
                            priorityClass = 'intel-medium';
                            break;
                        default:
                            priorityClass = 'intel-low';
                    }

                    html += `
                        <div class="intel-item ${priorityClass}" data-id="${item.id}">
                            <div class="intel-icon">${icon}</div>
                            <div class="intel-content">
                                <strong>${item.title}</strong>
                                <p style="margin: 5px 0 0; font-size: 13px; color: #666;">${item.content}</p>
                                <div style="font-size: 12px; color: #999; margin-top: 5px;">
                                    来源: ${item.source} | 更新时间: ${item.publish_time || item.time}
                                </div>
                            </div>
                            <button class="intel-more-btn" data-id="${item.id}" title="查看详情">
                                <i class="layui-icon">&#xe615;</i>
                            </button>
                        </div>
                    `;
                });
            }

            $('.intelligence-items').html(html);

            $('.intel-item, .intel-more-btn').on('click', (e) => {
                e.stopPropagation();
                const id = $(e.target).closest('[data-id]').data('id');
                this.showIntelligenceDetail(id);
            });
        }

        updateMarketIntelligence() {
            console.log('更新市场情报...');
            this.loadMarketIntelligence();
        }

        async showIntelligenceDetail(id) {
            try {
                // 调用后端API获取详情
                const result = await ApiClient.get('getIntelligenceDetail', {
                    id: id
                });



                if (result.detail.id < 1) {
                    this.showMessage(result.msg || '获取详情失败', 'error');
                    return;
                }

                const detail = result.detail;
                const typeName = result.type_name;
                const impactPeriod = result.impact_period;
                const priorityText = result.priority_text;
                const relatedCategories = result.related_categories;

                // 格式化内容
                const formattedContent = this.formatIntelligenceContent(detail.content || '');

                // 构建HTML
                const html = `
            <div style="padding: 20px;">
                <h4 style="color: #4a6baf; margin-bottom: 15px;">${this.escapeHtml(detail.title)}</h4>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666;">类型: <strong>${this.escapeHtml(typeName)}</strong></span>
                        <span style="color: #666;">来源: <strong>${this.escapeHtml(detail.source || '未知')}</strong></span>
                    </div>
                    <div style="color: #999; font-size: 12px;">
                        发布时间: ${this.escapeHtml(detail.publish_time || '未知')}
                    </div>
                </div>
                
                <div style="line-height: 1.6; margin-bottom: 20px;">
                    ${formattedContent}
                </div>
                
                <div style="border-top: 1px solid #eee; padding-top: 15px;">
                    <h5 style="color: #ff9800;">影响分析</h5>
                    <ul style="color: #666;">
                        <li>预计影响周期: ${this.escapeHtml(impactPeriod)}</li>
                        <li>影响程度: ${this.escapeHtml(priorityText)}</li>
                        <li>建议关注品类: ${this.escapeHtml(relatedCategories)}</li>
                    </ul>
                </div>
                
                <div style="margin-top: 20px; text-align: center;">
                    <button class="layui-btn layui-btn-primary" onclick="enhancedSupplyPage.setPriceAlert(${id})">
                        设置价格提醒
                    </button>
                </div>
            </div>
        `;

                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 1,
                        title: '市场情报详情',
                        area: ['700px', '600px'],
                        content: html
                    });
                }

            } catch (error) {
                console.error('获取情报详情失败:', error);
                this.showMessage('获取详情失败，请稍后重试', 'error');
            }
        }

        /**
         * 格式化情报内容
         */
        formatIntelligenceContent(content) {
            if (!content) return '<p style="color: #999;">暂无详细内容</p>';

            // HTML转义
            let safeContent = this.escapeHtml(content);
            return content;
            // 简单的格式化处理
            safeContent = safeContent
                .replace(/\n/g, '<br>')
                .replace(/### (.*?)(?:\n|$)/g, '<h5 style="color: #4a6baf; margin: 15px 0 10px;">$1</h5>')
                .replace(/\*\*(.*?)\*\*/g, '<strong style="color: #d14343;">$1</strong>')
                .replace(/~~(.*?)~~/g, '<span style="color: #999;">$1</span>');

            return safeContent;
        }

        /**
         * HTML转义
         */
        escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        setPriceAlert(id) {
            this.showMessage('价格提醒设置功能开发中...', 'info');
        }

        // ========== 12. 社区功能 ==========
        initCommunityFeatures() {
            console.log('👥 初始化社区功能...');

            // 采购交流社区
            this.initProcurementCommunity();

            // 加载社区帖子
            this.loadCommunityPosts();
        }

        initProcurementCommunity() {
            $('#postNewQuestion').on('click', () => this.showPostQuestionDialog());
        }

        async loadCommunityPosts() {
            try {
                const result = await ApiClient.get('getCommunityPosts', {
                    page: 1,
                    limit: 10
                });

                if (result && result.list) {
                    this.renderCommunityPosts(result.list);
                }
            } catch (error) {
                console.error('加载社区帖子失败:', error);
            }
        }

        renderCommunityPosts(posts) {
            let html = '';

            if (!posts || posts.length === 0) {
                html = `
                    <div style="text-align: center; padding: 40px 20px; color: #999;">
                        <i class="layui-icon" style="font-size: 48px;">&#xe613;</i>
                        <div style="margin-top: 10px;">暂无社区帖子</div>
                    </div>
                `;
            } else {
                posts.forEach(post => {
                    const tags = post.tags ? JSON.parse(post.tags) : [];
                    const tagHtml = tags.map(tag =>
                        `<span>${tag} </span>`
                    ).join('');
                    html += `
                        <div class="post" data-id="${post.id}">
                            <div class="post-header">
                                <span class="user">${post.user || post.nickname}</span>
                                <span class="time">${post.time || post.create_time}</span>
                            </div>
                            <div class="post-content">
                                <h5>${post.title}</h5>
                                <p>${post.content}</p>
                                <div class="tabbox">
                                    ${tagHtml}
                                </div>
                                <div style="font-size: 12px; color: #999;">
                                    <i class="layui-icon" style="font-size: 10px;">&#xe611;</i>
                                    ${post.reply_count || post.replies || 0} 个回复
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            $('.community-posts').html(html);

            $('.post').on('click', (e) => {
                const id = $(e.currentTarget).data('id');
                this.showPostDetail(id);
            });
        }

        showPostQuestionDialog() {
            const content = `
                <div style="padding: 20px;">
                    <h4>发布新问题</h4>
                    <div style="margin: 15px 0;">
                        <input type="text" id="questionTitle" class="layui-input" 
                               placeholder="问题标题（例如：急需STM32F103C8T6）">
                    </div>
                    <div style="margin: 15px 0;">
                        <textarea id="questionContent" class="layui-textarea" 
                                  placeholder="详细描述您的采购需求（包括数量、规格、交期等）..." 
                                  rows="5"></textarea>
                    </div>
                    <div style="margin: 15px 0;">
                        <label style="display: block; margin-bottom: 5px;">标签（最多选择3个）</label>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <span class="tag-option" data-tag="紧急采购">紧急采购</span>
                            <span class="tag-option" data-tag="认证要求">认证要求</span>
                            <span class="tag-option" data-tag="大单采购">大单采购</span>
                            <span class="tag-option" data-tag="样品测试">样品测试</span>
                            <span class="tag-option" data-tag="技术咨询">技术咨询</span>
                        </div>
                    </div>
                    <div style="margin: 15px 0;">
                        <label>
                            <input type="checkbox" id="anonymousPost" checked>
                            匿名发布
                        </label>
                    </div>
                    <div style="text-align: right;">
                        <button class="layui-btn layui-btn-primary" id="submitQuestionBtn">
                            发布问题
                        </button>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                const layerIndex = layui.layer.open({
                    type: 1,
                    title: '发布问题',
                    area: ['600px', '500px'],
                    content: content
                });

                setTimeout(() => {
                    // 标签选择
                    $('.tag-option').on('click', function() {
                        if ($('.tag-option.selected').length >= 3 && !$(this).hasClass('selected')) {
                            this.showMessage('最多选择3个标签', 'warning');
                            return;
                        }
                        $(this).toggleClass('selected');
                    });

                    // 提交问题
                    $('#submitQuestionBtn').on('click', () => {
                        const title = $('#questionTitle').val();
                        const content = $('#questionContent').val();
                        const tags = $('.tag-option.selected').map(function() {
                            return $(this).data('tag');
                        }).get();
                        const anonymous = $('#anonymousPost').is(':checked');

                        if (!title || !content) {
                            this.showMessage('请填写完整的问题信息', 'warning');
                            return;
                        }

                        if (tags.length === 0) {
                            this.showMessage('请至少选择一个标签', 'warning');
                            return;
                        }

                        this.submitQuestion({
                            title,
                            content,
                            tags,
                            anonymous
                        });

                        layui.layer.close(layerIndex);
                    });
                }, 100);
            }
        }

        async submitQuestion(question) {
            try {
                const result = await ApiClient.post('createCommunityPostx', question);
                this.showMessage('问题发布成功', 'success');
                this.loadCommunityPosts();
            } catch (error) {
                this.showMessage('发布失败: ' + error.message, 'error');
            }
        }

        async showPostDetail(id) {
            try {


                // 显示加载中
                const loadingIndex = layui.layer.load(2);

                const result = await ApiClient.get('getPostDetail', {
                    id: id
                });
                layui.layer.close(loadingIndex);

                if (!result ) {
                    this.showMessage(result.msg || '加载失败', 'error');
                    return;
                }


                const post = result.post;
                const replies = result.replies || [];



                // 构建详情页面
                const content = this.buildPostDetailHtml(post, replies);




                if (window.layui && layui.layer) {
                    layui.layer.open({
                        type: 1,
                        title: post.title,
                        area: ['700px', '750px'],
                        content: content,
                        success: () => {
                            // 绑定点赞事件
                            //  this.bindLikeEvents();
                        }
                    });
                }

            } catch (error) {
                console.error('显示帖子详情失败:', error);
                this.showMessage('加载失败，请刷新重试', 'error');
            }
        }

        /**
         * 构建帖子详情HTML
         */
        buildPostDetailHtml(post, replies ) {


            // 用户信息显示
            const userInfo = post.is_anonymous ? '匿名用户' :
                (post.company_name || post.username || '用户:' + post.nickname);

            // 标签显示
            const tagsArray =  post.tags_array ? JSON.parse(post.tags_array) : [];
            const tagsHtml = tagsArray.length > 0
                ? `<div style="margin: 10px 0;">${tagsArray.map(tag =>
                    `<span style="background: #e8f4ff; color: #4a6baf; padding: 3px 8px; 
           border-radius: 3px; font-size: 12px; margin-right: 5px;">${tag}</span>`
                ).join('')}</div>`
                : '';


            return `
        <div style="padding: 20px;">
            <!-- 帖子内容 -->
            <div class="post-detail-header" style="margin-bottom: 30px;"   data-post-id="${post.id}">
              <input type="hidden" id="currentPostId" value="${post.id}">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h4 style="color: #4a6baf; margin: 0;">${this.escapeHtml(post.title)}</h4>
                    <span style="color: #999; font-size: 12px;">
                        ${post.create_time ? new Date(post.create_time).toLocaleString() : '未知时间'}
                    </span>
                </div>
                
                <div style="color: #666; margin-bottom: 10px;">
                    <span>发布者: ${this.escapeHtml(userInfo)}</span>
                    <span style="margin-left: 20px; color: #999;">
                        浏览: ${post.view_count || 0} 次
                    </span>
                </div>
                
                ${tagsHtml}
                
                <div style="color: #333; margin: 20px 0; line-height: 1.6; font-size: 14px;">
                    ${post.content_formatted || this.escapeHtml(post.content || '')}
                </div>
            </div>
            
            <!-- 回复列表 -->
            <div style="margin-top: 30px;">
                <h5 style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                    回复 (${replies.length})
                </h5>
                
                <div class="reply-container" style="max-height: 350px; overflow-y: auto; padding: 10px 0;">
                    ${replies.map(reply =>
                this.buildReplyHtml(reply)
            ).join('')}
                    
                    ${replies.length === 0 ? `
                        <div style="text-align: center; padding: 40px 0; color: #999;">
                            <i class="layui-icon" style="font-size: 48px;">&#xe613;</i>
                            <div style="margin-top: 10px;">暂无回复，快来第一个回复吧</div>
                        </div>
                    ` : ''}
                </div>
            </div>
            
            <!-- 回复框 -->
            <div style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 20px;">
                <textarea id="replyContent" 
                          class="layui-textarea" 
                          placeholder="输入您的回复..." 
                          rows="3"
                          style="width: 100%;" data-post-id="${post.id}"></textarea>
                <div style="text-align: right; margin-top: 10px;">
                    <button class="layui-btn layui-btn-primary" 
                            onclick="enhancedSupplyPage.submitReply(${post.id})">
                        发表回复
                    </button>
                </div>
            </div>
        </div>
    `;
        }

        /**
         * 构建回复HTML（支持无限级嵌套）
         */
        buildReplyHtml(reply, currentDepth = 0) {
            const userInfo = reply.nickname || '用户' + reply.user_id;
            const parentUserInfo = reply.parent_username || '';

            // 根据深度设置左边距
            const marginLeft = Math.min(currentDepth, 10) * 20; // 每级缩进20px，最多200px

            let replyHeader = '';
            if (parentUserInfo && currentDepth > 0) {
                replyHeader = `
            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">
                <strong style="color: #4a6baf;">${this.escapeHtml(userInfo)}</strong>
                回复
                <strong style="color: #4a6baf;">${this.escapeHtml(parentUserInfo)}</strong>
            </div>
        `;
            }

            // 构建子回复HTML
            let childrenHtml = '';
            if (reply.children && reply.children.length > 0) {
                childrenHtml = '<div class="reply-children" style="margin-top: 10px;">';
                reply.children.forEach(child => {
                    childrenHtml += this.buildReplyHtml(child, currentDepth + 1);
                });
                childrenHtml += '</div>';
            }

            // 判断是否显示"回复"按钮（限制最大深度）
            const showReplyButton = currentDepth < 5; // 最多允许5级回复

            return `
        <div class="reply-item" data-id="${reply.id}"   >
            <div style="display: flex; align-items: flex-start;">
                <img src="${reply.avatar || '/statics/images/avatar.png'}" 
                     style="width: 32px; height: 32px; border-radius: 50%; margin-right: 10px; object-fit: cover;">
                <div style="flex: 1;">
                    
                 <span style="display: none"> 
${replyHeader}
 </span>  
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div style="flex: 1;">
                          
                                <div class="rpost_name"  >
                                      ${this.escapeHtml(userInfo)}
                                </div>
                           
                            
                            <div  class="rpost_cont">
                               : ${reply.content_formatted || this.escapeHtml(reply.content || '')}
                            </div>
                        </div>
                        
                       
                    </div>
                    
                    <div style="font-size: 12px; color: #999;">
                    
                     
                            ${reply.create_time_formatted || ''}
                       
                        <a href="javascript:;" 
                           class="like-reply-btn" 
                           data-id="${reply.id}" 
                           onclick="enhancedSupplyPage.likeReply(${reply.id}, this)"
                           style="margin-right: 15px; text-decoration: none; display: none">
                            <i class="layui-icon">&#xe6c6;</i> 
                            <span class="like-count">${reply.like_count || 0}</span>
                        </a>
                        
                        ${showReplyButton ? `
                            <a href="javascript:;" 
                               onclick="enhancedSupplyPage.replyToReply(${reply.id})"
                               style="text-decoration: none;">
                                <i class="layui-icon">&#xe611;</i> 回复
                            </a>
                        ` : ''}
                    </div>
                    
                    ${childrenHtml}
                </div>
            </div>
        </div>
    `;
        }


        /**
         * 构建楼中楼回复HTML
         */
        buildNestedRepliesHtml(nestedReplies) {
            const limitedReplies = nestedReplies.slice(0, 3); // 默认显示前3条
            const hasMore = nestedReplies.length > 3;

            const repliesHtml = limitedReplies.map(reply => {
                const userInfo = reply.company_name || reply.nickname || '用户' + reply.user_id;
                const parentUserInfo = reply.parent_company_name || reply.nickname || '用户';

                return `
            <div class="nested-reply" data-id="${reply.id}" 
                 style="margin-top: 10px; padding: 8px; background: #f8f9fa; border-radius: 4px;">
                <div style="font-size: 12px; color: #666;">
                    <strong style="color: #4a6baf;">
                        ${this.escapeHtml(userInfo)}
                    </strong>
                    回复
                    <strong style="color: #4a6baf;">
                        ${this.escapeHtml(parentUserInfo)}
                    </strong>
                    <span style="font-size: 11px; color: #999; margin-left: 6px;">
                        ${reply.create_time_formatted || ''}
                    </span>
                </div>
                <div style="margin-top: 4px; color: #333; line-height: 1.5; font-size: 12px;">
                    ${reply.content_formatted || this.escapeHtml(reply.content || '')}
                </div>
                <div style="margin-top: 4px; font-size: 11px; color: #999;">
                    <a href="javascript:;" 
                       class="like-reply-btn" 
                       data-id="${reply.id}" 
                       onclick="enhancedSupplyPage.likeReply(${reply.id}, this)"
                       style="margin-right: 10px; text-decoration: none;display:none">
                        <i class="layui-icon" style="font-size: 11px; ">&#xe6c6;</i> 
                        <span class="like-count">${reply.like_count || 0}</span>
                    </a>
                    <a href="javascript:;" 
                       onclick="enhancedSupplyPage.replyToReply(${reply.id})"
                       style="text-decoration: none;">
                        <i class="layui-icon" style="font-size: 11px;">&#xe611;</i> 回复
                    </a>
                </div>
            </div>
        `;
            }).join('');

            let moreButtonHtml = '';
            if (hasMore) {
                moreButtonHtml = `
            <div style="margin-top: 5px; text-align: center;">
                <a href="javascript:;" 
                   style="color: #4a6baf; font-size: 11px;"
                   onclick="enhancedSupplyPage.showAllNestedReplies(${nestedReplies[0].parent_id})">
                    查看全部 ${nestedReplies.length} 条回复
                </a>
            </div>
        `;
            }

            return `
        <div class="nested-replies-container" style="margin-top: 10px;">
            ${repliesHtml}
            ${moreButtonHtml}
        </div>
    `;
        }

        submitReply(postId) {
            const content = $('#replyContent').val().trim();

            if (!content) {
                this.showMessage('请输入回复内容', 'warning');
                return;
            }

            if (content.length > 1000) {
                this.showMessage('回复内容不能超过1000字', 'warning');
                return;
            }

            try {
                ApiClient.post('/index/supply/submitReply', {
                    post_id: postId,
                    content: content
                }).then(result => {

                    if (result.reply_id > 0) {
                        this.showMessage('回复成功', 'success');

                        // 添加回复到页面
                        this.addReplyToPage(postId, {
                            id: result.reply_id,
                            content: result.reply_content,
                            create_time: new Date().toLocaleString(),
                            user: {
                                username: '当前用户',
                                avatar: '/statics/images/avatar.png'
                            }
                        });

                        // 清空输入框
                        $('#replyContent').val('');

                    } else {
                        this.showMessage(result.msg || '回复失败', 'error');
                    }
                }).catch(error => {
                    this.showMessage('回复失败: ' + error.message, 'error');
                });

            } catch (error) {
                this.showMessage('请求失败，请检查网络连接', 'error');
            }
        }

        /**
         * 添加回复到页面
         */
        addReplyToPage(postId, replyData) {
            const replyHtml = `
        <div class="reply-item" style="border-bottom: 1px solid #eee; padding: 15px 0;">
            <div style="display: flex; align-items: flex-start;">
                <img src="${replyData.user.avatar}" 
                     style="width: 32px; height: 32px; border-radius: 50%; margin-right: 10px;">
                <div style="flex: 1;">
                    <div style="font-weight: 500; color: #4a6baf;">
                        ${replyData.user.username}
                        <span style="font-size: 12px; color: #999; margin-left: 10px;">
                            ${replyData.create_time}
                        </span>
                    </div>
                    <div style="margin-top: 8px; color: #333; line-height: 1.6;">
                        ${this.escapeHtml(replyData.content)}
                    </div>
                    <div style="margin-top: 8px; font-size: 12px; color: #999;">
                        <a href="javascript:;" style=" display: none" onclick="enhancedSupplyPage.likeReply(${replyData.id})" style="margin-right: 15px;">
                            <i class="layui-icon">&#xe6c6;</i> 赞
                        </a>
                        <a href="javascript:;" onclick="enhancedSupplyPage.replyToReply(${replyData.id})">
                            <i class="layui-icon">&#xe611;</i> 回复
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;

            // 找到最近的回复容器并添加
            const $container = $('.reply-container:first');
            if ($container.length) {
                $container.prepend(replyHtml);
            } else {
                // 如果没有回复容器，创建一个
                const $repliesSection = $(`
            <div style="margin-top: 20px;">
                <h5>所有回复</h5>
                <div class="reply-container">
                    ${replyHtml}
                </div>
            </div>
        `);

                // 插入到回复框后面
                $('#replyContent').closest('div').after($repliesSection);
            }

            // 更新回复计数
            const $replyCount = $(`.post[data-id="${postId}"] .reply-count`);
            if ($replyCount.length) {
                const currentCount = parseInt($replyCount.text()) || 0;
                $replyCount.text(currentCount + 1);
            }
        }


        /**
         * 楼中楼回复
         */
        async replyToReply(parentReplyId) {
            try {
                // 获取被回复的用户名
                const $parentReply = $(`.reply-item[data-id="${parentReplyId}"]`);
                let repliedUserName = '用户';

                // 从回复项中提取用户名
                const $usernameElement = $parentReply.find('[style*="color: #4a6baf"]').first();
                if ($usernameElement.length) {
                    repliedUserName = $usernameElement.text().trim();
                }

                // 检查当前回复深度
                const currentDepth = this.calculateReplyDepth($parentReply);
                if (currentDepth >= 5) {
                    this.showMessage('回复层级过深，无法继续回复', 'warning');
                    return;
                }

                // 弹出回复框
                if (window.layui && layui.layer) {
                    layui.layer.prompt({
                        formType: 2,
                        title: `回复 ${repliedUserName}`,
                        area: ['500px', '200px'],
                        value: '',
                        btn: ['确定', '取消']
                    }, async (content, index) => {
                        layui.layer.close(index);

                        if (!content || content.trim().length < 2) {
                            this.showMessage('回复内容至少2个字', 'warning');
                            return;
                        }

                        if (content.length > 500) {
                            this.showMessage('回复内容不能超过500字', 'warning');
                            return;
                        }

                        // 提交回复
                        try {
                            const result = await ApiClient.post('replyToReply', {
                                parent_reply_id: parentReplyId,
                                content: content.trim()
                            });

                            if (result.reply_id > 0) {
                                this.showMessage('回复成功', 'success');

                                // 重新加载回复列表
                                this.reloadReplies();
                            } else {
                                this.showMessage(result.msg || '回复失败', 'error');
                            }
                        } catch (error) {
                            this.showMessage('回复失败: ' + error.message, 'error');
                        }
                    });
                }
            } catch (error) {
                console.error('楼中楼回复失败:', error);
                this.showMessage('操作失败，请重试', 'error');
            }
        }

        /**
         * 计算回复深度
         */
        calculateReplyDepth($replyElement) {
            let depth = 0;
            let $current = $replyElement;

            // 通过margin-left计算深度
            const marginLeft = parseInt($current.css('margin-left')) || 0;
            depth = Math.floor(marginLeft / 20);

            return Math.min(depth, 10);
        }

        /**
         * 重新加载回复列表
         */
        async reloadReplies() {
            try {
                const postId =  $('#currentPostId').val() ;

                if (!postId) {
                    this.showMessage('无法获取帖子ID', 'error');
                    return;
                }

                // 显示加载中
                const $replyContainer = $('.reply-container');
                const originalHtml = $replyContainer.html();
                $replyContainer.html('<div style="text-align: center; padding: 20px; color: #999;">加载中...</div>');

                // 重新获取帖子详情
                const result = await ApiClient.get('getPostDetail', { id: postId });

                if (result ) {
                    // 重新构建回复列表
                    this.buildReplyList(result.replies);
                } else {
                    $replyContainer.html(originalHtml);
                    this.showMessage(result.msg || '加载失败', 'error');
                }
            } catch (error) {
                console.error('重新加载回复失败:', error);
                //this.showMessage('刷新失败', 'error');
            }
        }

        /**
         * 构建回复列表（无限级）
         */
        buildReplyList(replies) {
            let html = '';

            if (replies && replies.length > 0) {
                replies.forEach(reply => {
                    html += this.buildReplyHtml(reply);
                });
            } else {
                html = `
            <div style="text-align: center; padding: 40px 0; color: #999;">
                <i class="layui-icon" style="font-size: 48px;">&#xe613;</i>
                <div style="margin-top: 10px;">暂无回复，快来第一个回复吧</div>
            </div>
        `;
            }

            const $replyContainer = $('.reply-container');
            $replyContainer.html(html);
            $replyContainer.data('post-id', replies[0]?.post_id || 0);
        }

        /**
         * 添加楼中楼回复到页面
         */
        addNestedReply(replyData, parentReplyId) {
            const nestedReplyHtml = `
        <div class="nested-reply" data-id="${replyData.reply_id}" 
             style="margin-left: 48px; padding: 10px 0; border-top: 1px dashed #eee;">
            <div style="display: flex; align-items: flex-start;">
                <img src="${replyData.user_info.avatar}" 
                     style="width: 28px; height: 28px; border-radius: 50%; margin-right: 10px; object-fit: cover;">
                <div style="flex: 1;">
                    <div style="font-size: 13px; color: #666;">
                        <strong style="color: #4a6baf;">
                            ${replyData.user_info.company_name || replyData.user_info.username}
                        </strong>
                        回复
                        <strong style="color: #4a6baf;">
                            ${replyData.replied_user_info.company_name || replyData.replied_user_info.username}
                        </strong>
                        <span style="font-size: 11px; color: #999; margin-left: 8px;">
                            ${replyData.create_time || '刚刚'}
                        </span>
                    </div>
                    <div style="margin-top: 5px; color: #333; line-height: 1.5; font-size: 13px;">
                        ${this.escapeHtml(replyData.reply_content)}
                    </div>
                    <div style="margin-top: 5px; font-size: 11px; color: #999;">
                        <a href="javascript:;" 
                           class="like-reply-btn" 
                           data-id="${replyData.reply_id}" 
                           onclick="enhancedSupplyPage.likeReply(${replyData.reply_id}, this)"
                           style="margin-right: 10px; text-decoration: none;display:none">
                            <i class="layui-icon" style="font-size: 11px;">&#xe6c6;</i> 
                            <span class="like-count">0</span>
                        </a>
                        <a href="javascript:;" 
                           onclick="enhancedSupplyPage.replyToReply(${replyData.reply_id})"
                           style="text-decoration: none;">
                            <i class="layui-icon" style="font-size: 11px;">&#xe611;</i> 回复
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;

            // 查找父级回复并添加楼中楼回复
            const $parentReply = $(`.reply-item[data-id="${parentReplyId}"]`);
            if ($parentReply.length) {
                // 检查是否已有楼中楼区域
                let $nestedContainer = $parentReply.find('.nested-replies-container');

                if (!$nestedContainer.length) {
                    // 创建楼中楼容器
                    $parentReply.append(`
                <div class="nested-replies-container" 
                     style="margin-left: 48px; margin-top: 10px; border-left: 2px solid #e8f4ff; padding-left: 10px;">
                </div>
            `);
                    $nestedContainer = $parentReply.find('.nested-replies-container');
                }

                // 添加回复
                $nestedContainer.append(nestedReplyHtml);

                // 显示"查看更多"按钮（如果有多个回复）
                if ($nestedContainer.children().length > 3) {
                    if (!$nestedContainer.find('.show-more-nested').length) {
                        $nestedContainer.append(`
                    <div style="text-align: center; padding: 5px;">
                        <a href="javascript:;" class="show-more-nested" 
                           style="color: #4a6baf; font-size: 12px;"
                           onclick="enhancedSupplyPage.toggleNestedReplies(${parentReplyId}, this)">
                            查看更多回复
                        </a>
                    </div>
                `);
                    }
                }
            }
        }

        /**
         * 展开/收起楼中楼回复
         */
        toggleNestedReplies(parentReplyId, linkElement) {
            const $container = $(linkElement).closest('.nested-replies-container');
            const $nestedReplies = $container.find('.nested-reply');

            if ($container.hasClass('expanded')) {
                // 收起：只显示前3条
                $nestedReplies.each((index, element) => {
                    if (index >= 3) {
                        $(element).hide();
                    }
                });
                $(linkElement).text('查看更多回复');
                $container.removeClass('expanded');
            } else {
                // 展开：显示所有
                $nestedReplies.show();
                $(linkElement).text('收起回复');
                $container.addClass('expanded');
            }
        }


        /**
         * HTML转义
         */
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }




        // ========== 14. 绩效追踪 ==========
        initPerformanceTracking() {
            console.log('📈 初始化绩效追踪...');

            // 绑定供应商查看事件
            $(document).on('click', '.view-supplier', async (e) => {
                const id = $(e.target).data('id');
                await this.showSupplierPerformance(id);
            });
        }

        async showSupplierPerformance(id) {
            try {
                // 调用后端API获取供应商绩效数据
                const performance = await ApiClient.get('getRiskAssessment', {
                    supplier_id: id
                });

                this.showSupplierPerformanceModal(performance, id);
            } catch (error) {
                console.error('获取供应商绩效失败:', error);
                this.showSupplierPerformanceModal(null, id);
            }
        }

        showSupplierPerformanceModal(performance, id) {
            const content = `
                <div style="padding: 20px;">
                    <h4>供应商绩效评估</h4>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 15px 0;">
                        <div style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: #4a6baf;">
                            供应商绩效报告
                        </div>
                        
                        ${performance && performance.risk_level ? `
                            <div style="margin-bottom: 15px;">
                                <span style="padding: 5px 10px; background: ${this.getRiskLevelColor(performance.overall_risk)};
                                        color: white; border-radius: 4px; font-weight: 500;">
                                    ${performance.risk_level}风险 (${performance.overall_risk}%)
                                </span>
                            </div>
                        ` : ''}
                        
                        <div class="performance-metrics">
                            <div class="metric">
                                <span class="label">交付风险</span>
                                <span class="value">${performance?.indicators?.delivery || 0}%</span>
                            </div>
                            <div class="metric">
                                <span class="label">质量风险</span>
                                <span class="value">${performance?.indicators?.quality || 0}%</span>
                            </div>
                            <div class="metric">
                                <span class="label">价格风险</span>
                                <span class="value">${performance?.indicators?.price || 0}%</span>
                            </div>
                            <div class="metric">
                                <span class="label">响应风险</span>
                                <span class="value">${performance?.indicators?.response || 0}%</span>
                            </div>
                        </div>
                    </div>
                    
                    ${performance?.recommendations ? `
                        <div style="margin: 20px 0;">
                            <h5>改进建议</h5>
                            <div style="background: #fff8e1; padding: 10px; border-radius: 4px;">
                                ${Array.isArray(performance.recommendations)
                ? performance.recommendations.map(rec => `<p>✓ ${rec}</p>`).join('')
                : `<p>${performance.recommendations}</p>`
            }
                            </div>
                        </div>
                    ` : ''}
                    
                    <div style="margin-top: 20px; text-align: center;">
                        <button class="layui-btn layui-btn-primary" onclick="enhancedSupplyPage.downloadPerformanceReport(${id})">
                            下载绩效报告
                        </button>
                        <button class="layui-btn layui-btn-normal" onclick="enhancedSupplyPage.contactSupplier(${id})">
                            联系供应商
                        </button>
                    </div>
                </div>
            `;

            if (window.layui && layui.layer) {
                layui.layer.open({
                    type: 1,
                    title: '供应商绩效评估',
                    area: ['500px', '400px'],
                    content: content
                });
            }
        }

        getRiskLevelColor(riskScore) {
            if (riskScore >= 80) return '#4CAF50';
            if (riskScore >= 60) return '#FF9800';
            return '#F44336';
        }

        downloadPerformanceReport(id) {
            this.showMessage('绩效报告下载功能开发中...', 'info');
        }

        // ========== 辅助方法 ==========
        showMessage(message, type) {
            const icons = {
                success: '&#xe60c;',
                warning: '&#xe60b;',
                error: '&#x1006;',
                info: '&#xe60a;'
            };

            if (window.layui && layui.layer) {
                const icon = type === 'success' ? 1 : type === 'error' ? 2 : 0;
                layui.layer.msg(message, {
                    icon: icon,
                    time: 2000
                });
            } else {
                alert(message);
            }
        }

        bindGlobalEvents() {
            // 触发对比列表更新事件
            $(document).on('compareListUpdated', () => {
                this.updateCompareBar();
                this.updateMatchAnalysis();
            });

            // 窗口调整大小时重新计算布局
            $(window).on('resize', () => {
                this.handleResize();
            });
        }

        handleResize() {
            // 窗口调整大小时的处理
            if (this.priceTrendChart) {
                this.priceTrendChart.resize();
            }
        }

        // ========== 定时任务 ==========
        startTimers() {
            // 仪表板数据更新
            setInterval(() => this.updateDashboardData(), CONFIG.refreshInterval);

            // 自动保存对比列表
            setInterval(() => this.saveCompareListToStorage(), 30000);

            // 检查新通知
            setInterval(() => this.checkNewNotifications(), 60000);

            // 更新市场情报
            setInterval(() => this.updateMarketIntelligence(), 300000);
        }

        async checkNewNotifications() {
            try {
                const notifications = await ApiClient.get('getNotifications');
                if (notifications && notifications.length > 0) {
                    const newCount = notifications.filter(n => !n.is_read).length;
                    if (newCount > 0) {
                        GlobalState.notifications = notifications;
                        this.renderNotifications();
                        this.updateNotificationBadge();
                    }
                }
            } catch (error) {
                console.error('检查新通知失败:', error);
            }
        }

        // ========== 初始化数据加载 ==========
        async loadInitialData() {
            try {
                // 显示加载状态
                this.showLoading();

                // 并行加载数据
                await Promise.all([
                    this.updateDashboardData(),
                    this.loadSupplierRanking(),
                    this.loadCategoryHotRank(),
                    this.loadMarketIntelligence()
                ]);

                // 加载个性化推荐（需要用户登录）
                if (GlobalState.userId) {
                    await this.loadPersonalizedRecommendations('browsing');
                }

            } catch (error) {
                console.error('加载初始数据失败:', error);
                this.showMessage('部分数据加载失败，请刷新页面重试', 'warning');
            } finally {
                this.hideLoading();
            }
        }

        showLoading() {
            // 可以添加全局加载动画
            $('body').append('<div class="global-loading"><div class="loading-spinner"></div></div>');
        }

        hideLoading() {
            $('.global-loading').remove();
        }

        // ========== 公共接口方法 ==========
        async quickQuote(productId) {
            try {
                const result = await ApiClient.post('quickQuote', {
                    product_id: productId,
                    quantity: 1,
                    requirements: '请提供详细报价'
                });

                this.showMessage('询价请求已发送，供应商将在2小时内回复', 'success');
                return result;
            } catch (error) {
                this.showMessage('询价失败: ' + error.message, 'error');
            }
        }


       async showPriceModal (productId,title) {
            $('#entityId').val(productId)
            $('#proname').val(title)
            $('#priceModalOverlay').fadeIn();
            $('#priceModalContainer').fadeIn();

            // 自动填充产品名称和数量

            $('#proamount').val($('#productNum').val());
        }





        async applySample(productId, quantity = 1, purpose = '样品测试') {
            try {
                const result = await ApiClient.post('applySample', {
                    product_id: productId,
                    quantity: quantity,
                    purpose: purpose,
                    contact_info: '请填写联系方式'
                });

                this.showMessage('样品申请已提交', 'success');
                return result;
            } catch (error) {
                this.showMessage('样品申请失败: ' + error.message, 'error');
            }
        }

        async getPriceTrend(productId, period = '30d') {
            try {
                const result = await ApiClient.get('getPriceTrend', {
                    product_id: productId,
                    period: period
                });

                return result;
            } catch (error) {
                console.error('获取价格趋势失败:', error);
                return null;
            }
        }



        // ========== 工具方法 ==========
        isDataEmpty() {
            return !GlobalState.realData.dashboard &&
                !GlobalState.realData.supplierRanking &&
                !GlobalState.realData.categoryHotRank;
        }

        showEmptyState() {
            // 可以在页面上显示空数据提示
            console.log('数据为空，显示空状态');
        }

        showErrorState() {
            // 显示错误状态
            console.log('显示错误状态');
        }
    }

    // ========== 页面加载初始化 ==========
    $(document).ready(function() {
        // 等待必需库加载
        const checkLibraries = setInterval(() => {
            if (typeof $ !== 'undefined') {
                clearInterval(checkLibraries);

                // 初始化增强版供应页面
                window.enhancedSupplyPage = new EnhancedSupplyPage();

                // 绑定表单提交
                $("#demandForm").on('submit', function(e) {
                    e.preventDefault();
                    var form = $(this);

                    $.ajax({
                        url: form.attr("action"),
                        type: "POST",
                        data: form.serialize(),
                        dataType: "json",
                        success: function(res) {
                            if (res.code == 1) {
                                enhancedSupplyPage.showMessage(res.msg, 'success');
                                $("#modal").hide();
                                form[0].reset();
                                $("#category_id").html('<option value="">请先选择一级分类</option>').prop("disabled", true);
                            } else {
                                enhancedSupplyPage.showMessage(res.msg || "提交失败，请重试", 'error');
                            }
                        },
                        error: function() {
                            enhancedSupplyPage.showMessage("网络错误，请稍后再试", 'error');
                        }
                    });
                });
            }
        }, 100);

        // 关闭弹窗
        $('#priceModalCloser, #priceModalOverlay, #cancelBtn').on('click', function() {
            $('#priceModalOverlay').fadeOut();
            $('#priceModalContainer').fadeOut();
        });
        // 提交询价请求
        $('#submitBtn').on('click', function() {
            var title = $('#proname').val();
            var buyamount = $('#proamount').val();
            var phone = $('#phonenum').val();

            // 简单验证
            if (!title || !buyamount || !phone) {
                alert('请填写完整信息');
                return;
            }

            if (!/^1[3-9]\d{9}$/.test(phone)) {
                alert('请输入有效的手机号码');
                return;
            }

            // 显示加载中
            var $btn = $(this);
            $btn.html('提交中...').prop('disabled', true);

            // 直接提交到后端
            $.post('/index/supply/messageApi', {
                entityId: $('#entityId').val(),
                title: title,
                buyamount: buyamount,
                phone: phone
            }, function(res) {
                if (res.success) {
                    // 成功
                    $('#priceModalOverlay').fadeOut();
                    $('#priceModalContainer').fadeOut();
                    alert('询价请求已提交成功！供应商将尽快联系您');
                    $('#phonenum').val(''); // 清空手机号
                } else {
                    alert(res.message || '提交失败');
                }
                $btn.html('获取报价').prop('disabled', false);
            }).fail(function() {
                alert('网络错误，请稍后重试');
                $btn.html('获取报价').prop('disabled', false);
            });
        });

    });

})(jQuery);