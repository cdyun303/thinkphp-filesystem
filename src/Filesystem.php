<?php
/**
 * Filesystem
 * @author cdyun(121625706@qq.com)
 * @date 2026/11/26 21:06
 */

declare (strict_types=1);

namespace Cdyun\ThinkphpFilesystem;

use Cdyun\ThinkphpFilesystem\Driver\Aws;
use Cdyun\ThinkphpFilesystem\Driver\Local;
use Cdyun\ThinkphpFilesystem\Driver\Oss;
use Cdyun\ThinkphpFilesystem\Driver\Cos;
use Cdyun\ThinkphpFilesystem\Driver\Qiniu;
use League\Flysystem\FilesystemException;
use think\File;

/**
 * 文件系统
 * @mixin Driver
 * @mixin Local
 * @mixin Oss
 * @mixin Qiniu
 * @mixin Cos
 * @mixin Aws
 * */
class Filesystem
{
    /**
     * 文件信息
     */
    protected $fileInfo;
    /**
     * 配置
     * @var array
     */
    protected array $config = [];

    /**
     * 存储驱动
     * @var string
     */
    protected string $store = '';

    /**
     * 允许的文件大小
     * @var int
     */
    protected int $fileSize = 0;
    /**
     * 允许的图片大小
     * @var int
     */
    protected int $imgSize = 0;

    /**
     * 允许的文件扩展名
     * @var array|string
     */
    protected array|string $fileExt = [];
    /**
     * 允许的图片扩展名
     * @var array|string
     */
    protected array|string $imgExt = [];

    /**
     * 存储路径
     * @var string
     */
    protected string $path = 'file';

    /**
     * 保存名称
     * @var string
     */
    protected string $fileName = '';

    /**
     * 构造方法
     * @param string|null $store - 存储驱动
     * @param array|null $storeConfig - 对应的存储驱动配置
     * @access public
     */
    public function __construct(?string $store = null, ?array $storeConfig = null)
    {
        $this->fileInfo = new \stdClass();

        $this->store = $store ?? $this->getConfig('default', 'store');
        $this->config = $storeConfig ?? $this->getConfig('stores.' . $this->store, []);
        $this->fileSize = $this->getConfig('fileSize', 1024 * 200);
        $this->imgSize = $this->getConfig('imgSize', 1024 * 3);
        $this->path = $this->getConfig('path', 'file');
        $this->fileExt = $this->getConfig('fileExt', []);
        $this->imgExt = $this->getConfig('imgExt', []);
    }

    /**
     * 获取配置config
     * @param string|null $name - 名称
     * @param $default - 默认值
     * @return mixed
     */
    public function getConfig(?string $name = null, $default = null)
    {
        if (!is_null($name)) {
            return config('cdyun.filesystem.' . $name, $default);
        }
        return config('cdyun.filesystem');
    }

    /**
     * 存储路径
     * @param string $name
     * @return $this
     */
    public function to(string $name)
    {
        $this->path = $name;
        return $this;
    }

    /**
     * 允许的文件扩展名
     * @param array|string $ext
     * @return $this
     */
    public function fileExt(array|string $ext)
    {
        $this->fileExt = $ext;
        return $this;
    }

    /**
     * 允许的图片扩展名
     * @param array|string $ext
     * @return $this
     */
    public function imgExt(array|string $ext)
    {
        $this->imgExt = $ext;
        return $this;
    }

    /**
     * 允许的文件大小
     * @param int|string $size
     * @return $this
     */
    public function fileSize(int|string $size)
    {
        $this->fileSize = intval($size);
        return $this;
    }

    /**
     * 允许的图片大小
     * @param int|string $size
     * @return $this
     */
    public function imgSize(int|string $size)
    {
        $this->imgSize = intval($size);
        return $this;
    }

    /**
     * 存储驱动
     * @param string $name
     * @return $this
     */
    public function store(string $name)
    {
        $this->store = $name;
        return $this;
    }

    /**
     * 获取存储驱动
     * @return string
     */
    public function getStore()
    {
        return $this->store;
    }

    /**
     * 自定义上传文件名
     * @param string $fileName
     * @return $this
     * @author cdyun(121625706@qq.com)
     */
    public function name(string $fileName)
    {
        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $fileExt = is_array($this->fileExt) ? $this->fileExt : explode(',', $this->fileExt);
        if (!in_array($ext, $fileExt)) {
            throw new \RuntimeException('自定义文件名类型[.' . $ext . ']属于不允许上传的文件类型');
        }
        $this->fileName = $fileName;
        return $this;
    }

    /**
     * 预处理文件
     * @param File $file
     * @return array
     * @author cdyun(121625706@qq.com)
     */
    protected function prepareFiles(File $file): array
    {
        $ext = $file->extension();
        $mine = $file->getMime();
        $size = $file->getSize();
        $pathName = $file->getPathname();
        return [
            'file' => $file,
            'ext' => $ext,
            'mine' => $mine,
            'size' => $size,
            'pathName' => $pathName,
        ];
    }

    /**
     * 文件验证
     * @param array $fileInfo 文件信息数组
     */
    protected function verifyFile(array $fileInfo)
    {
        $fileExt = is_array($this->fileExt) ? $this->fileExt : explode(',', $this->fileExt);
        $imgExt = is_array($this->imgExt) ? $this->imgExt : explode(',', $this->imgExt);
        //验证类型
        if (!in_array($fileInfo['ext'], $fileExt)) {
            throw new \RuntimeException('允许的上传文件类型没有' . $fileInfo['ext']);
        }
        //验证大小
        if ($fileInfo['size'] > $this->fileSize * 1024) {
            throw new \RuntimeException('上传文件不能超过' . $this->fileSize . 'kb');
        }

        //判断是否图片,是图片验证图片大小
        if (in_array($fileInfo['ext'], $imgExt)) {
            if ($fileInfo['size'] > $this->imgSize * 1024) {
                throw new \RuntimeException('图片大小不超过' . $this->imgSize . 'kb');
            }
        }
    }

    /**
     * 文件哈希
     * @param string $path 文件路径
     * @param string $algorithm 算法
     * @return false|string
     */
    public function hash(string $path, string $algorithm = 'md5')
    {
        return hash_file($algorithm, $path);
    }

    /**
     * 上传文件
     * @param File $file 文件对象
     * @param bool $isUnique 是否唯一
     */
    public function moveFile(File $file, bool $isUnique = false)
    {
        // 自定义文件名，强制唯一
        if ($this->fileName) {
            $isUnique = true;
        }

        $fileInfo = $this->prepareFiles($file);
        //验证上传文件
        $this->verifyFile($fileInfo);

        $storageKey = $this->hash($fileInfo['pathName']);
        $extName = strtolower($fileInfo['ext']);
        if (!$isUnique) {
            $this->fileName = $this->hash($fileInfo['pathName']) . '_' . uniqid() . '.' . $extName;
        } else {
            if (!$this->fileName) {
                $this->fileName = trim($this->path . '/' . $storageKey . '.' . $extName, '/');
            }
            try {
                if ($this->fileExists($this->fileName)) {
                    $this->delete($this->fileName);
                }
            } catch (FilesystemException $e) {
                throw new \RuntimeException($e->getMessage());
            }
        }
        $fileName = $this->putFileAs($this->path, $file, $this->fileName);
        if (!$fileName) {
            throw new \RuntimeException('上传失败：' . $this->getLastError());
        }

        $this->fileInfo->realName = $file->getOriginalName();
        $this->fileInfo->fileName = $this->fileName;
        $this->fileInfo->pathName = $this->fullPath($fileName);
        $this->fileInfo->url = $this->url($fileName);
        $this->fileInfo->signUrl = $this->signUrl($fileName);
        return $this->fileInfo;
    }

    /**
     * 删除文件
     * @param string $path 文件路径
     */
    public function deleteFile(string $path)
    {
        $path = $this->path($path);
        $this->delete($path);
    }

    /**
     * 验证配置参数
     */
    protected function verifyConfigByStore()
    {
        $aws = ['aki', 'sak', 'version', 'region', 'bucket', 'domain'];
        $cos = ['app_id', 'secret_id', 'secret_key', 'region', 'bucket', 'domain'];
        $local = ['root', 'domain', 'bucket'];
        $oss = ['aki', 'aks', 'endpoint', 'bucket', 'domain'];
        $qiniu = ['access_key', 'secret_key', 'bucket', 'domain'];

        $keys = array_keys($this->config);
        switch ($this->store) {
            case 'aws':
                $dff = array_diff($aws, $keys);
                if (!empty($dff)) {
                    throw new \RuntimeException('aws驱动参数缺失：' . implode(',', $dff));
                }
                break;
            case 'cos':
                $dff = array_diff($cos, $keys);
                if (!empty($dff)) {
                    throw new \RuntimeException('cos驱动参数缺失：' . implode(',', $dff));
                }
                break;
            case 'local':
                $dff = array_diff($local, $keys);
                if (!empty($dff)) {
                    throw new \RuntimeException('local驱动参数缺失：' . implode(',', $dff));
                }
                break;
            case 'oss':
                $dff = array_diff($oss, $keys);
                if (!empty($dff)) {
                    throw new \RuntimeException('oss驱动参数缺失：' . implode(',', $dff));
                }
                break;
            case 'qiniu':
                $dff = array_diff($qiniu, $keys);
                if (!empty($dff)) {
                    throw new \RuntimeException('qiniu驱动参数缺失：' . implode(',', $dff));
                }
                break;
            default:
                throw new \RuntimeException('暂不支持此驱动：' . $this->store);
        }
    }

    /**
     * 动态调用
     * @param $method
     * @param $arguments
     * @return mixed
     */
    public function __call($method, $arguments)
    {
        // 验证配置参数
        $this->verifyConfigByStore();

        $class = match ($this->store) {
            'aws' => new Aws($this->config),
            'local' => new Local($this->config),
            'oss' => new Oss($this->config),
            'qiniu' => new Qiniu($this->config),
            'cos' => new Cos($this->config),
            default => throw new \RuntimeException('暂不支持此驱动：' . $this->store),
        };
        return $class->{$method}(...$arguments);
    }
}