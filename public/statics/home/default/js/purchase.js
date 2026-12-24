var a = $(".offer-tb").find("tbody");


$(".add-product").click(function () {
    var pg = $(".ung").hasClass('hide');
    var id = 0;
    $(".ung").each(function (item, index) {

        if ($(this).hasClass('hide')) {
            id = $(this).attr('data-id');
            return false;

        }

    })
    $("#p" + id).removeClass('hide');
    a.find(".remove").show()
})

$(".remove").click(function (){
    $(this).parent().parent().html('');
})


$(".del").click(function () {
    var id = $(this).attr('data-id');
    layui.use('layer', function () {

        var layer = layui.layer;
        var index = 0;
        index = layer.confirm('确定删除该数据？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            var url ='/index/user/purchaseDel';
            $.getJSON(url, {'id':id}, function (res) {
                console.log(res);
                if (res.code === 0) {
                    layer.msg(res.msg)
                    setTimeout(function () {
                     location.reload();

                    }, 800)
                } else {
                    layer.msg(res.msg)
                }
            })
        }, function(){

        });
    })
})



$(".delsupply").click(function () {
    var id = $(this).attr('data-id');
    layui.use('layer', function () {

        var layer = layui.layer;
        var index = 0;
        index = layer.confirm('确定删除该数据？', {
            title: '友情提示',
            icon: 3,
            btn: ['确定', '取消']
        }, function() {
            var url ='/index/user/supplyDel';
            $.getJSON(url, {'id':id}, function (res) {
                console.log(res);
                if (res.code === 0) {
                    layer.msg(res.msg)
                    setTimeout(function () {
                        layer.close(index);

                    }, 800)
                } else {
                    layer.msg(res.msg)
                }
            })
        }, function(){

        });
    })
})

