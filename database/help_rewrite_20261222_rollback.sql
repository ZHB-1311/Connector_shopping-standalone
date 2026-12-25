-- =====================================================================
-- sp_help 帮助中心内容重写 回滚脚本（2026-12-22）
-- 作用：恢复改写前全部 23 行（含 78/79 空占位）的旧值与时间，并删除本次新增的 6 个子分类。
-- 幂等：先按 pid+title 删除新增项，再按原 id upsert 旧行。
-- 备份文件：/www/wwwroot/backups/new.dzyjzj.com/database/help_rewrite_20261222_*.sql.gz
-- =====================================================================
SET NAMES utf8mb4;
START TRANSACTION;

-- 1) 删除本次新增的子分类
DELETE FROM `sp_help` WHERE `pid`=3 AND `title`='BOM配单指南';
DELETE FROM `sp_help` WHERE `pid`=3 AND `title`='供应求购指南';
DELETE FROM `sp_help` WHERE `pid`=4 AND `title`='余额充值与使用';
DELETE FROM `sp_help` WHERE `pid`=5 AND `title`='退换货与退款流程';
DELETE FROM `sp_help` WHERE `pid`=6 AND `title`='商家入驻指南';
DELETE FROM `sp_help` WHERE `pid`=6 AND `title`='平台服务保障';

-- 2) 逐行恢复原有 23 行（含 id=78/79）
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (3, 0, '购物指南', '', 0, 1, '2026-12-22 09:51:10.000000', '2026-12-22 09:51:10.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (4, 0, '支付配送', '', 0, 1, '2026-12-22 09:51:10.000000', '2026-12-22 09:51:10.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (5, 0, '售后服务', '', 0, 1, '2026-12-22 09:51:10.000000', '2026-12-22 09:51:10.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (6, 0, '关于我们', '', 0, 1, '2026-12-22 09:51:10.000000', '2026-12-22 09:51:10.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (60, 3, '购物流程', '<h4 class="help-cap1" style="padding: 0px; box-sizing: border-box; margin: 5px 0px; font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-weight: 500; line-height: 1.1; color: rgb(51, 51, 51); font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">购物流程</span></h4><p style="padding: 0px; box-sizing: border-box; margin: 3px 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1. 会员注册 \\ 登录</span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1) 会员注册：点击首页左上方的“注册”&nbsp;,进入会员注册页面。输入手机号码后，获取验证码，填写密码后即可完成注册会员步骤；</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">2） 会员登录：点击首页左上方“登录”，进入账户登录页面。可选择账号登录、免密码登录和微信登录。<br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></p><p style="padding: 0px; box-sizing: border-box; margin: 3px 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">2. 获取所需产品</span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1）通过搜索框搜索商品型号<br style="padding: 0px; box-sizing: border-box; margin: 0px;">在搜索框中输入产品型号或关键字段，可选择有库存和符合RoHS等条件，系统将根据搜索不同的搜索条件显示不同搜索结果。</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">2）通过商品目录分类中的属性选择商品<br style="padding: 0px; box-sizing: border-box; margin: 0px;">点击“商品目录”进入商品分类页面，选择所要的商品分类，在分类列表通过商品属性筛选商品，并选择商品。</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">3）通过BOM配单进行搜索型号</span></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">点击“BOM配单”进入BOM配单页，上传BOM清单，匹配商品，选择商品并加入购物车中。</span></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700; text-align: center;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700; text-align: center;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">3. 加入购物车</span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1）、用户获取搜索结果列表页后，可在对应的产品行中，输入购买数量，然后可选择 加入购物车 或 直接购买，对于没有价格的商品，可点击“客服询价”，和客服确认价格后，再行购买。</span></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;">2）、商品加入购物车后，可进入购物车查看商品，并“去结算”。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">4. 确认订单信息</span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">进入【提交订单】页：<br style="padding: 0px; box-sizing: border-box; margin: 0px;">1）填写正确的收货信息与配送方式，以便产品及时送到您手中；<br style="padding: 0px; box-sizing: border-box; margin: 0px;">2）填写发票信息，根据个人需求选择，默认选择无发票；<br style="padding: 0px; box-sizing: border-box; margin: 0px;">3）如有特殊要求，可填写在备注栏，您的专属客服会及时为您处理；</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">4）选择支付方式，可选择微信支付、支付宝支付、余额支付、线下转账和快捷转账等方式。<br style="padding: 0px; box-sizing: border-box; margin: 0px;">5）订单信息核对无误后，点击提交订单，部分商品需要审核，则进入后台审核，只能审核通过后，才可进行支付。<br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial; text-align: center;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></p><p style="padding: 0px; box-sizing: border-box; margin: 3px 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">5. 订单支付</span></strong></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1）请在下单后的24小时内，完成订单支付，否则系统会自动取消您的订单；<br style="padding: 0px; box-sizing: border-box; margin: 0px;">2）支付成功后，系统会发送一封订单确认的短信到您的手机，表示我司已收到您提交的订单。</span></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><br></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><strong style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">6. 发货</strong><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p><!--StartFragment--><!--EndFragment--></p><p style="padding: 0px 0px 0px 1em; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px; font-style: normal; font-variant-ligatures: normal; font-variant-caps: normal; font-weight: 400; letter-spacing: normal; orphans: 2; text-align: start; text-indent: 0px; text-transform: none; widows: 2; word-spacing: 0px; -webkit-text-stroke-width: 0px; white-space: normal; text-decoration-thickness: initial; text-decoration-style: initial; text-decoration-color: initial;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">1）订单支付后，进入仓库发货期，订单状态会变为待收货，收到货后，确认收货即可。</span></p>', 0, 1, '2025-09-09 14:17:47.000000', '2026-12-21 16:20:32.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (61, 3, '搜索商品', '<p class="ds-markdown-paragraph">电子元件之家平台拥有超过100万种库存产品，为帮助您快速定位所需元器件，我们提供以下查找方式：</p>
<p class="ds-markdown-paragraph"><strong>1. BOM智能配单</strong><br>若您需采购多种元器件，推荐使用&ldquo;智能BOM&rdquo;批量导入功能，可大幅提高配单效率。具体操作方式请参阅 [智能BOM功能介绍]。</p>
<p class="ds-markdown-paragraph"><strong>2. 全局搜索框查询</strong><br>位于页面顶部的搜索框支持快速检索：</p>
<ul>
<li>
<p class="ds-markdown-paragraph"><strong>关键信息搜索</strong>：输入封装、电压、类别等关键词（如&ldquo;0402 100V 贴片电容&rdquo;），以空格分隔，即可获取相关产品列表。</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>型号精确搜索</strong>：输入完整产品型号，系统将提示匹配结果。若仅有一项匹配，则直接进入详情页；若有多项，则跳转至搜索结果页。</p>
</li>
</ul>
<p class="ds-markdown-paragraph"><strong>3. 产品分类导航</strong><br>您也可通过分类结构逐级筛选产品：</p>
<ul>
<li>
<p class="ds-markdown-paragraph">将鼠标移至导航栏&ldquo;产品分类&rdquo;，在弹出的分类中选择进入相应产品列表页；</p>
</li>
<li>
<p class="ds-markdown-paragraph">或直接点击&ldquo;商品目录&rdquo;，进入分类页面后点击目标分类；</p>
</li>
<li>
<p class="ds-markdown-paragraph">在分类列表中，还可根据商品属性（如封装、容值等）进一步筛选。</p>
</li>
</ul>', 0, 1, '2025-09-10 15:24:38.000000', '2026-01-30 10:59:23.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (62, 3, '订单管理', '<p class="ds-markdown-paragraph">电子元件之家为您提供便捷的订单管理功能，主要包括&ldquo;我的订单&rdquo;、&ldquo;售后服务&rdquo;、&ldquo;我买过的&rdquo;和&ldquo;电子对账单&rdquo;等服务，帮助您全程跟进采购流程。</p>
<p class="ds-markdown-paragraph">具体功能如下：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph"><strong>我的订单</strong></p>
<ul>
<li>
<p class="ds-markdown-paragraph">查看并管理所有订单，随时掌握订单状态、物流详情与支付信息；</p>
</li>
<li>
<p class="ds-markdown-paragraph">订单审核后，可查看商品清单；</p>
</li>
<li>
<p class="ds-markdown-paragraph">订单支付后，可查看完整订单信息；</p>
</li>
<li>
<p class="ds-markdown-paragraph">订单发货后，可实时查看物流状态并下载发货清单；</p>
</li>
<li>
<p class="ds-markdown-paragraph">收货后，可操作&ldquo;确认收货&rdquo;并对商品进行评价；</p>
</li>
<li>
<p class="ds-markdown-paragraph">若需退换货，可选择对应商品提交退货退款申请；</p>
</li>
<li>
<p class="ds-markdown-paragraph">在订单详情中可查看发票信息、开票进度及发票寄送快递单号。</p>
</li>
</ul>
</li>
</ol>
<p class="ds-markdown-paragraph">需要进一步调整风格或补充其他功能说明，请随时告知。</p>', 0, 1, '2025-09-10 15:25:07.000000', '2026-01-30 11:00:58.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (63, 4, '支付方式', '<!--StartFragment--><p style="padding: 0px; box-sizing: border-box; margin: 10px 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-family: 微软雅黑, &quot;Microsoft YaHei&quot;;">商城支持微信支付、支付宝支付、余额支付、线下对公转账及快捷转账（企业类型的会员专属）的支付方式</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;">一、微信支付和支付宝支付的使用方法：</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">1、在提交订单页面，选择“微信支付”或“支付宝”支付方式，然后提交订单，此时跳转到“微信支付”或“支付宝”收款二维码，您只要用手机扫收款二维码，根据提示完成支付；</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">2、若该笔订单需要审核时，则订单进入审核状态，只有当订单审核通过后，才能支付，支付方式为：在“我的订单”列表中找到该订单，点击“在线支付”</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">3、在待支付页面，重新选择支付方式，如选择“微信支付”或“支付宝”支付，跳转到相应收款二维码，进行支付。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;">二、余额支付的使用方法：</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">1、选择“余额支付”需满足您的可用余额大于订单应付金额，若不足，则不能选择，您可选择先去充值；若充足，则可选择“余额支付”，然后提交订单；</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">2、提交订单后，若您还未设置“支付密码”，则需要先设置“支付密码”</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">3、提交订单后，若您已设置过“支付密码”，则需输入“支付密码”，然后立即支付</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">4、使用余额立即支付后，若该订单需要审核，则进入审核状态。若订单审核通过，则完成订单支付；若订单审核不通过，则系统会自动将所支付的金额退回到您的余额中。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;">三、对公转账的使用方法：</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">1、对公转账一般用于企业用户，采购人员先在唯样商城提交订单，再由财务人员将订单应付金额通过线下转账，转到唯样商城指定收款账户，完成订单支付。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">2、在提交订单页面，选择“对公转账”支付方式，然后提交订单，进入转账信息页面</p><p class="mt10" style="padding: 0px; box-sizing: border-box; margin: 10px 0px 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">3、订单提交后，请根据转账信息安排转账，其中应转金额为实际打款金额，两者需要一致才能自动支付，若需要多转或多笔订单合并支付。财务转账时，请务必使用指定的企业名称进行转账。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">4、若订单提交后，需要审核，则订单进入审核状态，等订单审核通过后， 您可安排线下转账，若您在审核之前已转账，并且审核未通过，则系统自动将已支付的金额转到您的余额中。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;">四、快捷转账的使用方法：</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">1、“快捷转账”仅限于企业类型的用户专属，若是个人类型，则无快捷转账。快捷转账的原理为：在注册时唯样商城会自动为企业类型的用户分配一个专属的平安银行子账户，当企业往该专属子账户转账时，系统自动将到账的金额充值到该企业的余额中，更快捷。<br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">2、企业用户在提交订单页面，选择“快捷转账”支付方式，提交订单，进入转账信息页面</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">3、在转账信息中，应转金额为您需要转入该专属账号的最低金额，您可多转，多转的金额将自动充值到您的余额中，其中请务必使用相应的企业名称进行转账，并且转到自己专属的子账户中。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">4、若订单提交后，需要审核，则订单进入审核状态，等订单审核通过后， 您可安排线下转账，若您在审核之前已转账，并且审核未通过，则系统自动将已支付的金额转到您的余额中。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><span style="padding: 0px; box-sizing: border-box; margin: 0px; font-weight: 700;">附：对公转账和快捷转账的区别</span></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">1、“对公转账”适用于企业和个人，就是把订单应付金额，通过线下转账到唯样商城指定收款账号，其中应付金额必须与转账金额数目一致。对公转账支持一笔打款分配给多笔订单或多个账号的多个订单。</p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;"><br style="padding: 0px; box-sizing: border-box; margin: 0px;"></p><p style="padding: 0px; box-sizing: border-box; margin: 0px; color: rgb(51, 51, 51); font-family: &quot;Helvetica Neue&quot;, Helvetica, &quot;PingFang SC&quot;, &quot;Hiragino Sans GB&quot;, &quot;Microsoft YaHei&quot;, 微软雅黑, Arial, sans-serif; font-size: 14px;">2、“快捷转账”适用于企业，就是往自己的平安专属子账户转账，到账后系统自动充值到您的余额中，若余额足够支付所关联的订单，则系统会自动支付订单。“快捷转账”只支持单个用户的订单。</p><!--EndFragment-->', 0, 1, '2025-09-10 15:25:40.000000', '2026-12-21 16:18:35.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (64, 4, '快递运输', '<p>快递运输</p>', 0, 1, '2025-09-10 15:26:19.000000', '2025-09-10 15:26:19.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (65, 5, '售后服务', '<p class="ds-markdown-paragraph">电子元件之家承诺，平台所售元器件均通过原厂或官方授权渠道采购，确保正品可溯。</p>
<p class="ds-markdown-paragraph">为确保您的权益，请在收货后及时验收。如发现数量不符、型号错误、产品质量等异常，请于收货之日起7个工作日内以书面形式反馈，逾期将无法受理。</p>
<p class="ds-markdown-paragraph"><strong>签收注意事项：</strong></p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph">若为&ldquo;送货上门、货到付款&rdquo;订单，签收前请务必检查外包装。如包装有明显破损，请拒收并立即联系客服。一旦签收，后续若发现内件损坏，追责将较为困难。</p>
</li>
<li>
<p class="ds-markdown-paragraph">快递送达后，建议当场拆包初步检查，确认商品有无明显变形、损坏。如有问题，请勿签收并联系客服处理。</p>
</li>
<li>
<p class="ds-markdown-paragraph">收到物料后请及时核对，如数量、型号不符或物料损坏，请在收货后7个工作日内反馈，逾期恕不受理。</p>
</li>
</ol>
<p class="ds-markdown-paragraph"><strong>特别说明：</strong></p>
<ul>
<li>
<p class="ds-markdown-paragraph">若订单使用了现金券，退货退款金额以实际支付金额为准。</p>
</li>
<li>
<p class="ds-markdown-paragraph">若订单包含赠品，则不支持部分退货。</p>
</li>
<li>
<p class="ds-markdown-paragraph">成套或捆绑销售的商品，需以整套或&ldquo;主商品+赠品&rdquo;组合为单位退回，不支持单独退货。</p>
</li>
</ul>', 0, 1, '2025-09-10 15:26:56.000000', '2026-01-30 10:52:43.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (66, 5, '服务投诉', '<p>电子元件之家，专营连接器一站式采购平台。我们保证所有商品均为正品，仓库常备现货，下单后极速响应，最快可实现4小时内发货。<br>我们始终欢迎广大客户监督，无论您是对网站功能、商品质量还是整体服务有任何意见、建议或投诉，我们都将全力聆听，并用心为您解决。<br>服务监督与投诉热线：18988791292</p>', 0, 1, '2025-09-10 15:27:26.000000', '2026-01-30 10:51:02.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (67, 6, '关于我们', '<p>深圳市华宇创精密电子有限公司是一家专业致力于连接器研发，生产，销售为一体的公司。专注于打印机，摄相机，液晶电视，机顶盒，手机电脑，新能源汽车，人工智能家居等产品所用连接器的研发与生产，主要产品有: SD/TF/SIM/CF/M2/MS/XD/DDR/NGFF/PCIE卡座和多合一卡座；HDMI/DISPLAYPORT/D-SUB高清插座；USB TYPE A/B/C 2.0/3.0/3.1系列插座；RJ11/45网络插座FPC/BTB/LVDS屏线连接器；SMA/RF/BNC同轴射频连接器。公司成立于1997年，工厂位于深圳公明镇。随着公司业务增加，为更好的服务客户。公司于2013年在湖北设工厂，公明工厂搬至宝安西乡。公司特别注重产品的质量，从原料的采购，产品的生产，检测，销售及售后服务等各个环节，不断地对世界连接器技术最新成果吸收、创新。在企业生产经营的各个环节严格管控，科学管理，最大限度地满足客户的需求。欢迎国内外业界朋友与我们紧密合作，实现双赢，共创辉煌！期待您密切的关注与长远的合作！</p>
<p><img style="max-width: 100%;" src="/storage/local/20260114/f607fc8341b849e8ee81a415041c7c6b.jpg"></p>
<p><img style="max-width: 100%;" src="/storage/local/20260114/47b6effee8d3cf51e200de8d48503dd5.jpg"></p>', 0, 1, '2025-09-10 15:27:51.000000', '2026-01-14 17:14:52.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (68, 6, '联系我们', '<h2>深圳市华宇创精密电子有限公司</h2>
<p>电话：0755-27575531&nbsp; &nbsp;<br>传真：0755-27576267<br>邮箱：twhoau@163.com<br>网站：www.szhoauc.com</p>
<p>朱先生：15889747121&nbsp; QQ291307850</p>
<p>公司地址：深圳市宝安区西乡街道水库路111号星宏科技园A栋</p>', 0, 1, '2025-09-10 15:28:25.000000', '2026-01-14 17:13:05.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (70, 6, '隐私政策', '<p class="ds-markdown-paragraph">欢迎使用电子元件之家！我们深知隐私对您的重要性，并致力于保护您的个人信息安全。本隐私政策旨在说明我们如何收集、使用、存储和保护您的个人信息，以及您享有的相关权利。</p>
<h2>一、信息收集</h2>
<p class="ds-markdown-paragraph">我们可能收集以下类型的个人信息：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph"><strong>注册信息</strong>：当您创建账户时，我们可能收集您的姓名、电子邮件地址、电话号码等。</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>交易信息</strong>：当您购买商品时，我们收集订单详情、支付信息和送货地址。</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>浏览信息</strong>：我们通过cookies和类似技术收集您与我们网站互动的信息，包括IP地址、浏览器类型、访问时间和页面浏览记录。</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>设备信息</strong>：我们可能收集设备型号、操作系统版本和唯一设备标识符。</p>
</li>
</ol>
<h2>二、信息使用</h2>
<p class="ds-markdown-paragraph">我们使用您的个人信息用于以下目的：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph">提供、维护和改进我们的服务</p>
</li>
<li>
<p class="ds-markdown-paragraph">处理交易和发送相关通知</p>
</li>
<li>
<p class="ds-markdown-paragraph">个性化您的体验并提供定制内容</p>
</li>
<li>
<p class="ds-markdown-paragraph">与您沟通产品更新、促销活动和服务公告</p>
</li>
<li>
<p class="ds-markdown-paragraph">确保网站安全和防止欺诈行为</p>
</li>
</ol>
<h2>三、信息共享与披露</h2>
<p class="ds-markdown-paragraph">我们仅在以下情况下共享您的信息：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph"><strong>服务提供商</strong>：与帮助我们运营网站、处理支付或提供客户服务的第三方分享必要信息</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>法律要求</strong>：响应法律程序、法院命令或政府请求时</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>商业转移</strong>：在公司合并、收购或资产出售情况下</p>
</li>
<li>
<p class="ds-markdown-paragraph"><strong>经您同意</strong>：在获得您明确同意的情况下与其他方分享信息</p>
</li>
</ol>
<h2>四、Cookies和类似技术</h2>
<p class="ds-markdown-paragraph">我们使用cookies和类似技术来：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph">记住您的偏好和登录状态</p>
</li>
<li>
<p class="ds-markdown-paragraph">分析网站流量和使用模式</p>
</li>
<li>
<p class="ds-markdown-paragraph">提供相关广告和内容</p>
</li>
<li>
<p class="ds-markdown-paragraph">提高网站安全性和功能</p>
</li>
</ol>
<p class="ds-markdown-paragraph">您可以通过浏览器设置管理cookies偏好，但禁用某些cookies可能会影响网站功能。</p>
<h2>五、数据安全</h2>
<p class="ds-markdown-paragraph">我们采取合理的安全措施保护您的个人信息，包括：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph">加密敏感数据的传输和存储</p>
</li>
<li>
<p class="ds-markdown-paragraph">定期审查我们的信息收集、存储和处理实践</p>
</li>
<li>
<p class="ds-markdown-paragraph">限制员工访问个人信息的权限</p>
</li>
</ol>
<h2>六、您的权利</h2>
<p class="ds-markdown-paragraph">您对您的个人信息享有以下权利：</p>
<ol start="1">
<li>
<p class="ds-markdown-paragraph">访问、更正或删除您的个人信息</p>
</li>
<li>
<p class="ds-markdown-paragraph">限制或反对我们处理您的个人信息</p>
</li>
<li>
<p class="ds-markdown-paragraph">数据可移植性权利</p>
</li>
<li>
<p class="ds-markdown-paragraph">撤回已同意的处理操作</p>
</li>
<li>
<p class="ds-markdown-paragraph">投诉向监管机构投诉的权利</p>
</li>
</ol>
<h2>七、儿童隐私</h2>
<p class="ds-markdown-paragraph">我们的服务不面向13岁以下儿童，我们不会故意收集儿童的个人信息。</p>
<h2>八、隐私政策变更</h2>
<p class="ds-markdown-paragraph">我们可能不时更新本隐私政策。变更将在网站上发布后生效，建议您定期查阅。</p>
<h2>九、联系我们</h2>
<p class="ds-markdown-paragraph">如果您对本隐私政策有任何疑问或需要行使您的权利，请通过以下方式联系我们：</p>
<p class="ds-markdown-paragraph">电子邮件：&nbsp;<a href="mailto:twhoau@163.com">twhoau@163.com</a><br>电话：13631516066<br>地址：深圳市宝安区西乡街道水库路111号星宏科技园A栋&nbsp;</p>
<p class="ds-markdown-paragraph"><strong>最后更新日期</strong>：2025年9月1日</p>', 0, 1, '2025-09-15 15:11:50.000000', '2025-09-15 15:11:50.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (71, 6, '免责声明', '<p>凡以任何方式登陆本网站或直接、间接使用本网站资料者，视为自愿接受本网站声明的约束。</p>
<p>&nbsp;</p>
<p><strong>关于本站</strong></p>
<p>&nbsp;</p>
<p>1. 从本网站跳到其他第三方网站，本网站对其合法性及安全性概不负责，亦不承担任何法律责任。用户须独自承担访问该等第三方网站产生的一切风险；</p>
<p>&nbsp;</p>
<p>2. 由于用户将个人密码告知他人或与他人共享注册帐户导致的任何个人资料泄露，本网站不负任何责任；</p>
<p>&nbsp;</p>
<p>3. 当行政机关或司法机关依照法定程序要求本网站披露个人资料时，我们将根据其合法要求或为公共安全之目的提供个人资料。在此情况下之任何披露，本网站均得免责。</p>
<p>&nbsp;</p>
<p><strong>运营相关</strong></p>
<p>&nbsp;</p>
<p>1. 若因本公司控制范围外的硬件故障或其它不可抗力而导致暂停服务，于暂停服务期间造成的一切不便与损失，本网站不负任何责任；</p>
<p>&nbsp;</p>
<p>2. 任何由于黑客攻击、计算机病毒侵入或发作、因政府管制而造成的暂时性关闭等影响网络正常经营的不可抗力因素造成的个人资料泄露、丢失、被盗用或被窜改等，本网站不承担责任。</p>
<p>&nbsp;</p>
<p><strong>法律责任</strong></p>
<p>&nbsp;</p>
<p>本声明未涉及的问题参见国家有关法律法规，当本声明与国家法律法规冲突时，以国家法律法规为准。</p>', 0, 1, '2025-09-17 16:10:21.000000', '2025-09-17 16:10:21.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (72, 6, '用户协议', '<h1>电子元件之家用户服务协议</h1>
<p class="ds-markdown-paragraph">欢迎您使用电子元件之家平台服务。本协议是您与电子元件之家运营方（以下简称"我们"）就使用平台服务所订立的相关权利义务规范。</p>
<h2>一、接受条款</h2>
<p class="ds-markdown-paragraph">1.1 开始使用我们的服务即表示您同意遵守本协议的全部内容。<br>1.2 我们可能会不时更新本协议，更新后的协议将在公示后生效。若您继续使用我们的服务，视为接受更新内容。</p>
<h2>二、账户管理</h2>
<p class="ds-markdown-paragraph">2.1 您需要提供真实、准确、完整的注册信息，并及时更新变动情况。<br>2.2 每个用户仅能注册一个主账户，禁止转让或出借账户。<br>2.3 您应妥善保管账户信息，并对账户下的所有行为承担责任。</p>
<h2>三、服务使用规范</h2>
<p class="ds-markdown-paragraph">3.1 您承诺在使用服务时：</p>
<ul>
<li>
<p class="ds-markdown-paragraph">遵守中华人民共和国相关法律法规</p>
</li>
<li>
<p class="ds-markdown-paragraph">不利用服务从事任何非法活动</p>
</li>
<li>
<p class="ds-markdown-paragraph">不干扰服务的正常运营</p>
</li>
<li>
<p class="ds-markdown-paragraph">不侵犯他人合法权益</p>
</li>
</ul>
<p class="ds-markdown-paragraph">3.2 您在下单时需仔细核对商品信息、数量、价格及收货信息等。</p>
<h2>四、个人信息保护</h2>
<p class="ds-markdown-paragraph">我们将严格按照《隐私政策》保护您的个人信息，仅在必要范围内收集、使用您的信息，并采取安全措施保障信息安全。</p>
<h2>五、知识产权</h2>
<p class="ds-markdown-paragraph">5.1 平台的所有内容，包括但不限于文字、图片、标识、软件等，均受知识产权法保护。<br>5.2 您在本平台发布的内容，授予我们非独占的使用权。</p>
<h2>六、责任限制</h2>
<p class="ds-markdown-paragraph">6.1 我们将尽力确保服务的稳定性和安全性，但不对不可抗力或第三方原因导致的服务中断承担责任。<br>6.2 如因您违反本协议造成损失的，您应承担相应赔偿责任。</p>
<h2>七、争议解决</h2>
<p class="ds-markdown-paragraph">因本协议产生的争议，双方应友好协商解决；协商不成的，任何一方均有权向我们所在地有管辖权的人民法院提起诉讼。</p>
<h2>八、联系方式</h2>
<p class="ds-markdown-paragraph">如您有任何疑问，请联系我们：<br>客服电话：13631516066<br>电子邮箱：&nbsp;<a href="mailto:twhoau@163.com">twhoau@163.com</a></p>
<p class="ds-markdown-paragraph">最后更新日期：2025年10月11日</p>', 0, 1, '2025-10-11 18:24:25.000000', '2025-10-11 18:24:25.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (73, 3, '我的收藏操作指引', '', 0, 1, '2026-12-22 09:58:36.000000', '2026-12-22 09:58:36.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (74, 4, '上门自提', '', 0, 1, '2026-12-22 09:59:49.000000', '2026-12-22 09:59:49.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (75, 4, '发票须知', '', 0, 1, '2026-12-22 10:00:12.000000', '2026-12-22 10:00:12.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (76, 5, '验货/售后', '', 0, 1, '2026-12-22 10:00:41.000000', '2026-12-22 10:00:41.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (77, 0, '特别说明', '', 0, 1, '2026-12-22 10:01:27.000000', '2026-12-22 10:01:27.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (78, 77, '用户协议', '', 0, 1, '2026-12-22 10:01:39.000000', '2026-12-22 10:01:39.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`) VALUES (79, 77, '免责声明', '', 0, 1, '2026-12-22 10:02:08.000000', '2026-12-22 10:02:08.000000')
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `title`=VALUES(`title`), `content`=VALUES(`content`), `sort`=VALUES(`sort`), `status`=VALUES(`status`), `create_time`=VALUES(`create_time`), `update_time`=VALUES(`update_time`);

COMMIT;

-- 复核：行数应为 23，一级分类 5 个（3,4,5,6,77），子项 3→4、4→4、5→3、6→5、77→2
SELECT COUNT(*) AS total_cnt FROM `sp_help`;
SELECT id, pid, title FROM `sp_help` ORDER BY id ASC;
