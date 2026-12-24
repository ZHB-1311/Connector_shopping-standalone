<?php
// +----------------------------------------------------------------------
// | 装修块统一模型：对应 sp_decoration 表，用 position 区分四块展示位
// | （1热门店铺/2热门推荐/3品牌专区/4首页轮播）。不做全局作用域，
// | 因为筛选靠 position 显式传入，避免和 WebsiteSlider 的 blockType 作用域混淆。
// +----------------------------------------------------------------------
namespace app\common\model\system;

use app\common\model\BaseModel;

class Decoration extends BaseModel
{
    protected $name = 'decoration';
}
