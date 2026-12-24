$(".thumbnail img").click(function () {
    $(this).parent().addClass('active').siblings().removeClass('active');
    var src = $(this).attr('src');
    $(".featured-image img").attr('src',src);

})

$(function () {

    $(".vertical-img img").click(function () {
        var src = $(this).attr('src');
        $("#mainimg").attr('src',src);
    })



    $(".category_index li").click(function () {
        var id = $(this).attr('data-id');
        if (id == 'all') {
            $(".goods_one_cate_detail").show();

            $(".category_index li").removeClass("is-active");
            $(this).addClass("is-active");

        } else {
            $(".goods_one_cate_detail").show();
            $(".goods_one_cate_detail:not('#p" + id + "')").hide();
            $(".category_index li").removeClass("is-active");
            $(this).addClass("is-active");
        }


    })




    $('.goods-cate-one').click(function () {
        if ($('.am-dropdown-content').css('display') == 'none') {
            $('.am-dropdown-content').show()
        } else {
            $('.am-dropdown-content').hide()
        }
    })
})




$(document).ready(function() {
    // Show modal function


    // Hide modal function
    function hidePriceModal() {
        $('#priceModalOverlay').fadeOut();
        $('#priceModalContainer').fadeOut();
    }

    // Close modal when clicking overlay or close button
    $('#priceModalOverlay, #priceModalCloser, #cancelBtn').click(function() {
        hidePriceModal();
    });

    // Prevent modal from closing when clicking inside the container
    $('#priceModalContainer').click(function(e) {
        e.stopPropagation();
    });

    // Submit form via AJAX
    $('#submitBtn').click(function() {

        // Validate terms checkbox
        if (!$('#termsCheckbox').is(':checked')) {
            $('#termsError').removeClass('hide');
            return;
        } else {
            $('#termsError').addClass('hide');
        }

        // Validate form fields
        let isValid = true;
        const proname = $('#proname').val().trim();
        const proamount = $('#proamount').val().trim();
        const phonenum = $('#phonenum').val().trim();


        if (!proname ) {
            $('#proname_error').text('请输入产品名称').removeClass('hide');
            isValid = false;
        } else {
            $('#proname_error').addClass('hide');
        }




        if (!proamount) {
            $('#proamount_error').text('请输入采购数量').removeClass('hide');
            isValid = false;
        } else {
            $('#proamount_error').addClass('hide');
        }

        if (!phonenum) {
            $('#phonenum_error').text('请输入联系电话').removeClass('hide');
            isValid = false;
        } else {
            $('#phonenum_error').addClass('hide');
        }

        if (!isValid) return;

        // Prepare form data
        const formData = {
            entityId: $('#entityId').val(),
            title: proname,
            buyamount: proamount,
            phone: phonenum,

        };

        // AJAX request
        $.ajax({
            url: '/index/supply/messageApi', // Replace with your actual endpoint
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Show success message or redirect
                    layer.msg('报价请求已提交成功！');
                    hidePriceModal();
                } else {
                    alert('提交失败: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('请求出错: ' + error);
            }
        });
    });

    // Example of how to trigger the modal (you can call showPriceModal() when needed)
    // showPriceModal();
});


$(function() {
    // 打开弹窗
    $('#openConsultBtn, #consultOverlay, #openConsultBtn2 ').click(function(e) {
        if(e.target === document.getElementById('consultOverlay')) return;
        $('#consultOverlay, #consultContainer').fadeIn();
    });

    // 关闭弹窗
    $('#consultClose, #cancelBtn2, #consultOverlay').click(function() {
        $('#consultOverlay, #consultContainer').fadeOut();
    });

    // 阻止冒泡
    $('#consultContainer').click(function(e) {
        e.stopPropagation();
    });

    // 表单验证
    function validateForm() {
        let isValid = true;
        const phoneReg = /^1[3-9]\d{9}$/;

        // 验证姓名
        if($('#userName').val().trim() === '') {
            $('#nameError').show();
            isValid = false;
        } else {
            $('#nameError').hide();
        }

        // 验证手机号
        if(!phoneReg.test($('#userPhone').val())) {
            $('#phoneError').show();
            isValid = false;
        } else {
            $('#phoneError').hide();
        }

        // 验证留言内容
        if($('#message').val().trim() === '') {
            $('#messageError').show();
            isValid = false;
        } else {
            $('#messageError').hide();
        }

        return isValid;
    }

    // 提交表单
    $('#submitBtn2').click(function() {
        if(!validateForm()) return;

        // 收集表单数据
        const formData = {
            entityId: $('#entityId2').val(),
            name: $('#userName').val().trim(),
            phone: $('#userPhone').val().trim(),
            message: $('#message').val().trim()
        };
        // 发送AJAX请求
        $.ajax({
            url: '/index/supply/submitConsult',
            method: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    layer.msg('留言提交成功！');
                    $('#consultForm')[0].reset();
                    $('#consultOverlay, #consultContainer').fadeOut();
                } else {
                    alert('提交失败: ' + response.message);
                }


            },
            error: function() {
                layer.msg('提交失败: ' + response.message);


            }
        });
    });
});

$(document).ready(function() {
    // Quantity increment
    $('.detailAdd_add').click(function() {
        var input = $(this).siblings('.detailAdd_num');
        var max = parseInt(input.attr('data-max')) || 9999;
        var currentVal = parseInt(input.val()) || 0;
        if(currentVal < max) {
            input.val(currentVal + 1);
        } else {
            layer.msg('已达到最大库存数量');
        }
    });

    // Quantity decrement
    $('.detailAdd_minus').click(function() {
        var input = $(this).siblings('.detailAdd_num');
        var currentVal = parseInt(input.val()) || 0;
        if(currentVal > 1) {
            input.val(currentVal - 1);
        }
    });

    // Validate input manually entered
    $('.detailAdd_num').on('change', function() {
        var max = parseInt($(this).attr('data-max')) || 9999;
        var val = parseInt($(this.val())) || 1;
        if(val < 1) {
            $(this).val(1);
        } else if(val > max) {
            $(this).val(max);
            layer.msg('超过最大库存数量');
        }
    });


    let checkedGoods = [{
        id: 0,
        price: 0,
        num: 1,
        typey:'supplyType',

    }];

    // Direct purchase
    $('#buy').click(function() {
        var id = $(this).attr('data-id');
        var stock = parseInt($('#productNum').attr('data-max')) || 0;
        var quantity = parseInt($('#productNum').val()) || 0;

        if(quantity <= 0) {
            layer.msg('请选择正确的数量！');
            return false;
        }

        if(quantity > stock) {
            layer.msg('您要购买的数量大于该商品的库存数量，请重新选择！');
            return false;
        }

        // Assuming checkedGoods is defined elsewhere
        if(typeof checkedGoods !== 'undefined'  ) {
            checkedGoods[0].num = quantity;
            checkedGoods[0].id = id;


            $('#order_data').val(JSON.stringify(checkedGoods));
            $('#buy_goods').click();
        }
    });
});
