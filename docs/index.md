# Documentation — blackcube/resumable

The server side of Resumable.js for a Yii3 application: the chunks tested, received and assembled in the temporary
storage of `blackcube/fileprovider`, the temporary file deleted on demand, a preview for the list of the upload field.
The package gives three PSR-15 handlers and the service behind them; the routes stay the application's.

## What this package gives you

```
  Resumable.js (@blackcube/aurelia-bridge-resumablejs, blak-upload)
     GET    /upload?resumableChunkNumber=3&…              is chunk 3 there?
     POST   /upload  multipart: resumable* + file         chunk 3
     GET    /upload/preview?name=%40bltmp%2Fcv.pdf        the thumbnail, the SVG or the file type icon
     DELETE /upload/delete?name=%40bltmp%2Fcv.pdf         the temporary file
            │
            ▼  the routes of the application (its paths, its middlewares)
  ResumableUploadHandler    GET  → 200 present, 204 absent
                            POST → @bltmp/<identifier>/cv.pdf.part3
                                   the last one: @bltmp/cv.pdf, the chunks deleted
                                   → {"complete": true, "finalFilename": "cv.pdf"}
  ResumablePreviewHandler   GET  → the image, its thumbnail, the SVG, or <extension>.png
  ResumableDeleteHandler    DELETE → 204; 403 outside @bltmp
            │
            ▼
  ResumableService, on the FileProvider (blackcube/fileprovider) of the application: local or S3
```

Three parts:

- **The handlers** — `ResumableUploadHandler`, `ResumablePreviewHandler`, `ResumableDeleteHandler`: one route each.
- **The service** — `ResumableService`, built on the application's `FileProvider`: the steps of the handlers, for a
  file received another way.
- **The configuration** — `ResumableConfig`, from the `blackcube/resumable` params: the chunk size and the three URLs
  given to the widget, the thumbnail size, the file type icons.

## Contents

| File | Topic |
|---|---|
| [installation.md](installation.md) | Install, configure, write the routes, render the field |
| [routes.md](routes.md) | Each route: what it receives, what the handler does, what it answers; the names, the steps |
| [protocol.md](protocol.md) | What Resumable.js sends, what it reads, the client side (`@blackcube/aurelia-bridge-resumablejs`) |
| [api-resumable.md](api-resumable.md) | `ResumableConfig`, `ResumableService` and the handlers, method by method, with examples (checked by the `DocExamples` tests) |

## When to use what

| You want to… | Use |
|---|---|
| Receive files from Resumable.js | `ResumableUploadHandler` on a `GET` and `POST` route |
| Show the files of the field | `ResumablePreviewHandler` on a `GET` route |
| Let the client remove a file it uploaded | `ResumableDeleteHandler` on a `DELETE` route |
| Render the drop zone | `Bleet::upload()` of `blackcube/bleet`, with the three URLs and `ResumableConfig::getChunkSize()` |
| Keep the file once the form is posted | `FileProvider::move('@bltmp/<name>', '@blfs/…')` |
| Assemble a file received in one piece | `saveChunk($identifier, $name, 1, $stream)`, then `assemble($identifier, $name)` |
| Clean a name sent by a browser | `ResumableConfig::cleanFilename($name)` |

## Conventions

- **The routes are the application's.** Paths, middlewares, authentication: the package declares no route and no
  middleware.
- **Everything goes through the `FileProvider`.** The service never touches a disk: `@bltmp` is local or S3, as the
  application configures it in `blackcube/fileprovider`.
- **The temporary storage only.** The chunks, the assembled file and the deletions stay in the temporary alias of the
  provider (`@bltmp` by default); the application moves what it keeps. The preview reads any alias of the provider.
- **The reference implementation.** `@blackcube/resumablejs` (Node) gives the same answers, without the preview.
