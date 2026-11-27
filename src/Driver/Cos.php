<?php
/**
 * Cos
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/26 21:55
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use League\Flysystem\FilesystemAdapter;
use Overtrue\Flysystem\Cos\CosAdapter;

class Cos extends Driver
{
    public function make(): FilesystemAdapter
    {
        return new CosAdapter($this->config);
    }
}