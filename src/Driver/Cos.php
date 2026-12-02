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

        $options = [
            'app_id' => $this->config['app_id'],
            'secret_id' => $this->config['secret_id'],
            'secret_key' => $this->config['secret_key'],
            'region' => $this->config['region'],
            'bucket' => $this->config['bucket'],
            'cdn' => $this->config['domain'],
            'prefix' => $this->config['prefix'] ?? '',

            // 可选，如果 bucket 为私有访问请打开此项
            'signed_url' => $this->config['signed_url'] ?? false,
            // 可选，是否使用 https，默认 false
            'use_https' => $this->config['use_https'] ?? false,
        ];

        return new CosAdapter($options);
    }

    /**
     * 验证配置参数
     */
    public function verifyConfig()
    {
        if (empty($this->config['app_id'])) {
            throw new \InvalidArgumentException('缺少AppID配置参数：app_id');
        }
        if (empty($this->config['secret_id'])) {
            throw new \InvalidArgumentException('缺少SecretID配置参数：secret_id');
        }
        if (empty($this->config['secret_key'])) {
            throw new \InvalidArgumentException('缺少SecretKey配置参数：secret_key');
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