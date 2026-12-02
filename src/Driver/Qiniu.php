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

        $this->timeout = $this->config['timeout'] ?? 60 * 5;
        $ak = $this->config['access_key'];
        $sk = $this->config['secret_key'];
        $bucket = $this->config['bucket'];
        $domain = $this->config['domain'];
        return new QiniuAdapter($ak, $sk, $bucket, $domain);
    }


    /**
     * 验证配置参数
     */
    public function verifyConfig()
    {
        if (empty($this->config['access_key'])) {
            throw new \InvalidArgumentException('缺少AccessKey配置参数：access_key');
        }
        if (empty($this->config['secret_key'])) {
            throw new \InvalidArgumentException('缺少SecretKey配置参数：secret_key');
        }
        if (empty($this->config['domain'])) {
            throw new \InvalidArgumentException('缺少Domain配置参数：domain');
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

        return $path;
    }

    /**
     * 获取文件完整路径(含存储桶名称目录)
     * @param string $path 文件路径
     * @return string
     */
    public function fullPath(string $path): string
    {
        return trim($this->path($path), '/');
    }
}