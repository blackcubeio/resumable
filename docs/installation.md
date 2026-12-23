# Installation

## Composer

```bash
composer require blackcube/resumable
```

Requirements: PHP `^8.2`, `blackcube/fileprovider` `^2.0`. The handlers are autowired: the container of the
application provides the PSR-17 factories (`ResponseFactoryInterface`, `StreamFactoryInterface`) and
`Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory`. Thumbnails need `intervention/image` in the application:
without it the preview of an image is the image itself.

The client side:

```bash
npm install @blackcube/aurelia-bridge-resumablejs resumablejs
```

## Configure

The config-plugin registers `ResumableConfig` in the container from the `blackcube/resumable` params. In
`config/common/params.php` of the application:

```php
'blackcube/resumable' => [
    'chunkSize' => 524288,
    'uploadEndpoint' => '/upload',
    'previewEndpoint' => '/upload/preview',
    'deleteEndpoint' => '/upload/delete',
    'filetypeIconAlias' => '@app/resources/filetypes/',
    'thumbnailWidth' => 200,
    'thumbnailHeight' => 200,
],
```

| Key | Default | Use |
|---|---|---|
| `chunkSize` | `524288` | the size of a chunk in bytes, given to the widget (the server accepts any size) |
| `uploadEndpoint`, `previewEndpoint`, `deleteEndpoint` | none: the getter throws a `RuntimeException` | the URLs of the three routes, read back when rendering the widget |
| `filetypeIconAlias` | the icons of `blackcube/fileprovider` (`CacheFile::FILETYPE_ICONS_PATH`) | a directory of `<extension>.png` icons, with `file.png` for the others |
| `thumbnailWidth`, `thumbnailHeight` | `200`, `200` | the box of the thumbnail (`cover`) |

The temporary storage is the one of `blackcube/fileprovider` (its `tempAlias`, `@bltmp` by default): see its
documentation for local and S3.

## Write the routes

One route per handler, any path:

```php
use Blackcube\Resumable\Handlers\ResumableDeleteHandler;
use Blackcube\Resumable\Handlers\ResumablePreviewHandler;
use Blackcube\Resumable\Handlers\ResumableUploadHandler;
use Yiisoft\Router\Route;

return [
    Route::methods(['GET', 'POST'], '/upload')->action(ResumableUploadHandler::class)->name('upload'),
    Route::get('/upload/preview')->action(ResumablePreviewHandler::class)->name('upload.preview'),
    Route::delete('/upload/delete')->action(ResumableDeleteHandler::class)->name('upload.delete'),
];
```

The authentication of these routes is the application's: a middleware on the route or on its group.

## Render the field

`Bleet::upload()` of `blackcube/bleet` renders the drop zone with the `blak-upload` attribute; it receives the three
URLs and the chunk size:

```php
echo Bleet::upload($model, 'files')
    ->endpoint($urlGenerator->generate('upload'))
    ->previewEndpoint($urlGenerator->generate('upload.preview'))
    ->deleteEndpoint($urlGenerator->generate('upload.delete'))
    ->chunkSize($resumableConfig->getChunkSize())
    ->render();
```

The options of the attribute are documented in `@blackcube/aurelia-bridge-resumablejs`.

## After the upload

The form posts `@bltmp/<finalFilename>`. The application checks it (`FileProviderInterface::isTempPath()`) and moves
it to a permanent alias with `FileProvider::move()`. Nothing in this package deletes a finished upload left in the
temporary storage.

## Verifying the installation

With the field on a page: a file dropped ends in the folder of `@bltmp` under its clean name, the `<identifier>` folder
of its chunks gone, its preview in the list, and the value of the field reads `@bltmp/<name>`.
