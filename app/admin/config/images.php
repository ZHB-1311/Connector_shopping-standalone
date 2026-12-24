<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------

return [
    // 可上传的默认图片后缀
    'ext' => 'jpg|png|bmp|jpeg|gif|JPG|PNG|BMP|JPEG|GIF',
    // 图片允许类型
    'acceptMime' => 'image/jpg,image/png,image/bmp,image/jpeg,image/gif',
    // 可上传的视频类型
    'video_ext' => 'mp4',
    // 「图片/附件」类字段（商品 2D图/3D图/SGS图/承认书/PDF 等）可上传的其它类型：
    // 图片 + PDF + CAD/3D 工程图 + 压缩包 + Office。附件上传接口按 ext ∪ files 放行
    // （比较不区分大小写）。切勿放开 .php/.phtml/.svg 等可执行/可注入类型。
    'files' => 'jpg|jpeg|png|gif|bmp|webp|pdf|dwg|dxf|igs|iges|stp|step|stl|obj|3mf|x_t|sldprt|sldasm|zip|rar|7z|doc|docx|xls|xlsx'
];