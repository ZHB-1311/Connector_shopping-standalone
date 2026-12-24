$("#brandInx a").click(function(){

    var id=$(this).attr("data-id");
    $('#brandInx a').removeClass('is-active');
$(this).addClass('is-active');

   var scrollTop = $("#"+id).offset().top;

  $("#brandInx").css({'position':'fixed','top':0,'width':'1175px','z-index':9})
   $("html,body").animate({
        scrollTop: scrollTop
    },500);

})

$(window).scroll(function (){
    var scrollTop=$(window).scrollTop();
    if(scrollTop < 580){

        $("#brandInx").css({'position':'relative'})

    }else{
        $("#brandInx").css({'position':'fixed','top':0,'width':'1175px','z-index':9})
    }
})

