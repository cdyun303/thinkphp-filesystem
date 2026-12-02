<?php
/**
 * Driver
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/26 21:39
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem;

use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemException;
use think\File;

/**
 * Class Driver
 * @package think\filesystem
 * @mixin Filesystem
 */
abstract class Driver
{
    /** @var Filesystem */
    protected Filesystem $filesystem;

    /**
     * 配置参数
     * @var array
     */
    protected array $config = [];

    public function __construct(array $config)
    {
        $this->config = array_merge($this->config, $config);

        $adapter = $this->make();
        $this->filesystem = $this->createFilesystem($adapter);
    }

    /**
     * 创建文件系统适配器
     * @return FilesystemAdapter
     */
    abstract protected function make(): FilesystemAdapter;

    /**
     * 创建文件系统
     * @param FilesystemAdapter $adapter 文件系统适配器
     * @return Filesystem
     */
    protected function createFilesystem(FilesystemAdapter $adapter): Filesystem
    {
        $config = array_intersect_key($this->config, array_flip(['visibility', 'disable_asserts', 'url']));
        return new Filesystem($adapter, $config);
    }

    /**
     * 获取文件完整路径(不含前缀目录)
     * 删除等功能需要使用该方法
     * @param string $path 文件路径
     * @param bool $realpath 是否返回绝对路径
     * @return string
     */
    public function path(string $path, bool $realpath = false): string
    {
        return $path;
    }

    /**
     * 获取文件完整路径(含前缀目录)
     * @param string $path 文件路径
     * @return string
     */
    public function fullPath(string $path): string
    {
        return $path;
    }

    /**
     * 合并URL和路径
     * @param $url
     * @param $path
     * @return string
     */
    protected function concatPathToUrl($url, $path)
    {
        return rtrim($url, '/') . '/' . ltrim($path, '/');
    }

    /**
     * 删除URL路径前缀
     * @param string $url URL路径
     * @param string $path 路径
     * @return string
     */
    protected function deletePathWithUrl(string $url, string $path): string
    {
        if (str_starts_with($path, $url)) {
            $path = substr($path, strlen($url));
        }
        return $path;
    }

    /**
     * 获取文件URL
     * @param string $path 文件路径
     * @return string
     */
    public function url(string $path): string
    {
        throw new \RuntimeException('This driver does not support retrieving URLs.');
    }

    /**
     * 获取文件签名访问地址
     * @param string $path 文件路径
     * @return string
     */
    public function signUrl(string $path): string
    {
        throw new \RuntimeException('This driver does not support signing URLs.');
    }

    /**
     * 保存文件 - 自动文件名
     * @param string $path 路径
     * @param File $file 文件
     * @param null|string|\Closure $rule 文件名规则
     * @param array $options 参数
     * @return bool|string
     */
    public function putFile(string $path, File $file, $rule = null, array $options = [])
    {
        return $this->putFileAs($path, $file, $file->hashName($rule), $options);
    }

    /**
     * 指定文件名保存文件
     * @param string $path 路径
     * @param File $file 文件
     * @param string $name 文件名
     * @param array $options 参数
     * @return bool|string
     */
    public function putFileAs(string $path, File $file, string $name, array $options = [])
    {
        $stream = fopen($file->getRealPath(), 'r');
        $path = trim($path . '/' . $name, '/');

        $result = $this->put($path, $stream, $options);

        if (is_resource($stream)) {
            fclose($stream);
        }

        return $result ? $path : false;
    }

    /**
     * 保存文件
     * @param string $path 路径
     * @param $contents //内容流
     * @param array $options 参数
     * @return bool
     */
    protected function put(string $path, $contents, array $options = [])
    {
        try {
            $this->writeStream($path, $contents, $options);
        } catch (FilesystemException $e) {
            return false;
        }
        return true;
    }

    public function __call($method, $parameters)
    {
        return $this->filesystem->$method(...$parameters);
    }
}
