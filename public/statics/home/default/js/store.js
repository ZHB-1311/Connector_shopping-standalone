$(function(){
    $(".tab-t").click(function () {
      var id = $(this).attr("data-rank");
     $(this).siblings(".tab-t").removeClass('iconnew active');
      $(this).addClass('iconnew active');
        $(this).parent('.tab-tit').next('.tab-content').find(".tab-c").removeClass('active');
  $(this).parent('.tab-tit').next('.tab-content').find(".tab-c"+id).addClass('active');




    })

})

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
