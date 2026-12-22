<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

/**
 * Mini test app for functional tests
 *
 * Routes:
 * - GET/POST /upload → ResumableUploadHandler
 * - GET /upload/preview → ResumablePreviewHandler
 * - DELETE /upload/delete → ResumableDeleteHandler
 */

use Blackcube\Resumable\Handlers\ResumableDeleteHandler;
use Blackcube\Resumable\Handlers\ResumablePreviewHandler;
use Blackcube\Resumable\Handlers\ResumableUploadHandler;
use Blackcube\FileProvider\FileProvider;
use Blackcube\FileProvider\Flysystem\FlysystemAwsS3;
use Blackcube\FileProvider\Flysystem\FlysystemLocal;
use Blackcube\Resumable\ResumableConfig;
use Blackcube\Resumable\ResumableService;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\StreamFactory;
use HttpSoft\ServerRequest\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\Formatter\JsonFormatter;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

if (getenv('FILESYSTEM_TYPE') === false) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 3));
    $dotenv->safeLoad();
}

$responseFactory = new ResponseFactory();
$streamFactory = new StreamFactory();

$request = ServerRequestCreator::createFromGlobals();

$basePath = sys_get_temp_dir() . '/resumable-functional-tests';

if (is_dir($basePath . '/bltmp') === false) {
    mkdir($basePath . '/bltmp', 0777, true);
}
if (is_dir($basePath . '/blfs') === false) {
    mkdir($basePath . '/blfs', 0777, true);
}

$filesystemType = getenv('FILESYSTEM_TYPE') ?: ($_ENV['FILESYSTEM_TYPE'] ?? 'local');

if ($filesystemType === 's3') {
    $s3Prefix = 'functional-tests';

    $tmpFs = new FlysystemAwsS3(
        bucket: $_ENV['FILESYSTEM_S3_BUCKET'] ?? 'testing',
        key: $_ENV['FILESYSTEM_S3_KEY'] ?? '',
        secret: $_ENV['FILESYSTEM_S3_SECRET'] ?? '',
        region: $_ENV['FILESYSTEM_S3_REGION'] ?? 'eu-east-1',
        endpoint: $_ENV['FILESYSTEM_S3_ENDPOINT'] ?? null,
        prefix: $s3Prefix . '/bltmp',
        pathStyleEndpoint: (bool) ($_ENV['FILESYSTEM_S3_PATH_STYLE'] ?? false),
    );

    $storageFs = new FlysystemAwsS3(
        bucket: $_ENV['FILESYSTEM_S3_BUCKET'] ?? 'testing',
        key: $_ENV['FILESYSTEM_S3_KEY'] ?? '',
        secret: $_ENV['FILESYSTEM_S3_SECRET'] ?? '',
        region: $_ENV['FILESYSTEM_S3_REGION'] ?? 'eu-east-1',
        endpoint: $_ENV['FILESYSTEM_S3_ENDPOINT'] ?? null,
        prefix: $s3Prefix . '/blfs',
        pathStyleEndpoint: (bool) ($_ENV['FILESYSTEM_S3_PATH_STYLE'] ?? false),
    );
} else {
    $tmpFs = new FlysystemLocal($basePath . '/bltmp');
    $storageFs = new FlysystemLocal($basePath . '/blfs');
}

$aliases = new Aliases();

$fileProvider = new FileProvider($aliases);
$fileProvider->addFilesystem('@bltmp', $tmpFs);
$fileProvider->addFilesystem('@blfs', $storageFs);

$resumableConfig = new ResumableConfig(
    chunkSize: 524288,
    uploadEndpoint: '/upload',
    previewEndpoint: '/upload/preview',
    deleteEndpoint: '/upload/delete',
    thumbnailWidth: 200,
    thumbnailHeight: 200,
);

$resumableService = new ResumableService($fileProvider, $resumableConfig);

$jsonResponseFactory = new JsonResponseFactory($responseFactory, new JsonFormatter());

$path = $request->getUri()->getPath();
$method = $request->getMethod();

$response = match (true) {
    str_ends_with($path, '/upload') === true => (new ResumableUploadHandler(
        $responseFactory,
        $jsonResponseFactory,
        $resumableService,
        $resumableConfig,
    ))->handle($request),

    str_ends_with($path, '/upload/preview') === true => (new ResumablePreviewHandler(
        $responseFactory,
        $streamFactory,
        $resumableService,
        $resumableConfig,
        $aliases,
    ))->handle($request),

    str_ends_with($path, '/upload/delete') === true => (new ResumableDeleteHandler(
        $responseFactory,
        $resumableService,
    ))->handle($request),

    default => $responseFactory->createResponse(404)
        ->withBody($streamFactory->createStream('Not Found')),
};

emitResponse($response);

/**
 * Emit PSR-7 response
 */
function emitResponse(ResponseInterface $response): void
{
    http_response_code($response->getStatusCode());

    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header($name . ': ' . $value, false);
        }
    }

    $body = $response->getBody();
    if ($body->isSeekable() === true) {
        $body->rewind();
    }

    while ($body->eof() === false) {
        echo $body->read(8192);
    }
}
