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
namespace app\command;

use addons\chat\service\ChatServer;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;
use Workerman\Worker;

class Chat extends Command
{
    protected function configure()
    {
        $this->setName('socketio server')
            ->addArgument('action', Argument::OPTIONAL, "start|stop|restart|reload|status|connections", 'start')
            ->addOption('host', 'H', Option::VALUE_OPTIONAL, 'the host of workerman service.', null)
            ->addOption('port', 'p', Option::VALUE_OPTIONAL, 'the port of workerman service.', null)
            ->addOption('daemon', 'd', Option::VALUE_NONE, 'Run the workerman service in daemon mode.')
            ->setDescription('socketio服务器');
    }

    protected function execute(Input $input, Output $output)
    {
        Worker::$pidFile = app()->getRootPath() . 'MyChat.pid';
        $action = $input->getArgument('action');

        if (DIRECTORY_SEPARATOR !== '\\') {
            if (!in_array($action, ['start', 'stop', 'reload', 'restart', 'status', 'connections'])) {
                $output->writeln("<error>Invalid argument action:{$action}, Expected start|stop|restart|reload|status|connections .</error>");
                exit;
            }

            global $argv;
            array_shift($argv);
            array_shift($argv);
            array_shift($argv);
            array_unshift($argv, 'think', $action);
        }

        $logo =<<<EOL
   _____                  _     _____ _                 
  / ____|                | |   / ____| |                
 | (___  _ __   __ _ _ __| | _| (___ | |__   ___  _ __  
  \___ \| '_ \ / _` | '__| |/ /\___ \| '_ \ / _ \| '_ \ 
  ____) | |_) | (_| | |  |   < ____) | | | | (_) | |_) |
 |_____/| .__/ \__,_|_|  |_|\_\_____/|_| |_|\___/| .__/ 
        | |                                      | |    
        |_|                                      |_|
EOL;

        $output->writeln($logo . PHP_EOL);

        ChatServer::start();
    }
}