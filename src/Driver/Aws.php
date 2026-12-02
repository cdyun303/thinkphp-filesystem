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
    /**
     * 签名超时时间
     * @var int
     */
    protected int $timeout = 0;

    /**
     * 创建文件系统适配器
     * @return FilesystemAdapter
     */
    public function make(): FilesystemAdapter
    {
        // 验证配置参数
        $this->verifyConfig();
        
        $this->timeout = $this->config['timeout'] ? (int)$this->config['timeout'] : 60 * 5;
        
        $config = [
            'version' => $this->config['version'],
            'region' => $this->config['region'],
            'endpoint' => $this->config['endpoint'] ?? '',
            'credentials' => [
                'key' => $this->config['aki'],
                'secret' => $this->config['sak'],
            ],
            'bucket' => $this->config['bucket'],
            'domain' => $this->config['domain'],
            'prefix' => $this->config['prefix'] ?? '',
            'use_path_style_endpoint' => $this->config['ups_endpoint'] ?? true
        ];

        $this->config = $config;

        $handler = new GuzzleHandler();
        $options = array_merge($config, ['http_handler' => $handler]);
        $client = new S3Client($options);
        return new AwsS3V3Adapter($client, $options['bucket'], $options['prefix']);
    }

    /**
     * 验证配置参数
     */
    public function verifyConfig()
    {
        if (empty($this->config['aki'])) {
            throw new \InvalidArgumentException('缺少AccessKeyID配置参数：aki');
        }
        if (empty($this->config['sak'])) {
            throw new \InvalidArgumentException('缺少SecretAccessKey配置参数：sak');
        }
        if (empty($this->config['version'])) {
            throw new \InvalidArgumentException('缺少Version配置参数：version');
        }
        if (empty($this->config['region'])) {
            throw new \InvalidArgumentException('缺少Region配置参数：region');
        }
        if (empty($this->config['bucket'])) {
            throw new \InvalidArgumentException('缺少Bucket配置参数：bucket');
        }
        if (empty($this->config['domain'])) {
            throw new \InvalidArgumentException('缺少URL配置参数：domain');
        }
    }

    /**
     * 获取文件URL
     * @param string $path 文件路径
     * @return string
     */
    public function url(string $path): string
    {
        return $this->make()->publicUrl($path, new \League\Flysystem\Config($this->config));
    }

    /**
     * 获取文件签名URL
     * @param string $path 文件路径
     * @return string
     */
    public function signUrl(string $path): string
    {
        $currentTime = new \DateTimeImmutable();
        try {
            $expireTime = $currentTime->add(new \DateInterval('PT' . $this->timeout . 'S'));
        } catch (\Exception $e) {
            throw new \RuntimeException('签名URL过期时间计算错误：' . $e->getMessage());
        }

        return $this->make()->temporaryUrl($path, $expireTime, new \League\Flysystem\Config($this->config));
    }

    /**
     * 获取文件完整路径(不含前缀目录)
     * @param string $path 文件路径
     * @param bool $realpath 是否返回真实路径
     * @return string
     */
    public function path(string $path, bool $realpath = false): string
    {
        // 去除开头的URL路径
        if (
            !empty($this->config['domain']) &&
            str_starts_with($path, $this->config['domain'])
        ) {
            $path = substr($path, strlen($this->config['domain']));
        }

        // 去除开头的前缀路径
        $prefix = $this->config['prefix'] ? trim($this->config['prefix'], '/') : '';
        if (
            !empty($prefix) &&
            str_starts_with($path, '/' . $prefix)
        ) {
            $path = substr($path, strlen('/' . $prefix));
        }
        return $path;
    }

    /**
     * 获取文件完整路径(含存储桶名称目录)
     * @param string $path 文件路径
     * @return string
     */
    public function fullPath(string $path): string
    {
        $prefix = $this->config['prefix'] ? trim($this->config['prefix'], '/') : '';
        return empty($prefix) ? $this->path($path) : $prefix . '/' . $this->path($path);
    }
}