<?php
/**
 * Qiniu
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/27 00:42
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use League\Flysystem\FilesystemAdapter;
use Overtrue\Flysystem\Qiniu\QiniuAdapter;

class Qiniu extends Driver
{
    public function make(): FilesystemAdapter
    {
        $options = $this->config;
        return new QiniuAdapter($options['accessKey'], $options['secretKey'], $options['bucket'], $options['domain']);
    }
}