<?php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\admin\service\SwooleServer;

class Swoole extends Command
{
    protected function configure()
    {
        $this->setName('swoole')
             ->setDescription('Start Swoole HTTP/WebSocket Server8');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('Starting Swoole server6...');
        
        $server = new SwooleServer([
            'host' => '0.0.0.0',
            'port' => 9501,
            'options' => [
                'daemonize' => false,
                'log_file' => runtime_path('swoole.log'),
            ]
        ]);
        
        $server->start();
    }
}