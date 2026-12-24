var $jscomp = $jscomp || {};
$jscomp.scope = {};
$jscomp.findInternal = function (b, d, e) {
    b instanceof String && (b = String(b));
    for (var f = b.length, g = 0; g < f; g++) {
        var h = b[g];
        if (d.call(e, h, g, b)) return {i: g, v: h}
    }
    return {i: -1, v: void 0}
};
$jscomp.ASSUME_ES5 = !1;
$jscomp.ASSUME_NO_NATIVE_MAP = !1;
$jscomp.ASSUME_NO_NATIVE_SET = !1;
$jscomp.SIMPLE_FROUND_POLYFILL = !1;
$jscomp.defineProperty = $jscomp.ASSUME_ES5 || "function" == typeof Object.defineProperties ? Object.defineProperty : function (b, d, e) {
    b != Array.prototype && b != Object.prototype && (b[d] = e.value)
};
$jscomp.getGlobal = function (b) {
    return "undefined" != typeof window && window === b ? b : "undefined" != typeof global && null != global ? global : b
};
$jscomp.global = $jscomp.getGlobal(this);
$jscomp.polyfill = function (b, d, e, f) {
    if (d) {
        e = $jscomp.global;
        b = b.split(".");
        for (f = 0; f < b.length - 1; f++) {
            var g = b[f];
            g in e || (e[g] = {});
            e = e[g]
        }
        b = b[b.length - 1];
        f = e[b];
        d = d(f);
        d != f && null != d && $jscomp.defineProperty(e, b, {configurable: !0, writable: !0, value: d})
    }
};
$jscomp.polyfill("Array.prototype.find", function (b) {
    return b ? b : function (b, e) {
        return $jscomp.findInternal(this, b, e).v
    }
}, "es6", "es3");
(function (b) {
    window.OfferList = b
})(function () {
    var b = $(".offer-tb").find("tbody tr"), d = b.length || 0, e = {}, f = null, g = !0;
    this._init = function () {
        this._bindEvent();
        this._dataMapping();
        this._virtualBox()
    };
    this._bindEvent = function () {
        $(".offer-tb").on("click", "i.remove", this._remove);
        $(".offer-tb").on("click", "div.cate", this._showIndustry);
        $(".offer-tb").on("click", "i.remove-img", this._deleteImage);
        $(".offer-tb").on("change", "input.upload-img", this._uploadImage);
        $(".offer-tb").on("hide", "div.cate", this._validateIndustry);
        $(".offer-tb").find(".col1 input").validation("register", {
            method: "noblank",
            message: "\u8bf7\u8f93\u5165\u91c7\u8d2d\u4ea7\u54c1"
        });
        $(".offer-tb").find(".col3 input").validation("register", {
            method: "noblank",
            message: "\u8bf7\u8f93\u5165\u91c7\u8d2d\u91cf"
        });
        $.validation("validateOnBlur");
        $.validation("decorate", {focus: "blue-border", blur: "red-border"})
    };
    this._dataMapping = function () {
        b.each(function (a) {
            $(this).data("index", a);
            e["tr_" + a] = $(this);
            $(this).find(".col2").find("div.cate").data("state", !0)
        })
    };
    this._virtualBox = function () {
        var a = $("<div>");
        a.css({display: "none"});
        var c = $("<form>");
        c.attr({
            id: "imageUploadForm",
            enctype: "multipart/form-data",
            action: "/manage.php?op=upload&new=1&i=1&callback=uploadCallback",
            method: "POST",
            target: "imguploadframe"
        });
        a.append(c);
        $("body").append(a)
    };
    this._getInstance = function (a) {
        var c = $("<tr>");
        c.data("index", d);
        this._assemble(c, a);
        e["tr_" + d] = c;
        d++;
        return c
    };
    this._assemble = function (a, c) {
        a.append(h.operate());
        a.append(h.common("input", 1, 1, "productname"));
        a.append(h.industry());
        a.append(h.common("input", 3, 1, "buynum", "\u9762\u8bae"));
        a.append(h.common("input", 4, 1, "unit"));
        a.append(h.common("input", 5, 0, "unitprice", "\u9762\u8bae"));
        5 != c && (a.append(h.common("textarea", 6, 0, "remarks")), a.append(h.upload()))
    };
    this._remove = function () {
        var a = $(this).parents("tr");
        if (a.siblings().length) {
            1 == a.siblings().length && a.siblings().find(".remove").hide();
            e["tr_" + a.data("index")] = null;
            var c = a.find(".category-container");
            0 < c.length && c.trigger("unmount");
            a.remove()
        }
    };
    this._showIndustry = function (a) {
        a.stopPropagation();
        a = $(this).prev().val();
        $(".category-container").trigger("mount", {elem: this, cids: a})
    };
    this._validateIndustry = function (a, c) {
        c.change && $(this).data("state", c.state);
        h.validateIndustry($(this).parents("td"))
    };
    this._deleteImage = function () {
        var a = $(this).parents("td");
        a.find(".upload-back").hide();
        var c = a.find(".upload-pan"), b = h.genInputFile();
        c.find('input[type="file"]').remove();
        c.append(b);
        c.show();
        a.find('[data-role="temp-addr"]').val("")
    };
    this._uploadImage = function () {
        if (g) {
            var a = this.value, c = a.lastIndexOf(".") +
                1;
            a = a.substr(c).toLowerCase();
            "jpg" !== a && "jpeg" !== a && "png" !== a ? alert("\u56fe\u7247\u7c7b\u578b\u9519\u8bef\uff0c\u53ea\u80fd\u4e0a\u4f20jpg\u3001jpeg\u3001png\u683c\u5f0f\u56fe\u7247") : (g = !1, f = $(this).parents("td"), a = $("#imageUploadForm"), a.empty(), c = $(this).detach(), a.append(c), a.submit())
        } else alert("\u56fe\u7247\u4e0a\u4f20\u4e2d\uff0c\u8bf7\u7a0d\u540e\uff01")
    };
    this._validate = function () {
        var a = !0, c;
        for (c in e) {
            var b = e[c];
            if (b) {
                var d = b.find(".col1").find("input").validation("validate");
                b.find(".col3").find("input").validation("validate");
                var l = b.find(".col4").find("input").validation("validate");
                b = h.validateIndustry(b.find(".col2"));
                a = a && d && l && b
            }
        }
        return a
    };
    this._handleImageUpload = function (a) {
        f && (g = !0, a ? (a = a.split("||"), "error" == a[1] ? alert(a[0]) : "success" == a[1] ? (f.find("img").attr("src", a[0]), f.find('[data-role="temp-addr"]').val(a[3]), a = f.find(".upload-back"), a.prev().hide(), a.show()) : alert("\u56fe\u7247\u5df2\u635f\u574f\u6216\u8005\u56fe\u7247\u6587\u4ef6\u8fc7\u5927\uff0c\u5efa\u8bae\u6587\u4ef6\u5927\u5c0f\u4e0d\u8d85\u8fc72M\uff01")) :
            alert("\u4e0a\u4f20\u5931\u8d25\uff01"))
    };
    var h = function (a) {
        return {
            operate: function () {
                var a = $('<td class="col0">'), b = $("<i>");
                b.attr({"class": "remove"});
                a.append(b);
                return a
            }, industry: function () {
                var a = $('<td class="col2">'), b = this.generateName("categoryid");
                b = $('<input name="' + b + '" class="cate-input" type="hidden">');
                var e = this.generateId("categoryid");
                e = $('<div id="' + e + '" class="cate">');
                e.data("state", !1);
                var d = $('<p class="error">');
                d.text("\u8bf7\u9009\u62e9\u4ea7\u54c1\u6240\u5c5e\u884c\u4e1a");
                var f = $('<p class="ok">');
                a.append(b).append(e).append(d).append(f);
                return a
            }, upload: function () {
                var a = $('<td class="col7">'), b = this.generateName("uploadimg");
                b = $('<input type="hidden" data-role="temp-addr" name="' + b + '">');
                a.append(b);
                b = $("<form>");
                b.attr({
                    enctype: "multipart/form-data",
                    action: "/manage.php?op=upload&new=1&i=1&callback=uploadCallback",
                    method: "POST",
                    target: "imguploadframe"
                });
                var e = $('<div class="upload-pan">'), d = $("<a>");
                d.attr({href: "javascript:;"});
                d.text("\u4e0a\u4f20");
                var f = this.genInputFile();
                e.append(d).append(f);
                d = $('<div class="upload-back">');
                f = $("<img>");
                var h = $("<i>");
                h.attr({"class": "remove-img"});
                d.append(f).append(h);
                b.append(e).append(d);
                a.append(b);
                return a
            }, common: function (a, b, d, e, f) {
                var c = $('<td class="col' + b + '">'), h = this.generateName(e), g;
                "input" === a ? g = $('<input type="text">') : "textarea" === a && (g = $("<textarea>"));
                "undefined" !== typeof f && "" !== f && g.val(f);
                a = this.generateId(e);
                g.attr({id: a, name: h});
                c.append(g);
                if (d) {
                    if (1 == b) var k = "\u8bf7\u8f93\u5165\u91c7\u8d2d\u4ea7\u54c1";
                    else 3 == b ? k = "\u8bf7\u8f93\u5165\u91c7\u8d2d\u91cf" : 4 == b && (k = "\u8bf7\u8f93\u5165\u91c7\u8d2d\u5355\u4f4d \u4f8b\uff1a\u4ef6\uff0c\u4e2a\uff0c\u65a4");
                    g.validation("register", {method: "noblank", message: k});
                    g.on("blur", function () {
                        $(this).validation("validate")
                    });
                    g.on("focus", function () {
                        $(this).addClass("blue-border")
                    });
                    this.addTipsLayer(a, c)
                }
                return c
            }, generateId: function (a) {
                return a + "_" + d
            }, generateName: function (a) {
                return "product[" + d + "][" + a + "]"
            }, addTipsLayer: function (a, b) {
                var c = $('<p class="ok" id="' +
                    a + '_res">');
                a = $('<p class="error" id="' + a + '_info">');
                b.append(a).append(c)
            }, addBorderStyle: function (a) {
                a.on("focus", function () {
                    $(this).addClass("blue-border")
                }).on("blur", function () {
                    $(this).removeClass("blue-border")
                })
            }, genInputFile: function () {
                return $('<input class="upload-img" type="file" name="uploadImg">')
            }, validateIndustry: function (a) {
                var b = a.find(".ok"), c = a.find(".error");
                a = a.find(".cate");
                var d = a.data("state");
                d ? (c.hide(), b.show(), a.removeClass("red-border")) : (c.show(), b.hide(), a.addClass("red-border"));
                return d
            }
        }
    }(this)
});


