var time = 60;
var lock = false;
$(function () {
    let search = window.location.search;

    Qmsg.config({
        timeout: 1000
    })

    $('.login_label').click(function () {

        let index = $(this).index()
        $('.login_label').removeClass('label_active')
        $(this).removeClass('label_active').addClass('label_active')

        if (index == 0) {
            $('.login_form_box').show();
            $('.reg_form_box').hide();
            nowFormType = 1;
        } else {
            $('.login_form_box').hide();
            $('.reg_form_box').show();
            nowFormType = 2;
        }
    });

    document.onkeydown = function (event) {
        var e = event || window.event;
        if (e && e.keyCode == 13) {
            if (nowFormType == 1) {
                $('.login_btn').click();
            } else {
                $('.reg_btn').click();
            }
        }
    }

    $('#reg_type').click(function () {

        if (nowregType == 1) {
            $('#k_login').hide();
            $('#r_login').show();
            $(this).text('手机号注册');
            $(".login-form").css({'height':'650px'})
            nowregType = 2;
            nowregFormType=2;
        } else {
            $('#k_login').show();
            $('#r_login').hide();
            $(".login-form").css({'height':'500px'})
            nowregType = 1;
            nowregFormType=1;
            $(this).text('账号密码注册');
        }
    });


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
            let loginForm = {};
            if (nowLoginType == 1) {

                loginForm = {
                    phone: $('.login_phone').val(),
                    password: $('.login_pwd').val(),
                    loginType: 1,
                    type: 'login_sms_code',
                    ref:$(".ref").val(),
                };

                if (loginForm.phone == '') {
                    Qmsg['error']('请输入手机号/用户名/邮箱名')
                    return false;
                }

                if (loginForm.password == '') {
                    Qmsg['error']('请输入密码')
                    return false;
                }
            } else {
                loginForm = {
                    phone: $('.login_code_phone').val(),
                    code: $('.login_code').val(),
                    loginType: 2,
                    type: 'login_sms_code',
                    ref:$(".ref").val(),
                };

                if (loginForm.phone == '') {
                    Qmsg['error']('请输入手机号')
                    return false;
                }

                if (loginForm.code == '') {
                    Qmsg['error']('请输入验证码')
                    return false;
                }
            }

            $.post(loginUrl, loginForm, function (res) {
                // 检查 ref 是否包含 "forget"
                if (loginForm.ref && loginForm.ref.indexOf('forget') !== -1) {
                    // 如果包含 "forget"，跳转到首页
                    window.location.href = '/';
                    return false;
                }
                if (loginForm.ref && loginForm.ref.indexOf('login') !== -1) {
                    // 如果包含 "forget"，跳转到首页
                    window.location.href = '/';
                    return false;
                }
                if (res.code == 0) {
                    Qmsg['success'](res.msg)
                    setTimeout(function () {
                        if (loginForm.ref) {
                            window.location.href = loginForm.ref
                        } else {
                            window.location.href = '/';
                        }
                    }, 1000);
                } else {
                    Qmsg['error'](res.msg)
                }
            }, 'json')
        })
    });

    // 注册
    $('.reg_btn').click(function () {
        layui.use('layer', function () {
            var layer = layui.layer;
            var regForm = {};

            if( nowregFormType == 1 ){

                regForm = {
                    phone : $('.reg_phone').val(),
                    password : $('.reg_pwd').val(),
                    code : $('.reg_code').val(),
                    type: 'reg_sms_code'
                }
                if ( regForm.phone == '') {
                    Qmsg['error']('请输入手机号')
                    return false;
                }

                if ( regForm.password == '') {
                    Qmsg['error']('请输入密码')
                    return false;
                }
                if ( regForm.code == '') {
                    Qmsg['error']('请输入验证码')
                    return false;
                }

            }else{

                regForm = {
                    username : $('.reg_user_name').val(),
                    email : $('.reg_email').val(),
                    password : $('.reg_pwd1').val(),
                    rpassword : $('.reg_rpwd1').val(),
                    vcode : $('.r_code').val(),
                    type: 'reg_type'
                }

                if ( regForm.username == '') {
                    Qmsg['error']('请输入用户名')
                    return false;
                }
                if ( regForm.email == '') {
                    Qmsg['error']('请输入邮箱名')
                    return false;
                }
                if ( regForm.password == '') {
                    Qmsg['error']('密码不能为空')
                    return false;
                }
                if ( regForm.password != regForm.rpassword) {
                    Qmsg['error']('重复密码错误！')
                    return false;
                }
                if ( regForm.vcode == '') {
                    Qmsg['error']('请输入验证码')
                    return false;
                }




            }



            if (!$('.agree').is(":checked")) {
                Qmsg['error']('请同意 用户协议 和 隐私政策')
                return false;
            }

            $.post(regUrl, regForm , function (res) {
                if (res.code == 0) {
                    Qmsg['success'](res.msg)
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000)
                } else {
                    Qmsg['error'](res.msg)
                }
            }, 'json');
        })

    });

    // 获取验证码
    $('.code').click(function () {
        if (!lock) {
            let phone = '';
            let type = '';
            if (nowFormType == 1) {
                phone = $('.login_code_phone').val();
                type = 'login_sms_code';
            } else {
                phone = $('.reg_phone').val();
                type = 'reg_sms_code';
            }

            if (phone == '') {
                Qmsg['error']('请输入手机号')
                return false;
            }
            lock = true;

            layui.use('layer', function() {

                layer.open({
                    type: 2,
                    title: '',
                    shadeClose: true,
                    shade: 0.6,
                    area: ['320px', '450px'],
                    content: '/index/login/captcha?phone=' + phone + '&type=' + type
                });
            })
        }

        return false;
    });
})

function countDown(msg) {
    if (msg != '短信发送成功') {
        Qmsg['error'](msg)
        return false;
    }

    Qmsg['success'](msg)
    let timeInterval = setInterval(function () {
        time = time - 1;
        $('.code').text(time + '秒');
        if (time == 0) {
            $('.code').text('获取验证码');
            clearInterval(timeInterval);
            time = 60;
            lock = false
        }
    }, 1000)
}