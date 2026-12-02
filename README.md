# thinkphp-filesystem

基于 league/flysystem实现文件系统驱动，支持本地、OSS、COS、七牛云、AWS S3等，提供统一的文件操作接口。

## 安装

```
composer require cdyun/thinkphp-filesystem
```

## 常用适配器

- 阿里云 OSS 适配器(php8.X)

```
composer require "iidestiny/flysystem-oss:^4"
```

- S3 适配器

```
composer require "league/flysystem-aws-s3-v3:^3.0"
```

- 七牛云适配器(php8.X)

```
composer require "overtrue/flysystem-qiniu:^3.0"
```

- 腾讯云 COS 适配器(php8.x)

```
composer require "overtrue/flysystem-cos:^5.0"
```

### 配置文件config/cdyun.php
```PHP
<?php

return [
    //  其他cdyun扩展插件配置
    ...
    // 上传配置
    'upload' => [
        //上传文件大小100*1024KB
        'fileSize' => 204800,
        //上传图片大小
        'imgSize' => 1024,
        //上传文件后缀类型
        'fileExt' => 'svg,bmp,gif,jpg,jpeg,png,webp,doc,docx,txt,pdf,xls,xlsx,ppt,pptx,mp4,flv,mp3,wma,wav,zip,rar,7z,gz,wps,md,pem,crt,exe,apk',
        //上传图片类型
        'imgExt' => 'gif,jpg,jpeg,png,webp',
        //上传路径,默认为file
        'path' => 'file',
        //驱动模式配置信息
        'stores' => [
            //本地上传配置(必须)
            'local' => [
                'root' => '', // 本地存储目录
                'domain' => '', // 本地Domain
                'bucket' => '', // 本地存储桶名
            ],
            //七牛云上传配置(必须)
            'qiniu' => [
                'access_key' => '', // 七牛云AccessKey
                'secret_key' => '', // 七牛云SecretKey
                'bucket' => '', // 七牛云存储桶名
                'domain' => '', // 七牛云Domain
            ],
            //oss上传配置(必须)
            'oss' => [
                'aki' => '', // 阿里云存储AccessKeyId
                'aks' => '', // 阿里云存储AccessKeySecret
                'endpoint' => '', // 阿里云存储Endpoint
                'bucket' => '', // 阿里云存储Bucket
                'domain' => '', // 阿里云存储Domain/域名/CDN
            ],
            //cos上传配置(必须)
            'cos' => [
                'app_id' => '', // 腾讯云应用ID
                'secret_id' => '', // 腾讯云SecretID
                'secret_key' => '', // 腾讯云SecretKey
                'region' => '', // 腾讯云区域
                'bucket' => '', // 腾讯云存储桶名
                'domain' => '', // 腾讯云Domain/域名/CDN
            ],
            //aws s3上传配置(必须)
            'aws' => [
                'aki' => '', // AWS S3 AccessKeyId ID
                'sak' => '', // AWS S3 Secret Access Key
                'version' => '', // AWS S3 版本
                'region' => '', // AWS S3 区域
                'bucket' => '', // AWS S3 存储桶名
                'domain' => '', // AWS S3 Domain/域名/CDN
            ],
        ]
    ]
];
```

## 使用方法

```php

$filesystem = new Filesystem(); // 支持系统配置文件中的适配器和选项 

或

$filesystem = new Filesystem($store, $options); // 支持自定义适配器和选项

// 支持方法 - 上传文件类型限制
if (!empty($config['upload_allow_file'])) {
    $filesystem = $filesystem->fileExt($config['upload_allow_file']);
}
// 支持方法 - 上传图片类型限制
if (!empty($config['upload_allow_image'])) {
    $filesystem = $filesystem->imgExt($config['upload_allow_image']);
}
// 支持方法 - 上传文件大小限制
if (!empty($config['upload_file_size'])) {
    $filesystem = $filesystem->fileSize($config['upload_file_size']);
}
// 支持方法 - 上传图片大小限制
if (!empty($config['upload_image_size'])) {
    $filesystem = $filesystem->imgSize($config['upload_image_size']);
}

// 支持方法 - 上传到指定目录
$filesystem = $filesystem->to('img');

// 支持方法 - 上传文件名指定
$this->fileName = 'name.jpg';
$filesystem = $filesystem->name($this->fileName);

// 执行上传操作
$result = $filesystem->moveFile($file);

//上传成功，返回结果统一格式为

$fileInfo = new \stdClass();
$fileInfo->realName = $file->getOriginalName(); // 原始文件名
$fileInfo->fileName = $this->fileName; // 上传文件名
$fileInfo->pathName = $this->fullPath($fileName); // 包含上传目录的文件名
$fileInfo->url = $this->url($fileName); // 上传文件URL
$fileInfo->signUrl = $this->signUrl($fileName); // 上传文件签名URL
return $fileInfo;
```

## 静态方法（可单独设定）

| 方法         | 描述       | 示例                          |
|------------|----------|-----------------------------|
| store()    | 驱动适配器    | local                       | 
| to()       | 上传到指定目录  | 'img'                       |
| name()     | 上传文件名    | 'test.png'                  |
| fileExt()  | 允许上传文件类型 | ['jpg', 'png','zip','text'] |
| imgExt()   | 允许上传图片类型 | ['jpg', 'png']              |
| fileSize() | 文件大小限制   | 1024000                     |
| imgSize()  | 图片大小限制   | 1024000                     |

## 响应字段

| 字段       | 	描述        | 	示例值                                                        |
|----------|------------|-------------------------------------------------------------|
| realName | 原始文件名      | test.png                                                    |
| fileName | 上传文件名      | a4bab140776e0c1d57cc316266e1ca05.png                        |
| pathName | 包含上传目录的文件名 | bucket/a4bab140776e0c1d57cc316266e1ca05.png                 |
| url      | 上传文件URL    | ://xxx.com/bucket/a4bab140776e0c1d57cc316266e1ca05.png      |
| signUrl  | 上传文件签名URL  | ://xxx.com/bucket/a4bab140776e0c1d57cc316266e1ca05.png?签名信息 |



## 更多图片处理,可以使用功能强大的intervention/image库

```
composer require intervention/image
```