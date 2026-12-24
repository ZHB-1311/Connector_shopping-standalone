var limit = 72;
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
    var ticking = true;
    $(".hjk").click(function() {
        ticking = false;
        var id = $(this).attr('data-id');
        $(".hjk").removeClass('hover');
        $(this).addClass('hover');
        var lTop = $("#k100"+id).offset().top;
        $('html, body').animate({scrollTop: lTop-100}, 200); // 添加平滑滚动效果
    });

// 预先定义CSS类
    var fixedStoreClass = 'fixed-store';
    var normalStoreClass = 'normal-store';
    var normalStoreClass2 = 'normal-store2';

// 使用requestAnimationFrame优化性能

    var storeElement = $(".zm-store-l");
    var storeTopOffset = storeElement.offset().top;
    var ltop =  $(".rmore").offset().top;
    var h =$(".zm-store-r").height();
    var kh =$(".zm-store-l-cate").height();
    var magtop = (h-kh)*1-50;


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



        $(".category_index li").click(function(){
            var id = $(this).attr('data-id');

            if(id == 'all'){
                $(".goods_one_cate_detail").show();
                $(".category_index li").removeClass("is-active");
                $(this).addClass("is-active");
                catid =0;
                var data = {'id': 0, 'level': level,'limit':limit };
                htmlPostAjax(data);
            }else{
                $(".goods_one_cate_detail").show();
                $(".goods_one_cate_detail:not('#p"+id+"')").hide();
                $(".category_index li").removeClass("is-active");
                $(this).addClass("is-active");
                catid =id;
                var data = {'id': id, 'level': level,'limit':limit };
                htmlPostAjax(data);
            }


        })





        $('#search-input').val(search)

        $('.goods-cate-one').click(function () {
            if ($('.am-dropdown-content').css('display') == 'none') {
                $('.am-dropdown-content').show()
            } else {
                $('.am-dropdown-content').hide()
            }
        })


    $(".toggle-type a").click(function () {
        $(this).addClass('is-active').siblings().removeClass('is-active') ;
        var fild = $(this).attr('data-field');
        if(fild == 'horizontal'){
            $(".filterWrap").show();
            $(".vertical-result").hide();
        }else{
            $(".filterWrap").hide();
            $(".vertical-result").show();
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
    changeHtml();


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

    $(".sort_menu .goods_cate_item").click(function () {

        var name = $(this).attr('data-name');
        var type = $(this).attr('data-type');
        var arr = $(this).attr('data-arr');
        $(this).addClass('item_active').siblings().removeClass('item_active');

        if(name =='default' ){

            name = 'id';
            type='desc';

        }else if( name == 'is_hot' || name == 'is_recommend' || name == 'is_new' ){
            type ='';

        }else{

            if(arr == 'down'){
                $(this).attr('data-arr','up');
                $(this).attr('data-type','asc');
                $(this).find('i').addClass('up').removeClass('down');
                $(this).find('i').html('<i class="layui-icon up">&#xe61a;</i>');
                type='desc';

            }else{
                $(this).attr('data-arr','down');
                $(this).attr('data-type','desc');
                $(this).find('i').addClass('down').removeClass('up');
                $(this).find('i').html('<i class="layui-icon up">&#xe619;</i>');
                type='asc';
            }

        }

        var data = {'id': catid, 'level': level ,'sortname':name,'sorttype':type};
        htmlPostAjax(data);

    })



 })



/**
 *
 * @param data
 */
function htmlPostAjax(data) {
    var url = '/index/brands/ajaxPro/';
    var html = '';
    var html1 = '';

    $("#cate_tr").html('<td colspan="7" style="text-align: center"><i class="layui-icon layui-anim layui-anim-rotate layui-anim-loop">&#xe63d;</i></td>');

    $.post(
        url,
        data,
        function (res) {
          if (res.code == 0) {

            var inf = res.data.list;
                inf.data.forEach(function (item, index) {
                    html = htmlAjax(item, html);
                    html1 = htmlAjaximg(item, html1);
                })

                $("#cate_tr").html(html);
                $("#gimg").html(html1);

                $("#count").html(res.data.list.total);
                $(".resnum #count1").html(res.data.list.total);


                if (res.data.arrlist || res.data.gslist || res.data.gblist) {

                    if(res.data.gslist){
                        htmls = onHtml1(res.data.gslist,1);
                    }else{
                        htmls ='';
                    }

                    if( res.data.gblist.length > 0 ){
                        htmlb = onHtml1(res.data.gblist,2);
                    }else{
                        htmlb ='';
                    }

                    if (res.data.arrlist){
                        html1 = onHtml(res.data.arrlist);
                    }else{
                        html1 ='';
                    }


                    html2 = onThtml(res.data.nut);


                    $("#selected_filter").html(htmls+htmlb+html1)
                    $("#filter_keys").html(html2);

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
    var nid = nd.replace('item', '');


 if( nd == 'seller_id' ){
     var seller_id = tname;
     $("#seller_id").data('seller_id',seller_id);

    }else if(nd == 'brand_id'){
     var brand_id = tname;
     $("#brand_id").data('brand_id',brand_id);
    }else{
        ut[nid]['title'] = nda;
        ut[nid]['item'] = obj.val();
        attr[nid] = obj.val();
    }




    $("#filter_clear").show();
   brand_id = $("#brand_id").data('brand_id')
   seller_id =$("#seller_id").data('seller_id')

  let data = {
        'str': attr,
        'id': catid,
        'name': nda,
        'tname': tname,
        'nid': nid,
        'ut': ut,
        'brand_id':brand_id,
        'seller_id':seller_id,
         'limit':limit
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


function htmlAjax(item, html) {

    html += '<tr><td><div class="zoomBox"> <div class="zoom"><i class="layui-icon">&#xe615;</i></div> <a title="'+item.name+'" href="/index/goods/detail/?id='+item.goods_id+'"><img src="' + item.slider_image + '" /> </a></div></td>';
    html += '<td class="namesku"> '+openHtml(item.name,item.sku,item.goods_id,item.bzfs,item.caizhi,item.weight,item.views,item.sales)+' <a href="/index/goods/detail/?id='+item.goods_id+'"> <span class="cname">' + item.name + '</span></a>';
    html += '<span class="csku">料号：' + item.sku + '</span>';
    html += '<span class="csku">编号：' + item.pcode + '</span>';
    html += '<span class="pdf" data-url="'+item.ppdf+'" data- data-id="'+item.goods_id+'" > <i class="fas fa-file-pdf"></i> 数据手册</span>'+'</td>';
    html += '<td class="attrs"> <span class="attr">';
    if (item.arrs.length>0 ) {

        item.arrs.forEach(function (im,ii) {

            html += '<i class="unamev"><b>' + im.name + ':</b>'+im.value+'</i>';

        })

    }

    html += '</span></td>';
    html += '<td class="pricebox">';
    if (item.listprice.length>0 ) {

        item.listprice.forEach(function (im,ii) {
            var cpr = '';
            if(ii == 0){
                cpr = 'cpr';
            }
            html += '<span class="num1  '+cpr+'">' + im.num + '</span>';
            html += '<span class="price1  '+cpr+'">￥' + im.price + '</span><br>';
        })

    }else{
        html +='<span class="pricex  cpr "  >￥' + item.price + '</span>';
    }

    html += '</td>';
    html += '<td class="stockbox"> <span class="stock">库存：' + item.stock + '</span>' +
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
    if(item.bzs > 0){
        html += '<span class="sy2">'+item.bzs+'PCS/'+item.bzdw+'</span>';
    }
    html +=  '</td>';
    html += '<td class="bntbox">  ' +
        ' <button data-type="1" data-id="'+item.goods_id+'"  class=" cart cart1 addcart "  >加入购物车</button> <br>';
    html += '<button data-id="'+item.goods_id+'" class="goods-btn onbuy "   >立即购买</button>  ';
    html += '</td>';
    html += '</tr>';
    html +='<tr class="ununk"><td colspan="7"> <button data-id="'+item.goods_id+'" data-name="' + item.name + '" data-price="' + item.price + '" data-pic="' + item.slider_image + '" title="收藏商品"  class="btn btn-primary bjdbnt  coll"><i class="fas fa-star"></i> 收藏</button>';
    html +='<button data-id="'+item.goods_id+'" data-type="2"  class="btn btn-primary bjdbnt  addcart"><i class="fas fa-qrcode"></i> 加入报价单</button>';
    html +='<button data-id="'+item.goods_id+'" data-type="3"  class="btn btn-primary bjdbnt  addcart"><i class="fas fa-share-square"></i>加入样品单</button>';
    html +='<button data-id="'+item.goods_id+'" data-type="4"  class="btn btn-primary bjdbnt  addcart"><i class="fas fa-plus-circle"></i>加入采购单</button>';
    html +='<button   id="copyname'+item.goods_id+'" data-clipboard-text="'+item.sku+'" class="btn btn-primary bjdbnt copyname"><i class="fas fa-copy"></i>复制</button>';
    html +='<button  data-id="'+item.goods_id+'"  class="btn btn-primary bjdbnt addPoster"><i class="fas fa-copy"></i>加入海报</button>';
    html += '<span class="mt10">近期成交'+item.sales+'单</span>';
    html +='</td></tr>';
    return html;

}

function  addposter(){
    $(".addPoster").click(function () {
        var id = $(this).attr('data-id');
        var data = {'id':id}
        var collurl = '/index/index/addToPoster';
        $.post(collurl,data,function (res) {
            layui.use('layer', function(){
                var layer = layui.layer;

                layer.msg('加入成功！');


            });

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
function htmlAjaximg(item, html) {

    html += '<li><div class="img"><a href="/index/goods/detail/?id='+item.goods_id+'"><img src="' + item.slider_image + '" /></a></div>';
    html += '<a href="/index/goods/detail/?id='+item.goods_id+'"><div class="title"> <span class="cname">' + item.name + '</span><span class="csku">' + item.sku + '</span></div></a>';
    html += '</li>';
    return html;

}


/**
 *
 * @param str
 * @returns {string}
 */
function onHtml(str) {

    var hm = '';
    str.forEach(function (item, index) {


        hm += ' <div data-id="select-item" data-name="attr_' + item.title + '" class="filterItm js-filter-cate">';
        hm += '<h2>' + item.title + '</h2>';
        hm += ' <div class="filterItm_srh">';
        hm += '<input data-id="select-srh" type="text">';
        hm += '<i class="layui-icon up">&#xe61a;</i>';
        hm += ' </div>';
        hm += '<div class="filterItm_slc">';
        hm += '<select multiple data-id="select-list" class="filterItm_lst"  data-name="attr_' + item.title + '" data-nid="item' + index + '">';


        item.item.forEach(function (items, index) {
            hm += ' <option data-index="0" value="' + items + '" >' + items + '</option>   ';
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

        shm += '<span title="' + str[i].title + '" data-name="attr_' + str[i].title + '"><em>' + str[i].title + '=</em>' + str[i].item + ' <i data-arr=""  style="" data-id="' + i + '" class="layui-icon xclear" style="font-size: 20px; ">X</i>  </span>';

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
function getPage(current_page,last_page,per_page,total){

var ht = '';

    if(current_page !=1){
        var prev =parseInt(current_page-1);
        ht += '  <a data-no="1" href="javascript:;">首页</a>';
        ht += '<a data-no="'+prev+'" href="javascript:;" class="prev">上一页</a>';
    }


 var end = current_page+3;
 var start = current_page-3;
 if(start <= 1){
     start = 1;
 }
 if(end >= last_page){
     end   = last_page;
 }

 if(start == 1 && last_page > 6){
     end =6;
 }
    for(let i=start;i<=end;i++){
          var classNa ='';
           if(i==current_page){
               classNa = 'is-active';
           }

         ht += ' <a  class="'+classNa+'" data-no="'+i+'" href="javascript:;">'+i+'</a>';

       }

 // for(let i=1;i<=last_page;i++){
 //       var classNa ='';
 //        if(i==current_page){
 //            classNa = 'is-active';
 //        }
 //
 //      ht += ' <a  class="'+classNa+'" data-no="'+i+'" href="javascript:;">'+i+'</a>';
 //
 //    }




    if(current_page !=last_page ){
        var next =parseInt(current_page+1);
        ht += '  <a data-no="'+next+'" href="javascript:;">下一页</a>';
        ht += '  <a data-no="'+last_page+'" href="javascript:;">尾页</a>';
        ht += '      <span class="page-info">共 '+last_page+' 页</span>';
        ht += '  <span class="page-go">第<input  value="" id="ntxt" type="text">页&nbsp;    <button  id="pagebnt"   type="button">确定</button> </span>';
        ht += '    </div>';
    }





    ht += '   <div class="listPagenum" id="list_pageNum">';
    ht += '           <p>';
    ht += '             <span>'+limit+'条/页</span>';
    ht += '            <i class="layui-icon">&#xe625;</i>';
    ht += '        </p>';
    ht += '       <ul>';
    ht += '                 <li class="is-active" data-num="48">48条/页</li>';
    ht += '            <li data-num="72">72条/页</li>';
    ht += '            <li data-num="96">96条/页</li>';
    ht += '          </ul> </div> ';

  $("#list_pagination").html(ht);
    return ht;

}

$(".filterKw_clear").click(function(){
    // 刷新当前页面
    location.reload();

})



function xClear(data){


    $(".xclear").click(function () {

        var id = $(this).attr('data-id');

        if(id == 'seller_id'){
            $("#seller_id").data('seller_id',0);
            data.seller_id=0;
            data.nid='';

        }else if(id == 'brand_id'){
            $("#brand_id").data('brand_id',0);
            data.brand_id=0;
            data.nid='';

        }else{
            data.str.splice(id,1) ;
            data.ut.splice(id,1) ;
            $("#dataCache").data('cacheData',data);
        }
        data.name='';
        data.tname='';




        $(this).parent().remove();

        htmlPostAjax(data);



    })

}


/**
 *
 * @param str
 * @returns {string}
 */
function onHtml1(str,n) {

    if(n == 1){
     var title = '供应商'
     var nid = 'seller_id';
    }else{
     var title = '品牌'
     var nid = 'brand_id';
    }

    var hm = '';



        hm += ' <div data-id="select-item" data-name="attr_' + title + '" class="filterItm js-filter-cate">';
        hm += '<h2>' + title + '</h2>';
        hm += ' <div class="filterItm_srh">';
        hm += '<input data-id="select-srh" type="text">';
        hm += ' <i class="iconfont icon-sou"></i>';
        hm += ' </div>';
        hm += '<div class="filterItm_slc">';
        hm += '<select multiple data-id="select-list" class="filterItm_lst"  data-name="attr_' + title + '" data-nid="' + nid + '">';


        for (let i in str) {
            hm += ' <option data-index="0" value="' + str[i].id + '" >' + str[i].name + '</option>   ';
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
            content: '<a href="'+href+'"><img width="100%" src="'+src+'">'+title+'</a>',
            title:'查看大图',
            area: ['800px', '700px']
        });

    })
}


function setData(catid,level,page,limit) {
    var type = $(".sort_menu .item_active").attr('data-type');
    var name = $(".sort_menu .item_active").attr('data-name');
    var cachedData = $('#dataCache').data('cacheData');
    var data = {'id': catid, 'level': level,'page':page,'sortname':name,'sorttype':type,'limit':limit };
    if(cachedData){
        data = $.extend(data,cachedData);
    }
    return data;

}

function searchName() {
    $(".filterItm_srh input").on('input', function() {
        var txt = $(this).val();
        var h = $(this).parent('.filterItm_srh').next().find('select').html();
        console.log(h);
    })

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

        $.post('/index/cart/add', {goods_id: id, rule: [], num: num,type:type,name:[]}, function (res) {
            if (res.code == 0) {

                layer.msg(res.msg)
                res.data.cartNum > 0 ? $('#cartType1Count').text(res.data.cartNum).show() : $('#cartType1Count').hide();
                $('#totalAmount').text('￥' + res.data.cartAmount);
            } else if (res.code == 403) {
                layer.msg(res.msg)
                setTimeout(function () {
                    window.location.href = '/index/login/index?back=/index/goods/' + id
                }, 1000)
            }
        }, 'json')





    })

}

function onbuy() {

    $(".onbuy").click(function () {

        var  id = $(this).attr('data-id');
        var stock =  $("#stock"+id).val()*1;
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




        $('#order_data'+id).val(JSON.stringify(checkedGoods));

        $('#buy_goods'+id).click();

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
        $('#productNum'+id).val(num);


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




$(window).scroll(function () {
    var tttop =  $(".zm-store-r .title").offset().top;
    var stop = $(this).scrollTop();
    if( stop >=  tttop+30 ){
        $(".zm-list").css({'position': 'fixed', 'background':'#ffffff','z-index':9,'top':'81px' })
    }else{
        $(".zm-list").css({'position': 'relative','top':0 });
    }
    $('.zm-box').each(function (i,item) {
        var id =   $(item).offset().top ;

        if( id  <= stop ){
            var zid =   $(item).attr('data-id');
            $("#200"+zid).addClass('cur').siblings().removeClass('cur');
        }

    })
})

$(".zm-list a").click(function(){
    var id = $(this).attr('data-id');
    var th = $("#100"+id).offset().top;
    $('html, body').animate({ scrollTop: th+10 }, 500);
})
$(".ant-input-suffix").click(function () {
    var txt =$.trim($(".ant-input").val());
    var url = '/index/brands/apiName/';
    var data = {'name':txt};
    dataHtml(url,data)

})

$(".cate-group-box").click(function () {
    // 获取所有被选中的复选框的值组成的数组
    var sh = $(this).attr('data-id');

    var url = '/index/brands/apiName/';
    var data = {'type':sh};
    dataHtml(url,data);


})

$("#note-bnt").click(function() {
    // 收集所有链接到数组
    const allLinks = [];
    $('#descs .zm-box .zb-box-list .name a').each(function() {
        allLinks.push($(this));
    });

    // 按 data-id 降序排序
    allLinks.sort((a, b) => {
        const idA = parseInt(a.attr('data-id'), 10);
        const idB = parseInt(b.attr('data-id'), 10);
        return idB - idA; // 大的在前
    });

    // 创建新容器并插入排序后的链接
    const $newContainer = $('<div class="combined-list"></div>');
    $newContainer.append(allLinks);

    // 替换原始内容并隐藏按钮
    $('#descs').empty().append($newContainer);
    $(this).hide();
});

function  loadHtml(){
    $(".cate-group-input").click(function () {
        // 获取所有被选中的复选框的值组成的数组
        var sh = $('input[name="checks[]"]:checked').map(function() {
            return $(this).val();

        }).get(); // .get()将jQuery对象转为数组
        var url = '/index/brands/apiName/';
        var data = {'cids':sh};
        dataHtml(url,data);

        if(!sh || sh.length === 0){
            $("#note-bnt").hide();
        }else{
            $("#note-bnt").show();
        }

    });
}





function dataHtml(url,data){
    var html = '';
    $.post(url,data,function (res) {
        $.each($.parseJSON(res),function (i,item) {
            html += ' <div class="zm-box" id="100'+i+'">'
            html += '      <div class="title2">'+i+' ('+item.num+')</div>'
            html += '     <div class="zb-box-list">'
            html += '         <div class="name">'
            $.each(item.list,function (k,items) {

                html += ' <a data-id="'+items.id+'" href="/index/brands/brand?brand_id='+items.id+'">'+items.name+'</a>'

            })
            html += '  </div> </div> </div>'

        })
        $("#descs").html(html);
    })

}
loadHtml();






