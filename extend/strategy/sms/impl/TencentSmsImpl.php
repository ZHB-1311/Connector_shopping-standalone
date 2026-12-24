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
namespace strategy\sms\impl;

use TencentCloud\Common\Credential;
use TencentCloud\Common\Profile\ClientProfile;
use TencentCloud\Common\Profile\HttpProfile;
use TencentCloud\Sms\V20210111\SmsClient;
use TencentCloud\Sms\V20210111\Models\SendSmsRequest;
use strategy\sms\SmsInterface;
use think\facade\Log;

class TencentSmsImpl implements SmsInterface
{
    /**
     * 创建腾讯云 SMS 客户端
     * @param string $secretId 腾讯云 SecretId
     * @param string $secretKey 腾讯云 SecretKey
     * @param string $region 地域，默认为 ap-guangzhou
     * @return SmsClient
     */
    protected function createClient($secretId, $secretKey, $region = 'ap-guangzhou')
    {

        $cred = new Credential($secretId, $secretKey);

        $httpProfile = new HttpProfile();
        $httpProfile->setEndpoint("sms.tencentcloudapi.com");

        $clientProfile = new ClientProfile();
        $clientProfile->setHttpProfile($httpProfile);

        return new SmsClient($cred, $region, $clientProfile);
    }

    /**
     * 发送短信
     * @param array $param 发送参数
     * @return array
     */
    public function send($param)
    {
        

        try {

            // 创建客户端
            $client = $this->createClient(
                $param["secretId"],
                $param["secretKey"],
                $param["region"] ?? 'ap-guangzhou'
            );


            // 格式化手机号
            $phoneNumbers = $this->formatPhoneNumbers($param['phone']);

if(isset($param['code'])){
    
            // 构建模板参数
            $templateParams = $this->buildTemplateParams($param['code']);
            
}else{
     $templateParams =[];
}
      
     
            
          

            // 创建发送请求
            $sendSmsRequest = new SendSmsRequest();
            $requestParams = [
                "PhoneNumberSet" => $phoneNumbers,
                "SmsSdkAppId" => $param['smsSdkAppId'],
                "SignName" => $param['signName'],
                "TemplateId" =>  $param['templateCode'],
                "TemplateParamSet" => $templateParams
                                   
            ];
            
   
   

            $sendSmsRequest->fromJsonString(json_encode($requestParams));


            // 发送短信
            $response = $client->SendSms($sendSmsRequest);
            
            
            $result = json_decode($response->toJsonString(), true);
            
            
 
            // 检查发送结果
            if (isset($result['SendStatusSet'][0]['Code']) &&
                $result['SendStatusSet'][0]['Code'] == 'Ok') {
                return dataReturn(0, '发送成功');
            } else {
                $errorMsg = $result['SendStatusSet'][0]['Message'] ?? '发送失败';
                Log::error("腾讯云短信发送失败：" . $errorMsg);
                return dataReturn(-1, $errorMsg);
            }

        } catch (\Exception $error) {
            Log::error("发送腾讯云短信失败：" . $error->getMessage());
            return dataReturn(-1, '发送失败：' . $error->getMessage());
        }
    }

    /**
     * 格式化手机号码（支持多个手机号）
     * @param string|array $phones 手机号码
     * @return array
     */
    protected function formatPhoneNumbers($phones)
    {
        // 如果是字符串，转为数组
        if (is_string($phones)) {
            $phones = explode(',', $phones);
        }

        $formattedNumbers = [];
        foreach ($phones as $phone) {
            // 清理空格和特殊字符
            $phone = preg_replace('/\D/', '', trim($phone));

            // 如果是中国大陆手机号且没有+86，添加+86
            if (preg_match('/^1[3-9]\d{9}$/', $phone)) {
                $formattedNumbers[] = '+86' . $phone;
            } else {
                // 其他情况，默认添加+
                $formattedNumbers[] = '+' . ltrim($phone, '+');
            }
        }

        return $formattedNumbers;
    }

    /**
     * 构建模板参数
     * @param string|array $code 模板参数
     * @return array
     */
    protected function buildTemplateParams($code)
    {
        if (is_string($code)) {
            // 尝试解析 JSON 字符串
            if (strpos($code, '{') === 0 || strpos($code, '[') === 0) {
                $decoded = json_decode($code, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $this->formatTemplateParams($decoded);
                }
            }
            // 尝试解析逗号分隔的参数
            if (strpos($code, ',') !== false) {
                $params = explode(',', $code);
                return $this->formatTemplateParams($params);
            }
            // 单个参数
            return [$code];
        }

        // 已经是数组
        return $this->formatTemplateParams($code);
    }

    /**
     * 格式化模板参数
     * @param array $params 参数数组
     * @return array
     */
    protected function formatTemplateParams($params)
    {
        if (!is_array($params)) {
            return [];
        }

        $formatted = [];
        foreach ($params as $param) {
            $formatted[] = strval($param);
        }

        return $formatted;
    }
}