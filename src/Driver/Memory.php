<?php
/**
 * Memory
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/27 00:41
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;

class Memory extends Driver
{
    public function make(): FilesystemAdapter
    {
        return new InMemoryFilesystemAdapter();
    }
}