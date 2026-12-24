
var Qmsg =
    Qmsg.config({
        timeout: 1000
    })







$(".icon-delete").click(function () {
    $(this).parents('tr').html('');
})
$(".editNum").click(function(){
    $(".com-diaBg").show();
})
$(".icon-close").click(function () {
    $(".com-diaBg").hide();
})

$(".icon-xiugai").click(function () {

    var id = $(this).attr('data-id');
    $(".bomRes_edit").hide();
    $("#bom_editParams_dia"+id).show();

    var sku = $("#sku"+id).val();
    var arr =$("#arr"+id).val();

    var orr = $(this).parent('.bomLst_ky').find('span').html();
    if(arr){

        $("#arr"+id).val(orr)
    }else{
        $("#sku"+id).val(orr)
    }

    $(".qx").click(function () {
        $("#bom_editParams_dia"+id).hide();
    })

})


//导出excel

$("#bom_export").click(function (){
    var url = '/index/bom/exportExcel';
    var data = getBom();
    $.post(url,data,function (res) {



        var a = $("<a>");
        a.attr("href", res);
        a.attr("download", res);
        $("body").append(a);
        a[0].click();
        a.remove();

    })

})
$(".ckOrder").click(function () {

    var id = $(this).attr('data-id');
    var key =$(this).attr('data-key');
    var match=    $(this).attr('data-match');




    if(match == 1){ //完全匹配





        var iprice = $("#price"+key).html();
        var oprice =  $("#oprice").html(); //原总价
        var onum = $("#onum").html();

        if($(this).is(':checked')) {
            $("#oprice").html(parseFloat(iprice*1+oprice*1))
            $("#onum").html(parseInt(onum*1+1));
        }else{
            $("#oprice").html(parseFloat(oprice*1-iprice*1))
            $("#onum").html(parseInt(onum*1-1));
        }



        $('#check_item_tip')

    }else{
        var oarr =  $("#o"+key+' td:eq(1)').find('.bomLst_ky span').text();
        var brand =  $("#o"+key+' td:eq(2)').find('div').html();
        var sku =  $("#o"+key+' td:eq(4)').find('.sname .rednote').text() ;
        var arr =  $("#o"+key+' td:eq(5)').find('.bomLstTd_attr .rednote').text() ;
        var ynum =$("#num"+key).val();
        var newContent = sku.replace(eval(oarr),'<font class="c2">'+oarr+'</font>');
        var newContent2 = arr.replace(eval(oarr),'<font class="c2">'+oarr+'</font>');
        $('#check_item_tip .ask .t2').html(oarr+' '+brand);
        $('#check_item_tip .txtCon2 .t3 i').html(newContent);
        $('#check_item_tip .txtCon2 .t4').html(newContent2);
        var iprice = $("#price" + key).html();
        var oprice = $("#oprice").html(); //原总价
        var onum = $("#onum").html();
        if($(this).is(':checked')) {
            layer.open({
                type: 1
                , content: $('#check_item_tip')
                , btn: ['确认选择', '取消']
                , title: '风险提示'
                , yes: function (index, layero) {



                    $("#oprice").html(parseFloat(iprice * 1 + oprice * 1))
                    $("#onum").html(parseInt(onum * 1 + 1));
                    $('#check_item_tip')
                    layer.close(index);


                }
                , btn2: function (index, layero) {

                    $("#che" + key).prop('checked', false);

                }
                , cancel: function () {
                    $("#che" + key).prop('checked', false);
                }
            });
        }else{

            $("#oprice").html(parseFloat(oprice*1-iprice*1))
            $("#onum").html(parseInt(onum*1-1));

        }

    }

})
ajaxNum();
ajaxBom();
repData();
ajaxBnt();
addCart();


$(".com-diaClose").click(function () {
    $(".com-diaBg").hide();
})


$("#searchBnt").click(function () {
    var searchKey = $("#searchKey").val();
    var purl = '/index/bom/search';


})



$("#editNumBnt").click(function () {
    var num =  $("#editNumInp").val();

    if(num>0){

        $.post(url,data,function (res) {

        })

    }else{
        layer.msg('数量不能为空');
        return false;
    }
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

    if (nowLoginType == 1) {
        $('#phone_login').hide();
        $('#phone_code_login').show();
        $(this).text('账号密码登录');
        nowLoginType = 2;
    } else {
        $('#phone_login').show();
        $('#phone_code_login').hide();
        nowLoginType = 1;
        $(this).text('快速登录');
    }
});

// 登录
$('.login_btn').click(function () {
    layui.use('layer', function () {
        var layer = layui.layer;

        loginForm = {
            phone: $('.login_phone').val(),
            password: $('.login_pwd').val(),
            loginType: 1,
            type: 'login_sms_code',
            bom:bom
        };

        if (loginForm.phone == '') {
            Qmsg['error']('请输入手机号')
            return false;
        }

        if (loginForm.password == '') {
            Qmsg['error']('请输入密码')
            return false;
        }


        $.post(loginUrl, loginForm, function (res) {
            if (res.code == 0) {

                setTimeout(function () {
                    //  if (search) {
                    //       window.location.href = search.split('=')[1]
                    //    } else {
                    window.location.href = '/index/bom/detail/bom/'+bom;
                    //     }
                }, 1000);
            } else {
                Qmsg['error'](res.msg)
            }
        }, 'json')
    })
});


/**
 *
 * @param res
 * @returns {string}
 */
function  toHtml(res,s){
    var html = '';

    res.forEach(function (item,index) {


        html += '<tr>';
        html += '    <td>';
        html += '        <div style="width: 200px;"><a target="_blank" href="/index/goods/detail?id='+item.id+'">';
        html += '        <span';
        if(item.match !=1){
            html += '  class="text-danger" ';
        }
        html += '      >'+item.sku+'</span></a><br><p>'+item.brandname+'</p> </div>';
        html += '     </td>';
        html += '    <td>';
        html += '        <div style="width: 320px;"><span ';
        if(item.match !=1){
            html += '  class="text-danger" ';
        }
        html += '  >'+item.rule+' </span></div>';
        html += '    </td>';
        html += '    <td><p>库存:<i>'+item.stock+'</i></i></p><p>MOQ:'+item.moq+'</p></td>';
        html += '     <td style="text-align: center;">';
        html += '        <div class="c-proPri"><p><span>￥'+item.cprice+'</span>&nbsp       <i class="layui-icon priceview">&#xe65e;</i> </p>';
        html += '            <div class="c-proPri_lst" style=" display: none;"><span class="caret--top is-empty"></span>';
        html += '                <table>';
        html += '                     <thead>';
        html += '                    <tr>';
        html += '                       <th class="text-right">阶梯</th>';
        html += '                        <th class="text-center">单价</th>';
        html += '                    </tr>';
        html += '                   </thead>';
        html += '                   <tbody>';
        if(item.listprice) {
            item.listprice.forEach(function (it) {

                html += '                    <tr>';
                html += '                         <td class="text-right">'+it.num+'：</td>';
                html += '                       <td class="text-warning">￥'+it.price+'</td>';
                html += '                      </tr>';

            });
        }
        html += '                    </tbody>';
        html += '               </table>';
        html += '            </div>';
        html += '        </div>';
        html += '     </td>';
        html += '    <td class="xmoq">';
        html += '     <span class="rmoq">' +item.moq+' </span><br>';

        html += '     <span class="rnote qnote">' +item.moqnote+' </span><br>';
        html += '     <span class="rnote knote">' +item.stocknote+' </span>';

        html += '    </td>';

        html += '<td class="matchres">' ;
        if (item.match !=1 ){
            html += '    <i class="layui-icon color-red">&#x1007;</i>';
        }else {
            html += '      <i class="layui-icon color-green">&#x1005;</i>';
        }
        html += '</td>';
        html += '    <td class="sbnt" style="text-align: center;">';
        if(index == 0 && s != 1) {
            html += '         <span class="text-success">当前选择</span>';
        }else{
            html += '         <button type="button" data-id="'+item.id+'" class="btn replaceBnt">选择替换</button>';
        }


        html += '    </td>';
        html += '</tr>';

    })

    return html;

}

/**
 *
 * @param purl
 * @param data
 * @param key
 * @constructor
 */
function S(purl,data,key,s) {


    $.post(purl,data,function (res) {



        if( res.isn == 1 ){
            $("#searchBody").html(toHtml(res.list,s)) ;

            $(".priceview").hover(function () {

                $(this).parents('.c-proPri').find('.c-proPri_lst').show();
            },function () {
                $(this).parents('.c-proPri').find('.c-proPri_lst').hide();
            })


            $(".replaceBnt").click(function () {
                var id =$(this).attr('data-id');

                var eq0 = $(this).parent('td').parent('tr').find(' td:eq(0)');   //当前
                var eq1 = $(this).parent('td').parent('tr').find(' td:eq(1)');   //当前
                var eq2 = $(this).parent('td').parent('tr').find(' td:eq(2)');   //当前
                var eq3 = $(this).parent('td').parent('tr').find(' td:eq(3)');   //当前
                var eq4 = $(this).parent('td').parent('tr').find('.xmoq');   //当前
                var eq5 = $(this).parent('td').parent('tr').find('.sbnt');   //当前
                var eq6 = $(this).parent('td').parent('tr').find('.matchres');   //当前




                $("#o"+key+' td:eq(0)').find('.ckOrder').attr('data-id',id);      // 大框
                $("#o"+key+' td:eq(4)').find('.sname').html(eq0.find('div a span').html());
                $("#o"+key+' td:eq(4)').find('.sbrand').html(eq0.find('div p').html());
                $("#o"+key+' td:eq(4)').find('.sname').addClass(eq0.find('div a span').attr('class')) ;

                $("#o"+key+' td:eq(5)').find('.bomLstTd_attr').html(eq1.find('div span').html());
                $("#o"+key+' td:eq(6)').find('.stock em').html(eq2.find('p i').html());
                $("#o"+key+' td:eq(7)').find('.moqs em').html(eq4.find(' .rmoq').html())  ;
                $("#o"+key+' td:eq(8)').find('div span').html(eq3.find('p span').html());
                $("#o"+key+' td:eq(8)').find('_priCon').html(eq3.find('.c-proPri_lst').html());


                $("#o"+key+' td:eq(6)').find('.rnote').html(eq4.find(' .knote').html());
                $("#o"+key+' td:eq(7)').find('.rnote').html(eq4.find(' .qnote').html())  ;
                $("#o"+key).find('.zprice .text-warning').html(parseFloat(eq3.find('p span').html().replace('￥','')*data.num ))  ;
                $(".sbnt").html(' <button type="button" data-id="'+id+'" class="btn replaceBnt">选择替换</button>')
                $("#o"+key).find('.matchres').html(eq6.html());
                eq5.html('<span class="text-success">当前选择</span>');
                $("#o"+key).find('.moq').find('.icon-replace').attr('data-pid',id);
                $(".com-diaBg").hide();
                ajaxNum();







            })

        }

    })

}


/**
 *
 * @param purl
 * @param data
 * @param key
 * @constructor
 */
function R(purl,da,key,arr,sku) {
    $.post(purl,da,function (res) {
        var htp = '';
        if( res.isn == 1 ){

            var data = res.list[0];
            htp +=' <td class="orange-left" style="position: relative;"> <div class="bomLstTd_pro" style="width: 150px;"><a class="sname" href="javascript:void(0);">';
            htp += '        <span';
            if(data.match !=1){
                htp += '  class="text-danger" ';
            }
            htp +=' >'+data.sku+'</span></a>';
            htp +='            <br><p class="text-ellipsis sbrand"><span>'+data.brandname+'</span></p> </div></td>';
            htp +='   <td><div class="bomLstTd_attr"><div>'+data.rule+'</div></div> </td>';
            htp +='     <td class="lstock"><div style="width: 100px;"><input id="cnum'+key+'" data-price="'+data.cprice+'" data-id="'+data.id+'" class="form-control input-sm text-center count-input" type="text" value="'+da.num+'"> <span class="stock">库存: <em class="">'+data.stock+'</em></span><br>';
            htp +='                 <span class="rnote">'+data.stocknote+' </span> </div> </td>';
            htp +='     <td>  <div style="width: 80px;">  <span class="moqs">  <em class="">'+data.moq+'</em></span> <br> <span class="rnote"> '+data.moqnote+'</span>';
            htp +='               </div> </td>';
            htp +='   <td class="cprice"> <div style="width: auto; white-space: nowrap;"><span class="text-warning">￥'+data.cprice+'</span> <div class="proTriTable--hide">';
            htp +='               <i class="layui-icon"></i>';
            htp +='               <div class="_priCon"><span class="caret--top is-empty"></span>';
            htp +='                   <table>   <thead>   <tr> <th>阶梯</th> <th>单价</th>  </tr> </thead>';
            htp +='                       <tbody> ' ;

            if(data.listprice) {

                data.listprice.forEach(function (it) {

                    htp += '                    <tr>';
                    htp += '                         <td class="text-right">'+it.num+'：</td>';
                    htp += '                       <td class="text-warning">￥'+it.price+'</td>';
                    htp += '                      </tr>';

                });
            }

            htp +='                        </tbody>  </table>  </div>  </div>  </div>   </td>';
            htp +='    <td class="zprice"><span class="text-warning" style="white-space: nowrap;">￥'+parseFloat(data.cprice*da.num)+'</span></td>';
            htp +='    <td class="moq">  <div class="bomLst_opbox" style="white-space: nowrap;">';
            htp +='            <a class="iconfont icon-replace" data-brand="'+da.brand+'" data-arr="'+arr+'" data-id="'+key+'" data-sku="'+sku+'"   data-num="'+da.num+'" href="javascript:">  替换产品 </a>';
            htp +='           <button class="iconfont icon-delete" href="javascript:void(0);">  <i class="layui-icon"></i>  </button>  </div>';
            htp +='     </td>';
            htp += '<td class="matchres">' ;
            if (data.match !=1 ){
                htp += '    <i class="layui-icon color-red">&#x1007;</i>';
            }else {
                htp += '      <i class="layui-icon color-green">&#x1005;</i>';
            }
            htp += '</td>';


            $("#o"+key+' td:eq(0)').html('<input type="checkbox" class="ckOrder" data-id="'+data.id+'">')

        }else{


            htp +=' <td class="orange-left" colSpan="6">';
            htp +='           <div class="clearfix"><p style="line-height: 54px;"><span class="fl text-danger">无法匹配型号，</span>';
            htp +='                <a class="fl" href="javascript:">请修改需求型号/参数</a></p>';
            htp +='           </div>';
            htp +='       </td>';
            htp +='         <td class="moq">';
            htp +='             <div class="bomLst_opbox" style="white-space: nowrap;">';
            htp +='                <button class="iconfont icon-delete" href="javascript:void(0);">';
            htp +='                     <i class="layui-icon">&#xe640;</i>';
            htp +='              </button>';
            htp +='           </div>';
            htp +='        </td>';




            $("#o"+key+' td:eq(0)').html('')

        }

        $("#o"+key+' td:eq(4)').remove();
        $("#o"+key).append(htp);
        repData();
        $(".icon-delete").click(function () {
            $(this).parents('tr').html('');
        })
        ajaxNum();
    })

}

/**
 *
 */
function repData(){
    $(".icon-replace").click(function () {

        var sku = $(this).attr('data-sku');
        var arr = $(this).attr('data-arr');
        var num = $(this).attr('data-num');
        var key = $(this).attr('data-id');
        var brand = $(this).attr('data-brand');
        var pid = $(this).attr('data-pid');
        var limit = 10;

        var sk = '';

        if (arr) {
            sk = arr;
        } else {
            sk = sku;
        }
        var purl = '/index/bom/search';
        var data = {'searchKty': sk, 'num': num,'brand':brand,'pid':pid,'limit':limit};
        S(purl, data,key);
        $("#searchKey").val(sk);
        $("#searchBnt").attr('data-num',num);
        $("#searchBnt").attr('data-id',key);
        $("#searchBnt").attr('data-brand',brand);
        $("#searchBnt").attr('data-pid',pid);
        $(".com-diaBg").show();
    })

}

function ajaxBom(){
    $(".ajaxbom").click(function () {

        var key = $(this).attr('data-id');
        var sku = $("#sku"+key).val();
        var num =$("#num"+key).val();
        var arr = $("#arr"+key).val();
        var pid = $(this).attr('data-pid');
        var limit=1;
        var sk = '';
        if (arr) {
            sk = arr;
        } else {
            sk = sku;
        }

        $(this).parents('.bomRes_edit').siblings('.bomLst_ky').find('span').html(sk)

        $(this).parents('.bomRes_edit').parent('td').siblings('.not-match').find('.request-number').html(num);


        var purl = '/index/bom/search';
        var data = {'searchKty': sk, 'num': num,'brand':'','pid':pid,'limit':1};


        $("#bom_editParams_dia"+key).hide();


        $("#o"+key+' td:eq(5)').remove();
        $("#o"+key+' td:eq(6)').remove();

        $("#o"+key).find('.lstock').remove()
        $("#o"+key).find('.cprice').remove()
        $("#o"+key).find('.zprice').remove()
        $("#o"+key).find('.moq').remove()
        $("#o"+key).find('.matchres').remove()
        $("#o"+key+' td:eq(4)').attr('colspan',7);
        $("#o"+key+' td:eq(4)').html('<i class="layui-icon  layui-anim layui-anim-rotate layui-anim-loop"  >&#xe63d;;</i> 正在匹配中')
        R(purl, data,key,arr,sku);





    })
}



function ajaxBnt(){
    $("#searchBnt").click(function () {

        var sk =   $("#searchKey").val();
        var num = $(this).attr('data-num');
        var key = $(this).attr('data-id');
        var brand = $(this).attr('data-brand');
        var pid = $(this).attr('data-pid');
        var purl = '/index/bom/search';
        var data = {'searchKty': sk, 'num': num,'brand':brand,'pid':pid};

        $("#o"+key+' td:eq(1)').find(".bomLst_ky span").html(sk);

        S(purl, data,key,1);



    })
}

function ajaxNum(){

    $(".count-input").on("blur", function () {

        var num = $(this).val();
        var price = $(this).attr('data-price');
        var key = $(this).attr('data-key');

        if(num<=0){
            layer.msg('不能为 0');
            return false;
        }
        var moq = parseInt($(this).parents('.lstock').next().find('.moqs em').html());

        if(num < moq){
            layer.msg('最小起订量为：'+moq);
            num = moq;
            $(this).val(moq);
            return false;

        }
        $("#price"+key).html(parseFloat(num*price));

    })
}


function  getBom(){
    var bom=$("#bom").text();
    var pid=[]
    var sku=[]
    var brand=[]
    var num=[]
    var totle=[]
    var match=[]
    var data=[]


    $(".bomLstTab td.v1").each(function ( index,item) {
        if($(this).find('input').attr('data-id')){
            pid[index] = $(this).find('input').attr('data-id')
        }else{
            pid[index] =0;
        }
    })
    $(".bomLstTab td.v1").each(function ( index,item) {
        if($(this).find('input').attr('data-match')){
            match[index] = $(this).find('input').attr('data-match')
        }else{
            match[index] =0;
        }

    })
    $(".bomLstTab td.v2").each(function ( index,item) {
        sku[index] =$(this).find('.bomLst_ky span').text();

    })
    $(".bomLstTab td.v3").each(function ( index,item) {
        brand[index] =$(this).find('div').text();

    })
    $(".bomLstTab td.v4").each(function ( index,item) {
        num[index] =$(this).find('.request-number').text();

    })
    totle =[{'pid':pid},{'sku':sku},{'brand':brand},{'num':num},{'match':match}]
    return data={'totle':totle,'bom':bom}
}



function addCart() {

    $("#bom_add_to_cart").click(function () { //加入购物车

        var url = '/index/bom/addCart';
        var data = {};
        var pid =[]
        var num =[]
        $(".bomLstTab td.v1").find('input[type="checkbox"]:checked').each(function ( index,item) {
            var key = $(this).attr('data-key');
            pid[index]  = $(this).attr('data-id') ;
            num[index]=$("#cnum"+key).val();
        })

        if(pid.length<=0){
            layer.msg('请选择产品！');
            return false;
        }

        var buttonPos = $(this).offset();
        var targetPos = $("#cartType1Count").offset();
        var targetWidth = $("#cartType1Count").outerWidth();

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

        data = {'pid':pid,'num':num}


        $.post(url,data,function (res) {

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
                        html +='<td class="item-price">¥'+item.price+'</td>';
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

        })



    })


}
