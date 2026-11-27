<?php
/**
 * Aws
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/27 00:43
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Aws\Handler\Guzzle\GuzzleHandler;
use Aws\S3\S3Client;
use Cdyun\ThinkphpFilesystem\Driver;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\FilesystemAdapter;

class Aws extends Driver
{
    public function make(): FilesystemAdapter
    {
        $handler = new GuzzleHandler();
        $options = array_merge($this->config, ['http_handler' => $handler]);
        $client = new S3Client($options);
        return new AwsS3V3Adapter($client, $options['bucket_name'], '');
    }
}