<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        'crontab' => 'app\\command\\Crontab',
        'orderTimer' => 'app\\command\\OrderTimer', // 订单超时关闭
        'autoReceive' => 'app\\command\\AutoReceive', // 自动收货
        'autoAppraise' => 'app\\command\\AutoAppraise', // 自动评价
        'autoSettlement' => 'app\\command\\AutoSettlement', // 佣金自动结算
        'chat' => 'app\\command\\Chat', // 客服socket.io服务
        'seckillActivity' => 'app\\command\\Seckill', // 秒杀开启关闭
        'sellerSettle' => 'app\\command\\SellerSettle', // 商户结算
    ],
];
