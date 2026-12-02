<?php
/**
 * Local
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/26 21:57
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem\Driver;

use Cdyun\ThinkphpFilesystem\Driver;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\PathNormalizer;
use League\Flysystem\PathPrefixer;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use League\Flysystem\WhitespacePathNormalizer;

class Local extends Driver
{
    /**
     * 配置参数
     * @var array
     */
    protected array $config = [
        'root' => '',
    ];

    /**
     * @var PathPrefixer
     */
    protected ?PathPrefixer $prefixer = null;

    /**
     * @var PathNormalizer
     */
    protected ?PathNormalizer $normalizer = null;

    /**
     * 创建文件系统适配器
     * @return FilesystemAdapter
     */
    public function make(): FilesystemAdapter
    {
        // 验证配置参数
        $this->verifyConfig();

        // 合并存储桶名称到磁盘存储路径中
        $this->config['root'] = $this->config['root'] . '/' . trim($this->config['bucket'], '/');
        // 合并存储桶名称到存储访问URL中
        $this->config['domain'] = trim($this->config['domain'], '/') . '/' . trim($this->config['bucket'], '/');

//        if (!is_dir($this->config['root'])) {
//            throw new \RuntimeException('路径不存在：' . $this->config['root']);
//        }
//        if (!is_writable($this->config['root'])) {
//            throw new \RuntimeException('文件不可写：' . $this->config['root']);
//        }

        $visibility = PortableVisibilityConverter::fromArray(
            $this->config['permissions'] ?? [],
            $this->config['visibility'] ?? Visibility::PRIVATE
        );

        $links = ($this->config['links'] ?? null) === 'skip'
            ? LocalFilesystemAdapter::SKIP_LINKS
            : LocalFilesystemAdapter::DISALLOW_LINKS;

        return new LocalFilesystemAdapter(
            $this->config['root'],
            $visibility,
            $this->config['lock'] ?? LOCK_EX,
            $links
        );
    }

    /**
     * 验证配置参数
     */
    public function verifyConfig()
    {
        if (empty($this->config['root'])) {
            throw new \InvalidArgumentException('缺少磁盘存储路径配置参数：root');
        }
        if (empty($this->config['domain'])) {
            throw new \InvalidArgumentException('缺少存储访问Domain配置参数：domain');
        }
        if (empty($this->config['bucket'])) {
            throw new \InvalidArgumentException('缺少存储桶名称配置参数：bucket');
        }
        if (empty($this->config['visibility'])) {
            throw new \InvalidArgumentException('缺少文件或目录的默认可见性配置参数：visibility');
        }
    }

    protected function prefixer()
    {
        if (!$this->prefixer) {
            $this->prefixer = new PathPrefixer($this->config['root'], DIRECTORY_SEPARATOR);
        }
        return $this->prefixer;
    }

    protected function normalizer()
    {
        if (!$this->normalizer) {
            $this->normalizer = new WhitespacePathNormalizer();
        }
        return $this->normalizer;
    }

    /**
     * 获取文件访问地址
     * @param string $path 文件路径
     * @return string
     */
    public function url(string $path): string
    {
        $path = $this->normalizer()->normalizePath($path);

        if (isset($this->config['domain'])) {
            return $this->concatPathToUrl($this->config['domain'], $path);
        }
        return parent::url($path);
    }


    /**
     * 获取文件签名访问地址
     * @param string $path 文件路径
     * @return string
     */
    public function signUrl(string $path): string
    {
        return $this->url($path);
    }

    /**
     * 获取文件路径(不含存储桶名称目录)
     * @param string $path 文件路径
     * @param bool $realpath 是否返回绝对路径
     * @return string
     */
    public function path(string $path, bool $realpath = false): string
    {
        // 获取存储外部URL路径
        $url = $this->config['domain'];
        // 去除开头的URL路径
        if (str_starts_with($path, $url)) {
            $path = substr($path, strlen($url));
        }

        // 去除开头的存储桶名称路径
        $bucketUrl = '/' . $this->config['bucket'];
        if ($url !== $bucketUrl && str_starts_with($path, $bucketUrl)) {
            $path = substr($path, strlen($bucketUrl));
        }
        return $realpath ? $this->prefixer()->prefixPath($path) : $path;
    }

    /**
     * 获取文件完整路径(含存储桶名称目录)
     * @param string $path 文件路径
     * @return string
     */
    public function fullPath(string $path): string
    {
        return trim($this->config['bucket'], '/') . '/' . $this->path($path);
    }

}