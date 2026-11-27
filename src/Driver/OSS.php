<?php
/**
 * OSS
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/27 00:42
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use Iidestiny\Flysystem\Oss\OssAdapter;
use League\Flysystem\FilesystemAdapter;

class OSS extends Driver
{
    public function make(): FilesystemAdapter
    {
        $options = $this->config;
        return new OssAdapter($options['accessId'], $options['accessSecret'], $options['endpoint'], $options['bucket'], $options['isCName'], $options['prefix']);
    }
}