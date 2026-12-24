var limit = 60;
var numData = $("#numData").data('numData');
if(numData){
    limit = numData;
}
let checkedGoods = [{
    id:0,
    price: 0,
    num: 1,
    rule_id: 0,
    type:1,
    pinname:''
}];
var globalUt = globalUt || {};

$(function () {



    $(".toggle-type a").click(function () {
        $(this).addClass('is-active').siblings().removeClass('is-active') ;
        var fild = $(this).attr('data-field');
        if(fild == 'horizontal'){
            // $(".filterWrap").show();
            // $(".vertical-result").hide();
            $("#selected_filter").css({'display':'flex'})
        }else{
            // $(".filterWrap").hide();
            // $(".vertical-result").show();
            $("#selected_filter").css({'display':'block'})
        }
        // vertical
    })

    $("#tab-num li").click(function () {
        $(this).addClass('is-active').siblings().removeClass('is-active');
        var nname = $(this).attr('data-name');
        var bk = $(".filter-classify-block");
        bk.each(function (i,r) {
            if(nname == $(this).attr('data-name')) {
                $(".filter-classify-block").hide();
                $(this).show();
            }
        })

    })


    var data = {'id': catid, 'level': level,'limit':limit };
    htmlPostAjax(data);
    changeHtml()
    $(".rmore span").click(function(){
        var id = $(this).attr('data-id');
        $(".rmore span").addClass('act');
        $(this).removeClass('act');

        if(id == 1){
            $("#l1").addClass('showmore').removeClass('hidemore');
            $("#l2").addClass('hidemore').removeClass('showmore');

        }else{
            $("#l1").addClass('hidemore').removeClass('showmore');
            $("#l2").addClass('showmore').removeClass('hidemore');

        }

    })


    $("#chk").click(function () {


        if ($(this).is(":checked")) {
            var data = {'id': catid, 'level': level ,'stock':1};
        } else {
            var data = {'id': catid, 'level': level ,'stock':2};
        }
        htmlPostAjax(data);
    })


    // $("#zhedie").click(function () {


    //     if ($(this).attr('data-type') == 1 ) {
    //         var data = {'id': catid, 'level': level ,'zhedie':1};
    //         $(this).html('替代品展开');
    //         $(this).attr('data-type',2);
    //     } else {
    //         $(this).html('替代品合并');
    //         $(this).attr('data-type',1);
    //         var data = {'id': catid, 'level': level ,'zhedie':0};
    //     }


    //   data =  $("#dataCache").data('cacheData');

    //     htmlPostAjax(data);
    // })
    
    
$("#zhedie").click(function () {
    if ($(this).attr('data-type') == 1) {
        var data = {'id': catid, 'level': level, 'zhedie': 1};
        $(this).html('替代品展开');
        $(this).attr('data-type', 0);
    } else {
        $(this).html('替代品合并');
        $(this).attr('data-type', 1);
        var data = {'id': catid, 'level': level, 'zhedie': 0};
    }

    // 获取缓存的筛选数据（包含属性、品牌、供应商等）
    var cacheData = $("#dataCache").data('cacheData');
    
    // 获取当前所有筛选参数
    var minprice = $(".minprice").val() || 0;
    var maxprice = $(".maxprice").val() || 0;
    var bnum = $(".bnum").val() || 0;
    var search = $("#res-inp").val() || '';
    var stock = $('#chk').is(":checked") ? 1 : 2;
    var sortname = $(".sort_menu .item_active").attr('data-name') || 'id';
    var sorttype = $(".sort_menu .item_active").attr('data-type') || 'desc';
    var brand_id = $("#brand_id").data('brand_id') || 0;
    var seller_id = $("#seller_id").data('seller_id') || 0;
    var shudi_id = $("#shudi_id").data('shudi_id') || 0;
    
    // 构建完整的参数对象
    var currentParams = {
        'id': catid,
        'level': level,
        'limit': limit,
        'minprice': minprice,
        'maxprice': maxprice,
        'bnum': bnum,
        'search': search,
        'stock': stock,
        'sortname': sortname,
        'sorttype': sorttype,
        'brand_id': brand_id,
        'seller_id': seller_id,
        'shudi_id': shudi_id
    };
    
    // 合并所有参数：基础参数 → 缓存数据 → zhedie 数据（优先级最高）
    if (cacheData) {
        data = $.extend({}, currentParams, cacheData, data);
    } else {
        data = $.extend({}, currentParams, data);
    }

    htmlPostAjax(data);
});

    $(".moren").click(function () {
        var minprice =$(".minprice").val();
        var maxprice =$(".maxprice").val();
        var bnum =$(".bnum").val();
        $(".minprice").val('')
        $(".maxprice").val('');
        $(".bnum").val('');
        var data = {'id': catid, 'level': level ,'minprice':0,'maxprice':0,'bnum':0};
        htmlPostAjax(data);

    })
    $(".yingyong").click(function () {
        var minprice =$(".minprice").val();
        var maxprice =$(".maxprice").val();
        var bnum =$(".bnum").val();
        var data = {'id': catid, 'level': level ,'minprice':minprice,'maxprice':maxprice,'bnum':bnum};

        htmlPostAjax(data);
    })

    $(".sort_menu .goods_cate_item").click(function () {
        $(".sort_menu .goods_cate_item i").hide();
        $(this).find('i').show();

        var $this = $(this);
        var name = $this.attr('data-name');
        var type = $this.attr('data-type');
        var arr = $this.attr('data-arr');

        // 移除其他项的激活状态
        $(".sort_menu .goods_cate_item").removeClass('item_active');
        $this.addClass('item_active');

        // 处理特殊字段（不需要排序切换的字段）
        var specialFields = ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'];

        if (name == 'default') {
            // 默认排序
            name = 'id';
            type = 'desc';
            arr = 'down';
        } else if (specialFields.includes(name)) {
            // 特殊字段，不切换排序方向
            type = 'desc'; // 固定排序方向
            arr = 'down';  // 固定箭头方向
        } else {
            // 普通排序字段（价格、浏览量等）
            if (arr == 'down') {
                // 当前是降序，切换到升序
                type = 'asc';
                arr = 'up';
                $this.find('i').removeClass('down').addClass('up');
                $this.find('i').html('&#xe619;'); // 向上箭头
            } else {
                // 当前是升序或无状态，切换到降序
                type = 'desc';
                arr = 'down';
                $this.find('i').removeClass('up').addClass('down');
                $this.find('i').html('&#xe61a;'); // 向下箭头
            }

            // 更新数据属性
            $this.attr('data-arr', arr);
            $this.attr('data-type', type);
        }

        var data = {
            'id': catid,
            'level': level,
            'sortname': name,
            'sorttype': type
        };

        htmlPostAjax(data);
    });



})



/**
 *
 * @param data
 */
function htmlPostAjax(data) {
    data.zhedie = parseInt($('#zhedie').attr('data-type')) || 0;

    var url = '/index/cate/ajaxPro/';
    var html = '';
    var html1 = '';

    $(".mceng").show();
    $(".mceng").html('<div class="mcengbox"><i class="layui-icon layui-anim layui-anim-rotate layui-anim-loop">&#xe63d;</i></div>');

    // $("#cate_tr").html('<td colspan="7" style="text-align: center"><i class="layui-icon layui-anim layui-anim-rotate layui-anim-loop">&#xe63d;</i></td>');

    $.post(
        url,
        data,
        function (res) {

            $(".mceng").hide();
            if (res.code == 0) {
                html2 = onThtml(res.data.nut);
                $("#filter_keys").html(html2);
                var inf = res.data.list;


                if(inf.total > 0){

                    inf.data.forEach(function (item, index) {
                        html = htmlAjax(item, html,res.data.group_id);

                        html1 = htmlAjaximg(item, html1,res.data.group_id);
                    })

                }else{
                    html ='<span class="no-res">抱歉，没有找到相关的商品</span>'
                    html1 ='<span class="no-res">抱歉，没有找到相关的商品</span>'
                }


                $("#cate_tr").html(html);
                $("#gimg").html(html1);

                $("#count").html(res.data.list.total);
                $(".resnum #count1").html(res.data.list.total);


                if (res.data.arrlist || res.data.gslist || res.data.gblist  )  {

                    if(res.data.gslist.length > 0){
                        htmls = onHtml1(res.data.gslist,1,res.data.gslist.length);
                    }else{
                        htmls ='';
                    }

                    if( res.data.gblist.length > 0 ){
                        htmlb = onHtml1(res.data.gblist,2);
                    }else{
                        htmlb ='';
                    }

                    if( res.data.shudi.length > 0 ){
                        htmly = onHtml1(res.data.shudi,3);
                    }else{
                        htmly ='';
                    }

                    if (res.data.arrlist){
                        html1 = onHtml(res.data.arrlist);
                    }else{
                        html1 ='';
                    }
                    $("#selected_filter").html(htmls+htmlb+htmly+html1)
                    changeHtml()
                    xClear(data);
                    searchName();

                }



                getPage(inf.current_page,inf.last_page,inf.per_page,inf.total);

                $("#list_pagination a").click(function () {
                    var page = $(this).attr("data-no")
                    data = setData(catid,level,page,limit)
             
                    htmlPostAjax(data);
                })

                $("#pagebnt").click(function(){
                    var page =$("#ntxt").val();
                    data = setData(catid,level,page,limit)
                    htmlPostAjax(data);
                })
                $("#list_pageNum").click(function () {
                    $(this).find("ul").show();
                    $(this).find("ul li").click(function () {
                        var  num = $(this).attr('data-num');
                        $(this).addClass('is-active').siblings().removeClass('is-active');
                        $("#list_pageNum").find("p span").html($(this).html());
                        $("#numData").data('numData',num);
                        limit = num;

                        var data = {'id': catid, 'level': level,'limit':limit };
                        htmlPostAjax(data);


                    })
                })

                zoomBox();
                getPdf();
                addnums();
                minnums();
                addcart();
                coll();
                onbuy();
                getCname();
                addposter();
                fs()
                setupQuantityListeners();
                setupQuantityListeners1();
                // 初始化所有商品的总额
                setTimeout(function() {
                    $(".nums").each(function() {
                        var id = $(this).attr('id').replace('productNum', '').replace('product1Num', '');
                        calculateTotal(id);
                    });
                }, 200);



            } else {
                $("#cate_tr").html('没有该产品');
                $("#list_pagination").html('');
                $("#count").html(0);
                $(".resnum #count1").html(0);
                //失败或无数据
                layer.msg('没有该产品！');

            }
        })

}

/**
 *
 * @param obj
 */
function changeHtml() {

    $(".filterItm_lst").change(function () {
        var obj = $(this);
        var da = obj.attr('data-name');
        var nda = da.replace('attr_', '');
        var nd = obj.attr('data-nid')
        var tname = obj.val();
        var tid = nd.replace('item','')
        var nid = obj.val();
        var ut = {};
        var die = $("#zhedie").attr('data-type');

        if( nd == 'seller_id' ){
            var seller_id = tname;
            $("#seller_id").data('seller_id',seller_id);

        }else if(nd == 'brand_id'){
            var brand_id = tname;
            $("#brand_id").data('brand_id',brand_id);
        }else if(nd == 'shudi_id'){
            var shudi_id = tname;
            $("#shudi_id").data('shudi_id',shudi_id);
        }else{


// 处理当前点击的项目
            globalUt[tid] = {
                title: [nda],
                name: [obj.find('option:selected').text()],
                id: [obj.find('option:selected').val()],

            };

// 保存到 DOM 元素
            $("#attrs").data('attrs', globalUt);

        }

        $("#filter_clear").show();
        brand_id = $("#brand_id").data('brand_id')
        seller_id =$("#seller_id").data('seller_id')
        shudi_id =$("#shudi_id").data('shudi_id')

if(die == 0){
    die =1
}else{
    die =0
}

        let data = {
            'id': catid,
            'name': nda,
            'tname': tname,
            'nid': nid,
            'ut':globalUt,
            'brand_id':brand_id,
            'seller_id':seller_id,
            'shudi_id':shudi_id,
            'limit':limit,
            'zhedie':die
        };


        $("#dataCache").data('cacheData',data);

        htmlPostAjax(data);


    })


}

/**
 *
 * @param item
 * @param html
 * @returns {*}
 */


function htmlAjax(item, html,group_id) {

    return  htmlAjaxOne(item, html,group_id);

}


function htmlAjaxOne(item, html,group_id) {
    html += '<tr><td>';
    if(item.is_hot == 1 ){
        html += '<div class="tag">热门</div>' ;
    }else  if(item.is_recommend == 1 ){
        html += '<div class="tag">推荐</div>' ;
    }else if(item.new == 1 ){
        html += '<div class="tag">新品</div>' ;
    }
    html +=  '<div class="zoomBox"> <div class="zoom"><i class="layui-icon">&#xe615;</i></div> <a target="_blank" title="'+item.name+'" href="/goods/'+item.goods_id+'.html"><img src="' + item.slider_image + '" /> </a></div></td>';
    html += '<td class="namesku"> '+openHtml(item.name,item.sku,item.goods_id,item.bzfs,item.caizhi,item.weight,item.views,item.sales)+' <a href="/goods/'+item.goods_id+'.html"> <span class="cname">' + item.name + '</span></a>';
    html += '<span class="csku">料号：' + item.sku + '</span>';
    html += '<span class="csku">编号：' + item.pcode + '</span></td>';
    html += '<td class="attrs"> <span class="attr">';
    if (item.arrs.length>0 ) {
        item.arrs.forEach(function (im,ii) {
            html += '<i class="unamev"><b>' + im.name + ':</b>'+im.value+'</i>';
        })

    }

    html += '</span></td>';
    html += '<td class="pricebox" data-id="' + item.goods_id + '">';
    if (item.listprice.length>0 ) {
        item.listprice.forEach(function (im, ii) {
            var cpr = '';
            if(ii == 0){
                cpr = 'cpr';
            }
            // 添加 data-price 属性
            html += '<span class="num1 ' + cpr + '" data-num="' + im.number + '" data-price="' + im.price + '">' + im.num + '</span>';
            if(im.price>0){
               html += '<span class="price1 ' + cpr + '" data-price="' + im.price + '">￥' + im.price + '</span><br>';  
            }else{
                 html += '<span class="price1 ' + cpr + '" data-price="' + im.price + '">面议</span><br>';
            }
           
            
        })
    } else {
        // 单个价格也添加 data-price 属性
        html += '<span class="pricex cpr" data-price="' + item.price + '">￥' + item.price + '</span>';
    }
    html += '</td>';
    html += '<td class="stockbox"> ';
    if(item.stock < 1 ){
        html += '  <span class="stag">需订货</span>';
    }else{
        html += '  <span class="stag">珠三角最快4小时送达</span>';
    }


    html += ' <span class="stock">库存：' + item.stock + '</span>' +
        '<span class="moq">起订量：' + item.moq + '</span>';
    if(item.original_price != 0 ){
        html +=   '<span class="jiaoqi">交期：' + item.original_price + '</span>';
    }else{
        html +=    '<span class="jiaoqi">交期：--- </span>';
    }


    html += '</td>';
    html += '<td class="numbox">' +
        '<input type="hidden" id="minOrder'+item.goods_id+'" value="'+item.moq+'">' +
        '<input type="hidden" id="stock'+item.goods_id+'" value="'+item.stock+'">' +
        '<div class="nbxs"><span class="add-btns" data-id="'+item.goods_id+'" >+</span> ' +
        '<input id="productNum'+item.goods_id+'" type="text" value="' + item.moq + '" class="nums"  />' +
        '<span class="min-btns"  data-id="'+item.goods_id+'" >-</span>' +

        '</div>';
    html += '<div class="zonge">总额:￥<span id="zonge'+item.goods_id+'">' + (item.moq * item.price ).toFixed(2) + '</span></div>';
    if(item.bzs > 0){
        html += '<span class="sy2">'+item.bzs+'PCS/'+item.bzdw+'</span>';
    }
    html +=  '</td>';
    html += '<td class="bntbox">  ';
    if(item.price > 0){
        html +=     ' <button data-type="1" data-id="'+item.goods_id+'"  class=" cart cart1 addcart "  >加入购物车</button> <br>';
        html += '<button data-id="'+item.goods_id+'" class="goods-btn onbuy "   >立即购买</button>  ';
    }else{
        html +=     ' <button    class=" cart cart1 "  onclick="window.location.href=\'/addons/chat/index.index/index\'" >在线咨询</button> <br>';

    }



    html += '</td>';
    html += '</tr>';
    var vk ='';
    if(item.is_wholesale == 1){
        vk =  ' class="ununk no-bbk" ';
    }else{
        vk =  'class="ununk"';
    }
    html +='<tr '+vk+' ><td colspan="7"> <button data-id="'+item.goods_id+'" data-name="' + item.name + '" data-price="' + item.price + '" data-pic="' + item.slider_image + '" title="收藏商品"  class="btn btn-primary bjdbnt  coll"><i class="icontwo icon-shoucang "></i> 收藏</button>';
    html +='<button data-id="'+item.goods_id+'" data-url="'+item.ppdf+'"   class="btn btn-primary bjdbnt  pdf"> <i class="icontwo icon-shujushouce"></i> 数据手册</button>';
    html +='<button data-id="'+item.goods_id+'" data-type="2"  class="btn btn-primary bjdbnt  addcart"><i class="icontwo icon-jiarubaojiadan"></i> 加入信息单</button>';

    html +='<button   id="copyname'+item.goods_id+'" data-clipboard-text="'+item.sku+'" class="btn btn-primary bjdbnt copyname"><i class="icontwo icon-fuzhi"></i>复制</button>';
    if(group_id == 1){
        html +='<button  data-id="'+item.goods_id+'"  class="btn btn-primary bjdbnt addPoster"><i class="icontwo icon-jiaruhaibao"></i>加入海报</button>';
    }
    html += '<input type="hidden" id="price'+item.goods_id+'" value="'+ item.price+'">';

    html += '<span class="mt10">近期成交'+item.sales+'单</span>';
    html +='</td></tr>';
    var currentTime = new Date().getTime();
    // 转换促销开始时间和结束时间为时间戳
    var startTime = new Date(item.promotion_dtime).getTime(); // 开始时间
    var endTime = new Date(item.promotion_ctime).getTime();   // 结束时间

    // 判断当前时间是否在促销时间内
    var isPromotionActive = currentTime >= startTime && currentTime <= endTime;

    if( item.is_wholesale == 1  && isPromotionActive  ){
        html += '<tr class="wunk"><td><div class="zoomBox"> <div class="zoom"><i class="layui-icon">&#xe615;</i></div> <a target="_blank" title="'+item.name+'" href="/goods/'+item.goods_id+'.html"><img src="' + item.slider_image + '" /> </a></div></td>';
        html += '<td class="namesku"> '+openHtml(item.name,item.sku,item.goods_id,item.bzfs,item.caizhi,item.weight,item.views,item.sales)+' <a href="/goods/'+item.goods_id+'.html"> <span class="cname">' + item.name + '</span></a>';
        html += '<span class="csku">料号：' + item.sku + '</span>';
        html += '<span class="csku">编号：' + item.pcode + '</span></td>';
        html += '<td class="attrs"> <span class="attr">';
        // 添加倒计时显示区域
        var countdownId = 'countdown_' + item.goods_id;
        html += '<div class="countdown-box">';
        html += '  <div class="countdown-title">批发价倒计时：</div>';
        html += '  <div id="' + countdownId + '" class="countdown-timer">';
        html += '    <span class="countdown-item"><span class="countdown-number" id="' + countdownId + '_days">00</span><span class="countdown-label">天</span></span>';
        html += '    <span class="countdown-item"><span class="countdown-number" id="' + countdownId + '_hours">00</span><span class="countdown-label">时</span></span>';
        html += '    <span class="countdown-item"><span class="countdown-number" id="' + countdownId + '_minutes">00</span><span class="countdown-label">分</span></span>';
        html += '    <span class="countdown-item"><span class="countdown-number" id="' + countdownId + '_seconds">00</span><span class="countdown-label">秒</span></span>';
        html += '  </div>';

        html += '</div>';

        html += '</span></td>';
        html += '<td class="pricebox">';
        html +='<span class="wtxt"  ><i class="fas fa-fire" ></i>批发价</span>';
        html +='<span class="wprice"  >'+item.min_quantity+'+: ￥' + item.wprice + '</span>';
        html += '<input type="hidden" id="wprice'+item.goods_id+'" value="'+item.wprice+'">';

        html += '</td>';
        html += '<td class="stockbox"> ';
        if(item.stock < 1 ){
            html += '  <span class="stag">需订货</span>';
        }else{
            html += '  <span class="stag">珠三角最快4小时送达</span>';
        }


        html += ' <span class="stock">库存：' + item.stock + '</span>' +
            '<span class="moq">起订量：' + item.min_quantity + '</span>';
        if(item.original_price != 0 ){
            html +=   '<span class="jiaoqi">交期：' + item.original_price + '</span>';
        }else{
            html +=    '<span class="jiaoqi">交期：--- </span>';
        }


        html += '</td>';
        html += '<td class="numbox">' +
            '<input type="hidden" id="min1Order'+item.goods_id+'" value="'+item.min_quantity+'">' +
            '<input type="hidden" id="stock'+item.goods_id+'" value="'+item.stock+'">' +

            '<input id="product1Num'+item.goods_id+'" type="text" value="' + item.min_quantity + '" class="nums"  />' +
            // 添加批发价总额显示
            '<div class="zonge">总额:￥<span id="zonge1'+item.goods_id+'">' + (item.min_quantity * item.wprice).toFixed(2) + '</span></div>' +
            '</div>';
        if(item.bzs > 0){
            html += '<span class="sy2">'+item.bzs+'PCS/'+item.bzdw+'</span>';
        }
        html +=  '</td>';
        html += '<td class="bntbox">  ' ;



        if(item.price > 0){
            html += '<button data-id="'+item.goods_id+'" data-wprice=1 class="goods-btn onbuy "   >立即购买</button>  ';
        }else{

            html +=     ' <button     class="goods-btn onbuy "   onclick="window.location.href=\'/addons/chat/index.index/index\'" >在线咨询</button> <br>';

        }




        html += '</td>';
        html += '</tr>';

        // 添加倒计时脚本
        html += '<script>';
        html += '(function() {';
        html += '  var endTime = new Date("' + item.promotion_ctime + '").getTime();';
        html += '  var now = new Date().getTime();';
        html += '  var distance = endTime - now;';
        html += '  ';
        html += '  if (distance > 0) {';
        html += '    startCountdown("' + countdownId + '", endTime);';
        html += '  } else {';
        html += '    document.getElementById("' + countdownId + '").innerHTML = "<span class=\'countdown-expired\'>已结束</span>";';
        html += '    document.getElementById("' + countdownId + '_promotion").innerHTML = "批发价活动已结束";';
        html += '  }';
        html += '})();';
        html += '<\/script>';
    }


    return html;

}


// 添加时间格式化函数
function formatDateTime(datetimeStr) {
    if (!datetimeStr) return '';
    var date = new Date(datetimeStr);
    var year = date.getFullYear();
    var month = ('0' + (date.getMonth() + 1)).slice(-2);
    var day = ('0' + date.getDate()).slice(-2);
    var hours = ('0' + date.getHours()).slice(-2);
    var minutes = ('0' + date.getMinutes()).slice(-2);
    return year + '-' + month + '-' + day + ' ' + hours + ':' + minutes;
}

// 添加倒计时函数（需要在全局作用域中定义）
function startCountdown(elementId, endTime) {
    var timer = setInterval(function() {
        var now = new Date().getTime();
        var distance = endTime - now;

        if (distance < 0) {
            clearInterval(timer);
            document.getElementById(elementId).innerHTML = "<span class='countdown-expired'>已结束</span>";
            document.getElementById(elementId + '_promotion').innerHTML = "批发价活动已结束";
            return;
        }

        var days = Math.floor(distance / (1000 * 60 * 60 * 24));
        var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);

        // 更新显示
        document.getElementById(elementId + '_days').innerHTML = days;
        document.getElementById(elementId + '_hours').innerHTML = ('0' + hours).slice(-2);
        document.getElementById(elementId + '_minutes').innerHTML = ('0' + minutes).slice(-2);
        document.getElementById(elementId + '_seconds').innerHTML = ('0' + seconds).slice(-2);
    }, 1000);
}

function  addposter(){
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
}


var clipboard = new ClipboardJS('.copyname');

clipboard.on('success', function(e) {
    layer.msg('复制成功');
    e.clearSelection();
});
let collurl = '/index/goods/addcoll';
function coll(){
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
}

/**
 *
 * @param item
 * @param html
 * @returns {*}
 */
function htmlAjaximg(item, html,group_id) {


    html += '<li><div class="libox"><div title="' + item.name + '"  class="img">';
    if(item.is_hot == 1 ){
        html += '<div class="tag">热门</div>' ;
    }else  if(item.is_recommend == 1 ){
        html += '<div class="tag">推荐</div>' ;
    }else if(item.new == 1 ){
        html += '<div class="tag">新品</div>' ;
    }

    if(item.low>1){
        html += '<div class="low">'+item.low+'</div>' ;
    }
    if(!item.logoimg && !item.slider_image){
        html += '<a target="_blank" href="/goods/'+item.goods_id+'.html"><img src="/statics/home/default/image/no1.jpg" /></a></div>';
    }else{
        if(group_id == 0){
            html += '<a target="_blank" href="/goods/'+item.goods_id+'.html"><img src="' + item.logoimg + '" /></a></div>';
        }else{
            html += '<a target="_blank" href="/goods/'+item.goods_id+'.html"><img src="' + item.slider_image + '" /></a></div>';
        }
    }

    html += '<div class="txtbox"><div class="title"> <a target="_blank" title="' + item.name + '" href="/goods/'+item.goods_id+'.html"><span  class="cname">' + item.name + '</span></a><span class="csku">' + item.sku + '</span></div>';
    if(item.pricex>0){
  html += '<div class="ppbox"><div class="price-item"><div class="price-units">¥</div><div class="text-main">'+item.pricex+'</div></div>';  
    }else{
  html += '<div class="ppbox"><div class="price-item"><div class="price-units"></div><div class="text-main">面议</div></div>'; 
    }
  

    html += '<div class="col-desc_after">'+item.sales+'件</div>';
    if(item.bzs>0){
        html += '<div class="shudi">'+item.bzs+'个/'+item.bzdw+' </div>';
    }

    if(group_id==1){
        html +='<button  data-id="'+item.goods_id+'"  class="btn btn-primary bjdbnt addPoster"><i class="icontwo icon-jiaruhaibao"></i>加入海报</button>';
        html +='<button data-id="'+item.goods_id+'" data-type="2"  class="btn btn-primary bjdbnt  addcart addxinxi">  加入信息单</button>';
    }


    html += '<div class="imgname">'+item.sellername+'</div></div></div>';

    html += '</div></li>';
    return html;

}


/**
 *
 * @param str
 * @returns {string}
 */
function onHtml(str) {
    var hm = '';

    // 将对象转换为数组
    Object.values(str).forEach(function (item, index) {
        hm += ' <div data-id="select-item" data-gid="'+item.id+'" data-name="attr_' + item.title + '" class="filterItm js-filter-cate">';
        hm += '<h2>' + item.title + '</h2>';
        hm += ' <div class="filterItm_srh">';
        hm += '<input data-id="select-srh" type="text">';
        hm += '<i class="layui-icon">&#xe615;</i>   ';
        hm += ' </div>';
        hm += '<div class="filterItm_slc">';
        hm += '<select multiple data-id="select-list" class="filterItm_lst"  data-name="attr_' + item.title + '" data-nid="item' + item.id + '">';
        item.values.forEach(function (items, index) {
            hm += ' <option data-name="' + items.value + '"  value="' + items.id + '" >' + items.value + '</option>   ';
        })
        hm += '</select>';
        hm += '</div>';
        hm += '</div>'
    })
    return hm;
}




/**
 *
 * @param str
 * @returns {string}
 */
function onThtml(str) {

    var shm = '';

    for (let i in str) {

        shm += '<span title="' + str[i].title + '" data-name="attr_' + str[i].title + '"><em>' + str[i].title + '=</em>' + str[i].item + ' <i   data-arr="' + str[i].name + '"  style="" data-id="' + str[i].id + '" class="layui-icon xclear " style="font-size: 20px; ">&#x1006;</i>  </span>';

    }
    return shm;
}






//分页
/**
 *
 * @param current_page  当前页面
 * @param last_page     //最后页
 * @param per_page      //每页数
 * @param total        //总数
 * @returns {string}
 */
function getPage(current_page, last_page, per_page, total) {
    console.log(current_page, last_page, total);
    var ht = '';

    // 上一页和首页
    if (current_page != 1) {
        var prev = parseInt(current_page - 1);
        ht += '  <a data-no="1" href="javascript:;">首页</a>';
        ht += '<a data-no="' + prev + '" href="javascript:;" class="prev">上一页</a>';
    }

    // 计算页码范围
    var start = current_page - 3;
    var end = current_page + 3;

    // 确保 start 不小于 1
    if (start < 1) {
        start = 1;
        end = Math.min(6, last_page); // 最多显示6个页码
    }

    // 确保 end 不大于 last_page
    if (end > last_page) {
        end = last_page;
        start = Math.max(1, last_page - 5); // 保持显示6个页码
    }

    // 如果总页数小于等于6，显示所有页码
    if (last_page <= 6) {
        start = 1;
        end = last_page;
    }

    // 生成页码
    for (let i = start; i <= end; i++) {
        var classNa = '';
        if (i == current_page) {
            classNa = 'is-active';
        }
        ht += ' <a class="' + classNa + '" data-no="' + i + '" href="javascript:;">' + i + '</a>';
    }

    // 下一页和尾页
    if (current_page != last_page) {
        var next = parseInt(current_page + 1);
        ht += '  <a data-no="' + next + '" href="javascript:;">下一页</a>';
        ht += '  <a data-no="' + last_page + '" href="javascript:;">尾页</a>';
        ht += '      <span class="page-info">共 ' + last_page + ' 页</span>';
        ht += '  <span class="page-go">第<input value="" id="ntxt" type="text">页&nbsp;    <button id="pagebnt" type="button">确定</button> </span>';
    }

    // 每页条数选择
    ht += '   <div class="listPagenum" id="list_pageNum">';
    ht += '           <p>';
    ht += '             <span>' + per_page + '条/页</span>';
    ht += '            <i class="layui-icon">&#xe625;</i>';
    ht += '        </p>';
    ht += '       <ul>';
    ht += '           <li class="is-active" data-num="30">30条/页</li>';
    ht += '            <li data-num="60">60条/页</li>';
    ht += '            <li data-num="90">90条/页</li>';
    ht += '          </ul> </div> ';

    $("#list_pagination").html(ht);
    return ht;
}

$(".filterKw_clear").click(function(){
    // 刷新当前页面
    location.reload();

})



function xClear(data) {
    $(".xclear").click(function () {

        var name = $(this).attr('data-id');
        var id = $(this).attr('data-arr');

        // 确保data对象有必要的属性
        if (!data.str) data.str = [];
        if (!data.ut) data.ut = {};

        if (id == 'seller_id') {
            $("#seller_id").data('seller_id', 0);
            data.seller_id = 0;
            data.nid = '';
        } else if (id == 'brand_id') {
            $("#brand_id").data('brand_id', 0);
            data.brand_id = 0;
            data.nid = '';
        } else if (id == 'shudi_id') {
            $("#shudi_id").data('shudi_id', 0);
            data.shudi_id = 0;
            data.nid = '';
        } else {
            // 删除特定的筛选条件
            if (name >= 0) {
                delete data.ut[id];
            }
            $("#dataCache").data('cacheData', data);
        }

        data.name = '';
        data.tname = '';
        $(this).parent().remove();

        // 检查是否所有筛选条件都已清空


        // 如果没有活动的筛选条件，则隐藏filter_clear按钮
        if (!$("#filter_keys").html()) {
            $("#filter_clear").hide();
        }


        htmlPostAjax(data);
    });
}


/**
 *
 * @param str
 * @returns {string}
 */
function onHtml1(str,n,s=0) {

    if(n == 1){
        if(s>0){
            var title1 = '供应商'+'('+s+') <span id="sells">查看</span>'
            var title = '供应商'
        }else{
            var title = '供应商'
        }

        var nid = 'seller_id';
    }else if(n == 3 ){
        var title = '品牌属地'
        var nid = 'shudi_id';
    }else{
        var title = '品牌'
        var nid = 'brand_id';
    }

    var hm = '';



    hm += ' <div data-id="select-item" data-name="attr_' + title + '" class="filterItm js-filter-cate">';
    if(s>0){
        hm += '<h2>' + title1 + '</h2>';
    }else{
        hm += '<h2>' + title + '</h2>';
    }

    hm += ' <div class="filterItm_srh">';
    hm += '<input data-id="select-srh" type="text">';
    hm += '<i class="layui-icon">&#xe615;</i>   ';
    hm += ' </div>';
    hm += '<div class="filterItm_slc">';
    hm += '<select multiple data-id="select-list" class="filterItm_lst"  data-name="attr_' + title + '" data-nid="' + nid + '">';


    for (let i in str) {
        hm += ' <option data-name="' + str[i].name + '" data-index="0" value="' + str[i].id + '" >' + str[i].name + '</option>   ';
    }


    hm += '</select>';
    hm += '</div>';
    hm += '</div>'



    return hm;
}

function zoomBox(){
    $(".zoom").click(function () {
        var href = $(this).next().attr('href');
        var title = $(this).next().attr('title');
        var src =$(this).next().find('img').attr("src");

        layer.open({
            type:5,
            content: '<div class="picts"><a href="'+href+'"><img width="100%" src="'+src+'">'+title+'</a><span class="ts">温馨提醒：图片仅供参考，商品以实物为准</span></div>',
            title:'查看大图',
            area: ['800px', '700px']
        });

    })
}


function setData(catid,level,page,limit) {
    var type = $(".sort_menu .item_active").attr('data-type');
    var name = $(".sort_menu .item_active").attr('data-name');
    var search =$("#res-inp").val();
    var zhedie = $("#zhedie").attr('data-type');
    var stock =2;
    if ($('#chk').is(":checked")) {
        stock =1;
    } else {
        stock =2;
    }
console.log('zzzz---',zhedie);
    if(zhedie == 0){
        
        zhedie =1;
    }else{
        zhedie =0;
    }


    var cachedData = $('#dataCache').data('cacheData');

    var data = {'id': catid, 'level': level,'page':page,'sortname':name,'sorttype':type,'limit':limit ,'search':search,'zhedie':zhedie,'stock':stock};
    if(cachedData){
        data = $.extend(data,cachedData);
    }
    return data;

}

function searchName() {

    $(document).ready(function() {

        // 监听搜索框输入事件
        $(".filterItm_srh input").on('input', function() {
            var searchText = $(this).val().toLowerCase(); // 获取搜索文本并转为小写

            // 遍历所有option元素


            $(this).parent('.filterItm_srh').next().find('.filterItm_lst option').each(function() {
                var optionText = $(this).text().toLowerCase(); // 获取option文本并转为小写

                // 检查option文本是否包含搜索文本
                if (optionText.indexOf(searchText) !== -1) {
                    $(this).show(); // 显示匹配的选项
                } else {
                    $(this).hide(); // 隐藏不匹配的选项
                }
            });
        });

        // 点击上箭头图标清空搜索框
        $('.filterItm_srh i').on('click', function() {
            $('[data-id="select-srh"]').val('').trigger('input');
        });
    });

}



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


function addcart(){

    $(".addcart").click(function () {

        var  id = $(this).attr('data-id');

        var type = $(this).attr('data-type');
        var minOrder=$("#minOrder"+id).val();
        var stock =$("#stock"+id).val();
        var num = $('#productNum'+id).val();

        if (num <= 0 || num == '') {
            layer.msg('请选择正确的数量！')
            return false;
        }

        if( minOrder > num ){

            layer.msg('购买数量不可小于起订量！')

            return false;

        }

        if ($('#productNum').val() > stock) {
            layer.msg('您要购买的数量大于该商品的库存数量，请重新选择！')
            return false;
        }


        var buttonPos = $(this).offset();

        if(type == 1){
            var targetPos = $("#cartType1Count").offset();
            var targetWidth = $("#cartType1Count").outerWidth();
        }else{
            var targetPos = $("#cartType2Count").offset();
            var targetWidth = $("#cartType2Count").outerWidth();
        }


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





        $.post('/index/cart/add', {goods_id: id, rule: [], num: num,type:type,name:[]}, function (res) {
            if (res.code == 0) {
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
                })



                layer.msg(res.msg)
                if(type == 1){
                    res.data.cartNum > 0 ? $('#cartType1Count').text(res.data.cartNum).show() : $('#cartType1Count').hide();
                    var html = '';
                    html +='<h3>购物车 ('+res.data.cartlist.length+'件商品)</h3> <div class="cart-items"> <table class="cart-items-table"> <thead><tr>  <th>商品</th> <th>SKU</th> <th>单价</th> <th>数量</th>  </tr></thead><tbody>';
                    var total = 0;
                    res.data.cartlist.forEach(function (item, index) {
                        total += parseFloat(item.total_amount) || 0;
                        html +='<tr>';
                        html +='<td class="item-namebox"><div className="item-name">'+item.title+'</div> </td>';
                        html +='<td class="item-sku">'+item.sku+'</td>';
                        if(item.price>0){
                          html +='<td class="item-price">¥'+item.price+'</td>';   
                        }else{
                           html +='<td class="item-price">面议</td>';  
                        }
                       
                        
                        html +='<td class="item-quantity">'+item.goods_num+'</td>';
                        // html +='<td class="item-remove" data-id="'+item.goods_id+'"><i class="layui-icon"></i> </td>';

                        html +='</tr>';
                    })
                    var formattedTotal = total.toFixed(2);
                    html +='</tbody> </table> </div> <div class="cart-summary"> <div class="cart-actions"> <a class="zs" href="/index/cart/detail/type/1.html">去结算</a> ' +
                        '<div className="fj">合计：<span class="zj">'+formattedTotal+'元</span></div></div>';

                    $(".cart-preview").html(html);
                }else{
                    res.data.cartNum > 0 ? $('#cartType2Count').text(res.data.cartNum).show() : $('#cartType2Count').hide();
                }


            } else if (res.code == 403) {
                layer.msg(res.msg)
                setTimeout(function () {
                    window.location.href = '/index/login/index?back=/index/goods/' + id
                }, 1000)
            }else{

                layer.msg(res.msg)
            }
        }, 'json')





    })

}

function onbuy() {

    $(".onbuy").click(function () {

        var  id = $(this).attr('data-id');
        var stock =  $("#stock"+id).val()*1;
        var wp = $(this).attr('data-wprice');
        if(wp == 1){
            var buynum =$('#product1Num'+id).val()*1;
            var minOrder = $("#min1Order"+id).val();
            let num = parseInt($('#product1Num'+id).val());
            if(num < minOrder){
                layer.msg('您要购买的数量小于最小起订量！')
                return false;
            }

            if ($('#product1Num'+id).val() <= 0 || $('#product1Num'+id).val() == '') {
                layer.msg('请选择正确的数量！')
                return false;
            }



            if (  buynum > stock) {
                layer.msg('您要购买的数量大于该商品的库存数量，请重新选择！')
                return false;
            }
            checkedGoods[0].num =  $("#product1Num"+id).val();
            checkedGoods[0].id = $(this).attr('data-id');
            checkedGoods[0].pinname = '';
            checkedGoods[0].wprice =1;

        }else{
            var buynum =$('#productNum'+id).val()*1;
            var minOrder = $("#minOrder"+id).val();
            let num = parseInt($('#productNum'+id).val());
            if(num < minOrder){
                layer.msg('您要购买的数量小于最小起订量！')
                return false;
            }

            if ($('#productNum'+id).val() <= 0 || $('#productNum'+id).val() == '') {
                layer.msg('请选择正确的数量！')
                return false;
            }



            if (  buynum > stock) {
                layer.msg('您要购买的数量大于该商品的库存数量，请重新选择！')
                return false;
            }
            checkedGoods[0].num =  $("#productNum"+id).val();
            checkedGoods[0].id = $(this).attr('data-id');
            checkedGoods[0].pinname = '';

        }













        $('#order_data').val(JSON.stringify(checkedGoods));

        $('#buy_goods').click();

    })

}

function addnums(){

    $(".add-btns").click(function () {

        var id = $(this).attr('data-id');
        var stock = $("#stock"+id).val()*1;
        var minOrder = $("#minOrder"+id).val()*1;


        let num = parseInt($('#productNum'+id).val());
        if(num < minOrder){
            layer.msg('您要购买的数量小于最小起订量！')
            return false;
        }
        num += 1;
        if (num > stock) {
            layer.msg('您要购买的数量大于库存！')
            return false;
        }
        // $("#zonge"+id).val(num*)

        $('#productNum'+id).val(num);
        calculateTotal(id);


    })

}
function minnums(){
    $(".min-btns").click(function () {

        var id = $(this).attr('data-id');
        let num = parseInt($('#productNum'+id).val());
        var minOrder = $("#minOrder"+id).val()*1;
        var stock = $("#stock"+id).val()*1;
        if (num == 1) {
            num = 1;
        } else {
            num -= 1;
        }

        if(num < minOrder){
            layer.msg('您要购买的数量小于最小起订量！')
            return false;
        }
        if (num > stock) {
            layer.msg('您要购买的数量大于库存！')
            return false;
        }
        $('#productNum'+id).val(num);
        calculateTotal(id);
    })

}



function openHtml(title,sku,pcode,bzfs,caizhi,weight,views,sales){
    var shy =  '';
    shy += '<div class="pop-ov"><h3>'+title+'</h3>';
    shy +='<ul><li><span>料号</span><p>'+sku+'</p></li>'
    shy +='<li><span>产品编号</span><p>HYC00'+pcode+'</p></li>'
    shy +='<li><span>包装方式</span><p>'+bzfs+'</p></li>'
    shy +='<li><span>产品材质</span><p>'+caizhi+'</p></li>'
    shy +='<li><span>产品重量</span><p>'+weight+'</p></li>'
    shy +='<li><span>浏览量</span><p>'+views+'</p></li>'
    shy +='<li><span>销量</span><p>'+sales+'</p></li>'
    shy += '</ul></div>';
    return shy;

}


function getCname(){
    $(".cname").hover(function () {

        $(this).parent('a').siblings('.pop-ov').show();

    },function () {
        $(this).parent('a').siblings('.pop-ov').hide();
    })

}

//function search(){
// $("#res-bnt").click(function () {
 



//     var se = $("#res-inp").val();
//     var data = {'id': catid, 'level': level,'limit':limit,'search':se };
//     $("#res-close").attr('data-t',1);
//     htmlPostAjax(data);
// })



$("#res-bnt").click(function () {
    var search = $("#res-inp").val() || '';
    $("#res-close").attr('data-t', 1);

    // 获取缓存的筛选数据（包含属性、品牌、供应商等）
    var cacheData = $("#dataCache").data('cacheData');
    
    // 获取当前所有筛选参数
    var minprice = $(".minprice").val() || 0;
    var maxprice = $(".maxprice").val() || 0;
    var bnum = $(".bnum").val() || 0;
    var stock = $('#chk').is(":checked") ? 1 : 2;
    var sortname = $(".sort_menu .item_active").attr('data-name') || 'id';
    var sorttype = $(".sort_menu .item_active").attr('data-type') || 'desc';
    var brand_id = $("#brand_id").data('brand_id') || 0;
    var seller_id = $("#seller_id").data('seller_id') || 0;
    var shudi_id = $("#shudi_id").data('shudi_id') || 0;
    var zhedie = $("#zhedie").attr('data-type') == 1 ? 0 : 1; // 保持当前折叠状态
    
    // 构建完整的参数对象
    var currentParams = {
        'id': catid,
        'level': level,
        'limit': limit,
        'minprice': minprice,
        'maxprice': maxprice,
        'bnum': bnum,
        'search': search,
        'stock': stock,
        'sortname': sortname,
        'sorttype': sorttype,
        'brand_id': brand_id,
        'seller_id': seller_id,
        'shudi_id': shudi_id,
        'zhedie': zhedie
    };
    
    var data;
    // 合并所有参数：基础参数 → 缓存数据（缓存数据优先级更高）
    if (cacheData) {
        data = $.extend({}, currentParams, cacheData, {'search': search});
    } else {
        data = currentParams;
    }

    htmlPostAjax(data);
});



$("#res-inp").keypress(function (e) {
    if (e.which == 13) { // 13是回车键的keyCode
        $("#res-bnt").click(); // 触发按钮点击事件
        return false; // 阻止默认表单提交行为
    }
});
//}


$("#res-inp").on('input',function () {
    $("#res-close").show();
})

// $("#res-close").click(function () {
//     var t =$(this).attr('data-t');
//     $("#res-close").hide();
//     $("#res-inp").val('');
//     if(t == 1){
//         var data = {'id': catid, 'level': level,'limit':limit  };

//         htmlPostAjax(data);
//     }

// })

// 修改 res-close 清除搜索
$("#res-close").click(function () {
    var t = $(this).attr('data-t');
    $("#res-close").hide();
    $("#res-inp").val('');
    
    if (t == 1) {
        // 获取缓存的筛选数据
        var cacheData = $("#dataCache").data('cacheData');
        
        // 获取当前所有筛选参数
        var minprice = $(".minprice").val() || 0;
        var maxprice = $(".maxprice").val() || 0;
        var bnum = $(".bnum").val() || 0;
        var stock = $('#chk').is(":checked") ? 1 : 2;
        var sortname = $(".sort_menu .item_active").attr('data-name') || 'id';
        var sorttype = $(".sort_menu .item_active").attr('data-type') || 'desc';
        var brand_id = $("#brand_id").data('brand_id') || 0;
        var seller_id = $("#seller_id").data('seller_id') || 0;
        var shudi_id = $("#shudi_id").data('shudi_id') || 0;
        var zhedie = $("#zhedie").attr('data-type') == 1 ? 0 : 1;
        
        // 构建参数对象（不包含search，相当于清除搜索）
        var currentParams = {
            'id': catid,
            'level': level,
            'limit': limit,
            'minprice': minprice,
            'maxprice': maxprice,
            'bnum': bnum,
            'stock': stock,
            'sortname': sortname,
            'sorttype': sorttype,
            'brand_id': brand_id,
            'seller_id': seller_id,
            'shudi_id': shudi_id,
            'zhedie': zhedie
        };
        
        var data;
        if (cacheData) {
            data = $.extend({}, currentParams, cacheData);
        } else {
            data = currentParams;
        }

        htmlPostAjax(data);
    }
});

function fs(){
    $("#sells").click(function () {
        var html = $(this).parent().siblings('.filterItm_slc').html();

        // 创建弹窗层
        var layerHtml = '<div class="supplier-popup" >';
        layerHtml += '<h3  >供应商列表</h3>';
        layerHtml += '<ul  >';

        // 从HTML中提取数据
        $(html).find('option').each(function() {
            var supplierId = $(this).val();
            var supplierName = $(this).text().trim();
            layerHtml += '<li  >';
            layerHtml += ' <a href="/index/store/desc.html?id='+supplierId+'" target="_blank">' + supplierName + '</a> ';

            layerHtml += '</li>';
        });

        layerHtml += '</ul>';
        layerHtml += '</div>';

        // 使用layui弹窗显示
        layer.open({
            type: 1,
            title: '供应商信息',
            area: ['1000px', '800px'],
            content: layerHtml
        });
    });
}

// 新增：手动输入监听和总额计算函数

function setupQuantityListeners() {
    // 手动输入监听
    $(".nums").on('input', function() {
        var id = $(this).attr('id').replace('productNum', '').replace('product1Num', '');
        // 延迟计算，避免频繁触发
        clearTimeout($(this).data('timeout'));
        var timeout = setTimeout(function() {
            calculateTotal(id);
        }, 300);
        $(this).data('timeout', timeout);
    });

    // 失去焦点时也计算
    $(".nums").on('blur', function() {
        var id = $(this).attr('id').replace('productNum', '').replace('product1Num', '');
        calculateTotal(id);
    });

    // 初始化时计算一次
    $(".nums").each(function() {
        var id = $(this).attr('id').replace('productNum', '').replace('product1Num', '');
        setTimeout(function() {
            calculateTotal(id);
        }, 100);
    });
}

// 总额计算函数 - 根据数量匹配对应价格
function calculateTotal(goodsId) {
    // 获取当前数量
    var numInput = $('#productNum' + goodsId);
    if (!numInput.length) {
        numInput = $('#product1Num' + goodsId); // 尝试批发价输入框
    }

    if (!numInput.length) {
        console.log('找不到数量输入框: ' + goodsId);
        return;
    }

    var num = parseInt(numInput.val()) || 0;
    if (num <= 0) {
        return;
    }

    // 查找包含商品ID的价格元素
    var pricebox = $('.pricebox[data-id="' + goodsId + '"]');

    if (!pricebox.length) {
        // 备选方案：查找最近的父级行的价格元素
        pricebox = numInput.closest('tr').find('.pricebox');
    }

    if (!pricebox.length) {
        // 尝试使用隐藏的价格字段
        var price = parseFloat($('#price' + goodsId).val()) || 0;
        if (price > 0) {
            var total = (num * price).toFixed(2);
            $("#zonge" + goodsId).text(total);
        }
        return;
    }

    // 获取价格阶梯数据
    var priceTiers = [];
    pricebox.find('.num1').each(function() {
        var minNum = parseInt($(this).attr('data-num')) || 0;
        var price = parseFloat($(this).attr('data-price')) || 0;
        if (minNum > 0 && price > 0) {
            priceTiers.push({minNum: minNum, price: price});
        }
    });

    // 如果没有价格阶梯，使用单个价格
    if (priceTiers.length === 0) {
        var priceElement = pricebox.find('.pricex');
        if (priceElement.length) {
            var price = parseFloat(priceElement.attr('data-price') ||
                priceElement.text().replace('￥', '').replace(',', '')) || 0;
            var total = (num * price).toFixed(2);
            $("#zonge" + goodsId).text(total);
        } else {
            // 尝试从隐藏字段获取价格
            var price = parseFloat($('#price' + goodsId).val()) || 0;
            if (price > 0) {
                var total = (num * price).toFixed(2);
                $("#zonge" + goodsId).text(total);
            }
        }
        return;
    }

    // 按最小数量降序排序，方便查找
    priceTiers.sort((a, b) => b.minNum - a.minNum);

    // 根据数量找到对应的价格
    var matchedPrice = 0;
    for (var i = 0; i < priceTiers.length; i++) {
        if (num >= priceTiers[i].minNum) {
            matchedPrice = priceTiers[i].price;
            break;
        }
    }

    // 如果数量小于最小阶梯，使用最后一个（最小阶梯）价格
    if (matchedPrice === 0 && priceTiers.length > 0) {
        matchedPrice = priceTiers[priceTiers.length - 1].price;
    }

    // 计算总额
    var total = (num * matchedPrice).toFixed(2);

    // 更新总额显示
    $("#zonge" + goodsId).text(total);

    // 更新价格颜色 - 移除所有cpr类，然后给匹配的价格添加cpr类
    pricebox.find('.num1, .price1').removeClass('cpr');

    // 找到并高亮匹配的价格
    var foundMatch = false;
    pricebox.find('.num1').each(function() {
        var tierPrice = parseFloat($(this).attr('data-price'));
        if (Math.abs(tierPrice - matchedPrice) < 0.001 && !foundMatch) {
            $(this).addClass('cpr');
            $(this).next('.price1').addClass('cpr');
            foundMatch = true;
        }
    });

    // 如果是单个价格，确保cpr类存在
    if (!foundMatch) {
        pricebox.find('.pricex').addClass('cpr');
    }
}


// 手动输入监听和总额计算函数
function setupQuantityListeners1() {
    // 监听所有批发价输入框
    $("[id^='product1Num']").on('input', function() {
        var goodsId = $(this).attr('id').replace('product1Num', '');

        // 延迟计算，避免频繁触发
        clearTimeout($(this).data('timeout'));
        var timeout = setTimeout(function() {
            calculateWholesaleTotal1(goodsId);
        }, 300);
        $(this).data('timeout', timeout);
    });

    // 失去焦点时也计算
    $("[id^='product1Num']").on('blur', function() {
        var goodsId = $(this).attr('id').replace('product1Num', '');
        calculateWholesaleTotal1(goodsId);
    });

    // 初始化时计算一次所有批发价总额
    $("[id^='product1Num']").each(function() {
        var goodsId = $(this).attr('id').replace('product1Num', '');
        setTimeout(function() {
            calculateWholesaleTotal1(goodsId);
        }, 100);
    });
}


// 批发价总额计算函数
function calculateWholesaleTotal1(goodsId) {
    var numInput = $('#product1Num' + goodsId);
    if (!numInput.length) return;

    var num = parseInt(numInput.val()) || 0;
    if (num <= 0) return;

    // 获取批发价格
    var wholesalePrice = parseFloat($('#wprice' + goodsId).val()) || 0;
    if (wholesalePrice <= 0) return;

    // 检查最小起订量
    var minQuantity = parseInt($('#min1Order' + goodsId).val()) || 0;
    if (minQuantity > 0 && num < minQuantity) {
        // 如果数量小于最小起订量，可以显示提示或使用最小起订量
        // 这里先按实际数量计算，提示逻辑可以另外处理
    }

    // 计算总额
    var total = (num * wholesalePrice).toFixed(2);

    // 更新总额显示
    $("#zonge1" + goodsId).text(total);
}


$("#shownoproduct").click(function () {
    var layerHtml = $("#htmlay").html();


    // 使用layui弹窗显示
    layer.open({
        type: 1,
        title: '供应商信息',
        area: ['1000px', '800px'],
        content: layerHtml
    });
});