<?php
/**
 * Oss
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/27 00:42
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use Iidestiny\Flysystem\Oss\OssAdapter;
use League\Flysystem\FilesystemAdapter;

/**
 * Oss驱动
 */
class Oss extends Driver
{
    /**
     * CDN域名
     * @var string|null
     */
    protected ?string $cdn = null;

    /**
     * 签名超时时间
     * @var int|string
     */
    protected int|string $timeout = 0;

    /**
     * 创建文件系统适配器
     * @return FilesystemAdapter
     */
    public function make(): FilesystemAdapter
    {
        // 验证配置参数
        $this->verifyConfig();

        $this->cdn = $this->config['domain'] ?? null;
        $this->timeout = $this->config['timeout'] ?? 60 * 5;
        $aki = $this->config['aki'];
        $aks = $this->config['aks'];
        $endpoint = $this->config['endpoint'];
        $bucket = $this->config['bucket'];
        $isCName = $this->config['isCName'] ?? false;
        $prefix = $this->config['prefix'] ?? '';

        $adapter = new OssAdapter($aki, $aks, $endpoint, $bucket, $isCName, $prefix);
        $adapter->setCdnUrl($this->cdn);
        return $adapter;
    }

    /**
     * 验证配置参数
     */
    public function verifyConfig()
    {
        if (empty($this->config['aki'])) {
            throw new \InvalidArgumentException('缺少AccessKeyId配置参数：aki');
        }
        if (empty($this->config['aks'])) {
            throw new \InvalidArgumentException('缺少AccessKeySecret配置参数：aks');
        }
        if (empty($this->config['endpoint'])) {
            throw new \InvalidArgumentException('缺少Endpoint配置参数：endpoint');
        }
        if (empty($this->config['bucket'])) {
            throw new \InvalidArgumentException('缺少Bucket配置参数：bucket');
        }
    }

    /**
     * 获取文件URL
     * @param string $path 文件路径
     * @return string
     */
    public function url(string $path): string
    {
        return $this->make()->getUrl($path);
    }

    /**
     * 获取文件签名URL
     * @param string $path 文件路径
     * @return string
     */
    public function signUrl(string $path): string
    {
        return $this->make()->getTemporaryUrl($path, $this->timeout);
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