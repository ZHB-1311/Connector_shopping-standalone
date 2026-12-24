<?php
declare (strict_types = 1);

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;

class ExportTask extends Command
{
 
    
     protected function configure()
    {
        $this->setName('export:task');
    }

    protected function execute(Input $input, Output $output)
    {
        $taskId = $this->input->getArgument('task_id');
        $goodsIds = explode(',', $this->input->getArgument('goods_ids'));
        
        $service = new \app\admin\service\ExportService();
        $service->executeTask($taskId, $goodsIds);
    }
}
