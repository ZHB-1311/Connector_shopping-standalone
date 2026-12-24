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
    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            $('.top-header').css({
                'box-shadow': '0 5px 20px rgba(0,0,0,0.3)',

            });
        } else {
            $('.top-header').css({
                'box-shadow': 'none',

            });
        }
    });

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




$(function(){var i={"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#x27;","`":"&#x60;","=":"&#x3D;"},t=/[&<>"'`=]/g,s=/[&<>"'`=]/;function l(e){return i[e]}function u(e){return s.test(e)?e.replace(t,l):e}var e=navigator.userAgent.toLowerCase(),v=!(-1<e.indexOf("opera"))&&-1<e.indexOf("msie"),f=$("#senderMail");$("#senderMail").keyup(function(e){var i=$("ul.emailList li"),t=$(this);f=$(this);var s="",l=u(t.val()),n=t.val().indexOf("@"),a=!0,o=0,r=(e=e||window.event).keyCode,h=$(".emailList:visible");if(-1!=n&&(s=t.val().substr(n+1),l=u(t.val().substr(0,n))),i.each(function(){if(""==s)$(this).html(l+"@"+$(this).attr("key")),$(this).show();else if(0==$(this).attr("key").indexOf(s)){if($(this).attr("key")==s)return void(a=!1);$(this).html(l+"@"+$(this).attr("key")),$(this).show()}else o++,$(this).empty(),$(this).hide()}),a&&o!=i.length&&""!=l){if(h.length<1&&(38==r||40==r||13==r))return;v?$("ul.emailList").css("top",$(this).offset().top+22).show():$("ul.emailList").css("top",$(this).offset().top+20).show()}else $("ul.emailList").hide()}),$("#senderMail").blur(function(){setTimeout(function(){$("ul.emailList").hide()},200)}),$("ul.emailList li").mouseover(function(){$(this).addClass("now")}).mouseout(function(){$(this).removeClass("now")}).click(function(){f.val($.trim($(this).text())),f.trigger("blur")}),$("#senderMail").keydown(function(e){var i=(e=e||window.event).keyCode,t=$(".emailList:visible"),s=$(".emailList .now");0<t.length&&(38==i?0<s.length&&0<s.prevAll(":visible:first").length?(s.removeClass("now"),s.prevAll(":visible:first").addClass("now")):(0<s.length&&s.removeClass("now"),$("ul.emailList li:visible").last().addClass("now")):40==i&&(0<s.length&&0<s.nextAll(":visible:first").length?(s.removeClass("now"),s.nextAll(":visible:first").addClass("now")):(0<s.length&&s.removeClass("now"),$("ul.emailList li:visible").first().addClass("now"))),13==i&&(0<s.length?($(this).val(s.text()),s.removeClass("now"),$("ul.emailList").hide(),$(this).blur(),e.preventDefault(),e.returnValue=!1):t.hide()))})});;jQuery.extend({createUploadIframe:function(e,t){var o,n="jUploadFrame"+e;return window.ActiveXObject?(o=document.createElement('<iframe id="'+n+'" name="'+n+' " />'),"boolean"==typeof t?o.src="javascript:false":"string"==typeof t&&(o.src=t)):((o=document.createElement("iframe")).id=n,o.name=n),o.style.position="absolute",o.style.top="-1000px",o.style.left="-1000px",document.body.appendChild(o),o},createUploadForm:function(e,t){var o="jUploadForm"+e,n="jUploadFile"+e,r=jQuery('<form  action="" method="POST" name="'+o+'" id="'+o+'" enctype="multipart/form-data"></form>'),a=oldElement=jQuery("#"+t);return a=oldElement.clone(!0).val(""),oldElement.attr("id",n).before(a).appendTo(r),r.css({top:"-1200px",left:"-1200px",position:"absolute"}).appendTo("body"),r},ajaxFileUpload:function(a){a=jQuery.extend({},jQuery.ajaxSettings,a);var e=(new Date).getTime(),t=jQuery.createUploadForm(e,a.fileElementId),u=jQuery.createUploadIframe(e,a.secureuri),o=(t.attr("id"),u.id);a.global&&!jQuery.active++&&jQuery.event.trigger("ajaxStart");var c=!1,d={};a.global&&jQuery.event.trigger("ajaxSend",[d,a]);var n=function(e){var t=u;try{t.contentWindow?(d.responseText=t.contentWindow.document.body?t.contentWindow.document.body.innerHTML:null,d.responseXML=t.contentWindow.document.XMLDocument?t.contentWindow.document.XMLDocument:t.contentWindow.document):t.contentDocument&&(d.responseText=t.conteioNDocument.document.body?t.contentDocument.document.body.innerHTML:null,d.responseXML=t.contentDocument.document.XMLDocument?t.contentDocument.document.XMLDocument:t.contentDocument.document)}catch(r){jQuery.handleError(a,d,null,r)}if(d||"timeout"==e){var o;c=!0;try{if("error"!=(o="timeout"!=e?"success":"error")){var n=jQuery.uploadHttpData(d,a.dataType);a.success&&a.success(n,o),a.global&&jQuery.event.trigger("ajaxSuccess",[d,a])}else jQuery.handleError(a,d,o)}catch(r){o="error",jQuery.handleError(a,d,o,r)}a.global&&jQuery.event.trigger("ajaxComplete",[d,a]),a.global&&!--jQuery.active&&jQuery.event.trigger("ajaxStop"),a.complete&&a.complete(d,o),jQuery(t).unbind(),setTimeout(function(){},100),d=null}};jQuery(u).load(n),0<a.timeout&&setTimeout(function(){c||n("timeout")},a.timeout);try{u.contentWindow.name=o,t.attr("action",a.url).attr("method","POST").attr("target",o),t.submit()}catch(r){jQuery.handleError(a,d,null,r)}return{abort:function(){}}},uploadHttpData:function(r,type){var data=!type;return data="xml"==type||data?r.responseXML:r.responseText,data=data.replace(/<\/pre>/i,"").replace(/<pre.*>/i,""),"script"==type&&jQuery.globalEval(data),"json"==type&&eval("data = "+data),"html"==type&&jQuery("<div>").html(data).evalScripts(),data}});;var email4ZH="^((([a-z]|\\d|[!#\\$%&'\\*\\+\\-\\/=\\?\\^_`{\\|}~]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])+(\\.([a-z]|\\d|[!#\\$%&'\\*\\+\\-\\/=\\?\\^_`{\\|}~]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])+)*)|((\\x22)((((\\x20|\\x09)*(\\x0d\\x0a))?(\\x20|\\x09)+)?(([\\x01-\\x08\\x0b\\x0c\\x0e-\\x1f\\x7f]|\\x21|[\\x23-\\x5b]|[\\x5d-\\x7e]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])|(\\\\([\\x01-\\x09\\x0b\\x0c\\x0d-\\x7f]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF]))))*(((\\x20|\\x09)*(\\x0d\\x0a))?(\\x20|\\x09)+)?(\\x22)))@((([a-z]|\\d|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])|(([a-z]|\\d|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])([a-z]|\\d|-|\\.|_|~|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])*([a-z]|\\d|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])))\\.)+(([a-z]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])|(([a-z]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])([a-z]|\\d|-|\\.|_|~|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])*([a-z]|[\\u00A0-\\uD7FF\\uF900-\\uFDCF\\uFDF0-\\uFFEF])))\\.?$",onlyNumber="^[0-9]\\d*$",chineseAbc=".*([^\\x00-\\xFF]|[a-zA-Z])+.*",telephoneR="^([0-9\\-]+)?$",existsInput=0;function fileUploadCheck(t,a,i,r){if(t)if(/(.*)\.(jpg|gif|jpeg|txt|doc|pdf|xls)$/i.test(t))jQuery.ajaxFileUpload({url:"/inquiryAjax.do?xcase=checkMessageFileSize&file4=MESSAGE&attachName="+i,secureuri:!1,fileElementId:a,dataType:"json",success:function(i,s){if("undefined"!=typeof i.error&&null!=i.error&&""!=i.error)alert(i.error);else{$("#"+a).before($('form[id^="jUploadForm"]').find("input").attr("id",a)).remove();var e=0;e=r.attr("idx");var n=t.lastIndexOf("/");-1!=n&&(t=t.substring(0,n)),$(".uploaded-img-lst").append('<li class="uploaded-img-item" idx="'+e+'">'+t+'<span class="close">×</span></li>'),3<++e&&(e=1),$("#attachFile_"+e).show(),3<=$(".uploaded-img-lst").find("li").size()&&$(".upload-input").hide(),$("#uploadedImg").show()}},error:function(i,s,e){alert("上传文件错误，请重新上传。")}});else{var s=jQuery("#"+a);s.after(s.clone(!0).val("")),s.remove(),alert("请上传jpg，jpeg，gif，txt，doc，pdf，xls格式的附件。")}}function submitCheck(){var i=!0;(""==$.trim($("#subject").val())&&($("#subject").siblings("div").addClass("form-error"),$("#subject").siblings("div").html('<span class="info">请填写信息主题。</span>'),i=!1),""==$.trim($("#content").val())||"请填写您想了解的详细信息，如产品规格、价格、起订量等"==$.trim($("#content").val())?($("#content").siblings("div").addClass("form-error"),$("#content").siblings("div").html('<span class="info">请填写详细说明。</span>'),i=!1):new RegExp(onlyNumber).test($.trim($("#content").val()))?($("#content").siblings("div").addClass("form-error"),$("#content").siblings("div").html('<span class="info">详细说明不能为纯数字，请更正。</span>'),i=!1):4e3<$.trim($("#content").val()).length&&($("#content").siblings("div").addClass("form-error"),$("#content").siblings("div").html('<span class="info">您的详细说明最多只可填写4000个字，请更正。</span>'),i=!1),""==$.trim($("#senderCom").val())&&($("#senderCom").parent().find("div").addClass("form-error"),$("#senderCom").parent().find("div").html('<span class="info">请填写您的公司名称。</span>'),i=!1),""==$.trim($("#senderName").val())?($("#senderName").parent().find("div").addClass("form-error"),$("#senderName").parent().find("div").html('<span class="info">请填写您的姓名。</span>'),i=!1):new RegExp(chineseAbc).test($.trim($("#senderName").val()))||($("#senderName").parent().find("div").addClass("form-error"),$("#senderName").parent().find("div").html('<span class="info">请填写您的中文或英文名称。</span>')),""==$.trim($("#senderMail").val())||"请填写真实有效的邮箱，以免贻误您的商机"==$.trim($("#senderMail").val())?($("#senderMail").parent().find("div").addClass("form-error"),$("#senderMail").parent().find("div").html('<span class="info">请填写真实有效的邮箱，以免贻误您的商机。</span>'),i=!1):50<$("#senderMail").val().length?($("#senderMail").parent().find("div").addClass("form-error"),$("#senderMail").parent().find("div").html('<span class="info">电子邮箱长度超过50字符。</span>'),i=!1):new RegExp(email4ZH).test($.trim($("#senderMail").val()))||($("#senderMail").parent().find("div").addClass("form-error"),$("#senderMail").parent().find("div").html('<span class="info email">电子邮箱格式不正确，请填写有效的电子邮箱。</span>'),i=!1),""==$.trim($("#senderTel").val())||"请填写手机号码或联系电话"==$.trim($("#senderTel").val())?($("#senderTel").parent().find("div").addClass("form-error"),$("#senderTel").parent().find("div").html('<span class="info">请填写手机号码或联系电话。</span>'),i=!1):new RegExp(telephoneR).test($.trim($("#senderTel").val()))||($("#senderTel").parent().find("div").addClass("form-error"),$("#senderTel").parent().find("div").html('<span class="info">请填写数字或“-”。</span>'),i=!1),""==$("#verification_code").val()&&($("#verification_code").parent().find("div").addClass("form-error"),$("#verification_code").parent().find("div").html('<span class="info">请根据图中的字符正确输入验证码。</span>'),i=!1),0<existsInput)&&(0==($("input[name='prodCommonInfo']:checked").length||0)&&($("#prodCommonInfoErr").addClass("form-error"),$("#prodCommonInfoErr").html('<span class="info">请选择您要了解的产品信息。</span>'),i=!1));return i&&(document.getElementById("send").disabled=!0),i}$(function(){existsInput=$("input[name='prodCommonInfo']").length||0,$("input[type=radio]").css("border",""),$("#send").click(function(){var i=$("input[name=receiverComId]").val(),s=function t(i){for(var s=window.location.search.substring(1).split("&"),e=0;e<s.length;e++){var n=s[e].split("=");if(n[0]==i)return n[1]}return!1}("buyerId"),e={comId:i,buyerId:s};return s&&$.get("/expo/inviteSupplierEmail/",e,function(i){},"json"),$("#submitForm").submit(),!1}),$("#btn").click(function(){$("div.batch-target-panel").is(":hidden")?($(this).addClass("btn-drop-exd"),$("div.batch-target-panel").show()):($(this).removeClass("btn-drop-exd"),$("div.batch-target-panel").hide())}),$("#subject").focus(function(){$(this).siblings("div").html(""),$(this).removeClass().addClass("txt-real"),$(this).siblings("div").removeClass()}).blur(function(){""==$.trim($(this).val())&&($(this).siblings("div").addClass("form-error"),$(this).siblings("div").html('<span class="info">请填写信息主题。</span>'))}),0<existsInput&&$("input[name='prodCommonInfo']").click(function(){var i=$("input[name='prodCommonInfo']:checked").length||0;$("#prodCommonInfoErr").empty(),$("#prodCommonInfoErr").removeClass(),0==i&&($("#prodCommonInfoErr").addClass("form-error"),$("#prodCommonInfoErr").html('<span class="info">请选择您要了解的产品信息。</span>'),checkOk=!1)}),$("#content").focus(function(){"请填写您想了解的详细信息，如产品规格、价格、起订量等"==$.trim($(this).val())&&($(this).val(""),$(this).removeClass().addClass("txt-real"),$(this).siblings("div").removeClass()),$(this).siblings("div").empty(),$(this).siblings("div").removeClass()}).blur(function(){""==$.trim($(this).val())?($(this).removeClass(),$(this).val("请填写您想了解的详细信息，如产品规格、价格、起订量等"),$(this).siblings("div").addClass("form-error"),$(this).siblings("div").html('<span class="info">请填写详细说明。</span>')):new RegExp(onlyNumber).test($.trim($("#content").val()))?($("#content").siblings("div").addClass("form-error"),$("#content").siblings("div").html('<span class="info">详细说明不能为纯数字，请更正。</span>'),checkOk=!1):4e3<$.trim($(this).val()).length&&($(this).siblings("div").addClass("form-error"),$(this).siblings("div").html('<span class="info">您的详细说明最多只可填写4000个字，请更正。</span>'))}),$("#senderCom").focus(function(){$(this).parent().find("div").empty(),$(this).removeClass().addClass("txt-real"),$(this).parent().find("div").removeClass()}).blur(function(){""==$.trim($(this).val())&&($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请填写您的公司名称。</span>'))}),$("#senderName").focus(function(){$(this).parent().find("div").empty(),$(this).parent().find("div").removeClass(),$(this).removeClass().addClass("txt-real"),$(this).parent().find("div").removeClass()}).blur(function(){""==$.trim($(this).val())?($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请填写您的姓名。</span>')):new RegExp(chineseAbc).test($.trim($(this).val()))||($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请填写您的中文或英文名称。</span>'))}),$("#senderMail").focus(function(){"请填写真实有效的邮箱，以免贻误您的商机"==$(this).val()&&($(this).val(""),$(this).removeClass().addClass("txt-real")),$(this).parent().find("div").empty(),$(this).parent().find("div").removeClass()}).blur(function(){""==$.trim($(this).val())?($(this).removeClass(),$(this).val("请填写真实有效的邮箱，以免贻误您的商机"),$(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请填写真实有效的邮箱，以免贻误您的商机。</span>')):50<$(this).val().length?($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">电子邮箱长度超过50字符。</span>')):new RegExp(email4ZH).test($.trim($(this).val()))?new RegExp(email4ZH).test($.trim($(this).val()))&&($(this).parent().find("div").empty(),$(this).parent().find("div").removeClass()):($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info email">电子邮箱格式不正确，请填写有效的电子邮箱。</span>'))}),$("#senderTel").focus(function(){"请填写手机号码或联系电话"==$(this).val()&&($(this).val(""),$(this).removeClass().addClass("txt-real")),$(this).parent().find("div").empty(),$(this).parent().find("div").removeClass()}).blur(function(){""==$.trim($(this).val())?($(this).removeClass(),$(this).val("请填写手机号码或联系电话"),$(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请填写手机号码或联系电话。</span>')):new RegExp(telephoneR).test($.trim($(this).val()))||($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请输入有效的固定电话或手机号码。</span>'))}),$("#verification_code").focus(function(){$(this).parent().find("div").empty(),$(this).parent().find("div").removeClass()}).blur(function(){""==$.trim($(this).val())&&($(this).parent().find("div").addClass("form-error"),$(this).parent().find("div").html('<span class="info">请根据图中的字符正确输入验证码。</span>'))}),$(".icon-edit").click(function(){$(this).parent().parent().siblings().show(),$(this).parent().parent().remove()}),$(".editable").mouseover(function(){$(this).find("i").show()}).mouseout(function(){$(this).find("i").hide()}),$(".refresh").click(function(){var i=(new Date).getTime();$("#validateKey").val(i),$("#validateImg").html('<img src="/validateimage/'+i+'.gif" alt="Verification Code" />')}),$(".upload-attachment").find('input[type="file"]').change(function(){var i=$(this),s=i.val();fileUploadCheck(s=s.substr(s.lastIndexOf("\\")+1),i.attr("id"),i.attr("name"),i)}),$(".uploaded-img-lst .close").live("click",function(){$(".upload-input").show();var i=$(this).parent().attr("idx");$('.uploaded-img-item[idx="'+i+'"]').remove(),$(".upload-file").hide(),$("#attachFile_"+i).val(""),$("#attachFile_"+i).show(),$(".upload-input").find('input[type="text"]').show(),$(".upload-input").find("button").show(),$(".uploaded-img-item").length<=0&&$("#uploadedImg").hide()})});