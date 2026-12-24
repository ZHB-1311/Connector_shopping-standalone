<?php


namespace app\common\service;
use app\common\model\user\UserMessage;
use app\common\model\system\Temp;


class TempService
{

    public function getHtml($type){
               $temp = new Temp();
     return    $temp->findOne([  'type' => $type ], '*')['data'];

    }
    /**
     * 替换模板中的动态参数
     * @param string $content 模板内容
     * @param array $params 参数数组
     * @return string
     */
    public static function replaceTemplateParams(string $content, array $params): string
    {
        // 基础系统参数
        $systemParams = [
            '{current_date}' => date('Y-m-d'),
            '{current_time}' => date('H:i:s'),
            '{site_name}' => config('site.name'),
            '{site_url}' => config('site.url')
        ];

        // 合并系统参数和传入参数
        $allParams = array_merge( $systemParams , self::prepareParams($params)  );

        // 执行替换
        return str_replace(array_keys($allParams), array_values($allParams), $content);
    }

    /**
     * 处理参数格式，将数组键转换为模板格式
     * @param array $params
     * @return array
     */
    protected static function prepareParams(array $params): array
    {
        $prepared = [];
        foreach ($params as $key => $value) {
            $prepared['{'.$key.'}'] = $value;
        }
        return $prepared;
    }

    /**
     * 发送站内信
     * @param int $userId 用户ID
     * @param string $template 模板内容(HTML)
     * @param array $params 模板参数
     * @param string $title 消息标题(可选)
     * @return bool
     */
    public static function sendMessage(int $userId, string $template, array $params, string $title = '',): bool
    {
        try {
            // 替换内容中的参数
            $content = self::replaceTemplateParams($template, $params);

            // 如果有单独标题模板，则处理标题
            if ($title) {
                $title = self::replaceTemplateParams($title, $params);
            } else {
                // 默认从内容中提取前50字作为标题
                $title = mb_substr(strip_tags($content), 0, 50);

            }

            // 保存消息到数据库
            $message = new UserMessage();
            $message->save([
                'user_id' => $userId,
                'title' => $title,
                'content' => $content,
                'params' => json_encode($params, JSON_UNESCAPED_UNICODE),

            ]);

            return true;
        } catch (\Exception $e) {


            // 记录错误日志
            \think\facade\Log::error('发送站内信失败: '.$e->getMessage());
            return false;
        }
    }
}