// 筛选交互逻辑
document.addEventListener('DOMContentLoaded', function() {
    // 排序功能
    const sortSelect = document.querySelector('.sort-select');
    sortSelect.addEventListener('change', function() {

        window.location.href = '/index/integral/index/?order='+this.value;
        // 这里可以添加实际的排序逻辑
    });


});

$(".qiandao").click(function () {

    var url = '/index/integral/sign';
    $.post(url, {},function (res) {
        if(res.code == 0 ){
            layer.msg(res.msg);
        }else{
            layer.msg(res.msg);
        }


    })

})



// 兑换弹窗交互 (jQuery版本)
$(document).ready(function() {
    const $exchangeModal = $('#exchangeModal');
    const $closeModal = $('#closeModal');
    const $cancelExchange = $('#cancelExchange');
    const $confirmExchange = $('#confirmExchange');
    const $addressItems = $('.address-item');
    const $addAddress = $('.add-address');
    const $exchangeBtns = $('.exchange-btn:not(.disabled)');

    // 模拟打开兑换弹窗
    function openExchangeModal() {
        var id = $(this).attr('data-id');
        var img = $(this).attr('data-img');
        var name = $(this).attr('data-name');
        var desc = $(this).attr('data-desc');
        var stock = $(this).attr('data-stock');
        var int = $(this).attr('data-int');
        var nint = $(this).attr('data-nint');

        $("#dataname").html(name);
        $("#dataimg").attr('src',img);
        $("#datadesc").html(desc);
        $("#datastock").html(stock);
        $(".dataint").html(int);
        $("#datanint").html(nint);
        $("#gid").val(id);

        if( (nint*1 - int*1) < 0){  //积分不足
            $("#datannint").html('<font style="color:#cc0000"> 积分不足以兑换！</font>');
            $("#confirmExchange").attr('disabled',true)
            $("#confirmExchange").html('不足兑换');
            $("#confirmExchange").addClass('disabled');
        }else{
            $("#datannint").html('兑换后剩余：'+(nint*1 - int*1)+' 积分');
        }




        $exchangeModal.addClass('active');
        $('body').css('overflow', 'hidden');
    }

    // 关闭弹窗
    function closeExchangeModal() {
        $exchangeModal.removeClass('active');
        $('body').css('overflow', '');
    }

    // 点击商品兑换按钮打开弹窗
    $exchangeBtns.on('click', openExchangeModal);

    // 关闭弹窗事件
    $closeModal.on('click', closeExchangeModal);
    $cancelExchange.on('click', closeExchangeModal);

    // 点击遮罩层关闭弹窗
    $exchangeModal.on('click', function(e) {
        if (e.target === this) {
            closeExchangeModal();
        }
    });

    // 选择地址
    $addressItems.on('click', function() {
        $addressItems.removeClass('selected');
        $(this).addClass('selected');
    });



    // 确认兑换
    $confirmExchange.on('click', function() {
        var id = $("#gid").val();
        var aid =  $(".selected").attr('data-id');
        if(!id){
            larey.msg('该商品不存在');
            return false;
        }
        if(!aid){
            larey.msg('请选择地址');
            return false;
        }
        // 这里可以添加兑换逻辑

        var url = '/index/integral/exchange';
        var data ={'id':id,'aid':aid}
        $.post(url,data,function (res) {

            if(res.code == 0){
                layer.msg(res.msg);
            }else{
                layer.msg(res.msg);
                return false;
            }
        })

        closeExchangeModal();

    });





});
// 添加新地址
$('.add-desc').click(function () {

    layui.use('layer', function () {
        var layer = layui.layer;

        layer.open({
            type: 2,
            title: '添加我的地址',
            shade: 0.4,
            area: ['800px', '550px'],
            content: '/index/address/add'
        });
    });
})

getAddressList();


// 获取地址
function getAddressList() {
    layui.use('laytpl', function () {
        var laytpl = layui.laytpl;

        $.getJSON('/index/address/getUserAddress', function (res) {
            $.each(res.data, function (k, v) {
                if (v.is_default == 1) {
                    $('.address-name').text(v.real_name + ' ' + v.phone);
                    $('.address-desc').text(v.province + v.city + v.county + v.detail);

                }
            });
            var getTpl = addressItem.innerHTML;
            laytpl(getTpl).render(res, function(html) {
                $('#address-list').html(html);
                var  w = 0;
                $.each($("#address-list .address-item"),function (index,res) {
                    w +=  $(this).width();
                })

                $("#address-list").css({'width':w+200*1+'px'});

                // 设置默认的地址
                $('.address-item').click(function () {
                    let that = $(this)
                    let id = $(this).attr('data-id');
                    if (!id) {
                        return false;
                    }

                    $.getJSON('/index/address/setDefault', {id: id}, function (res) {
                        if (res.code == 0) {
                            // $('.address-name').text(that.attr('data-name') + ' ' + that.attr('data-phone'));
                            // $('.address-desc').text(that.attr('data-address'));
                            // trailData.address_id = that.attr('data-id');
                            getAddressList();
                        }
                    })
                });
            });
        });
    });
}

// 删除地址
function removeAddress(obj) {

    let layIndex = layer.confirm('您确定要删除该地址吗？', {
        title: '友情提示',
        icon: 3,
        btn: ['确定', '取消']
    }, function () {
        let addressId = $(obj).attr('data-id');
        $.getJSON('/index/address/del', {id: addressId}, function (res) {
            layer.close(layIndex);
            if (res.code == 0) {
                notify.success(res.msg)
                if (addressId == trailData.address_id) {
                    $('.address-name').text('');
                    $('.address-desc').text('');
                }
                trailData.address_id = 0;
                getAddressList();
            } else {
                notify.error(res.msg)
            }
        })
    }, function () {

    });
}

// 编辑地址
function editAddress(obj) {
    event.stopPropagation();
    layui.use('layer', function () {
        var layer = layui.layer;

        layer.open({
            type: 2,
            title: '编辑我的地址',
            shade: 0.4,
            area: ['800px', '550px'],
            content: '/index/address/edit/id/' + $(obj).attr('data-id')
        });
    });
}




