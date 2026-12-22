# resumable — Protocol

## Requests of Resumable.js

| Request | Fields | Route of the application | Handler |
|---|---|---|---|
| `GET <endpoint>` | query: `resumableChunkNumber`, `resumableChunkSize`, `resumableCurrentChunkSize`, `resumableTotalSize`, `resumableType`, `resumableIdentifier`, `resumableFilename`, `resumableRelativePath`, `resumableTotalChunks` | `Route::methods(['GET', 'POST'], …)` | `ResumableUploadHandler` → `200` present, `204` absent |
| `POST <endpoint>` | multipart: the same fields, the chunk as `file` | the same route | `ResumableUploadHandler` → JSON `{complete, finalFilename}` |
| `GET <preview-endpoint>?name=…` | `name` URL-encoded, `original=1` for the full image | `Route::get(…)` | `ResumablePreviewHandler` → image, thumbnail, SVG or icon |
| `DELETE <delete-endpoint>?name=…` | `name` URL-encoded | `Route::delete(…)` | `ResumableDeleteHandler` → `204`; `403` outside the temp alias |

The handlers read four fields (`src/Handlers/ResumableUploadHandler.php:59-61`, `:81-85`), as strings only (`:117-121`); the five others are ignored.

## Statuses read by Resumable.js

| Request | Status | Effect |
|---|---|---|
| test | 200, 201 | chunk skipped |
| test | other | chunk sent |
| chunk | 200, 201 | next chunk; the last answer completes the file |
| chunk | other | error (the bridge sets no retry: `maxChunkRetries: 0`) |

## Client: `@blackcube/aurelia-bridge-resumablejs`

`Bleet::upload()` (`blackcube/bleet`, `src/Field/Upload.php:241-242`) appends `?name=__name__` to the preview and delete URLs it is given.

| Option of `blak-upload` | Value |
|---|---|
| `endpoint` | the route of `GET` and `POST` |
| `preview-endpoint` | `<previewEndpoint>?name=__name__`, `__name__` replaced by `encodeURIComponent('@bltmp/<name>')`; the link of an image adds `&original=1` |
| `delete-endpoint` | `<deleteEndpoint>?name=__name__`, the same replacement; sent only for a path under `@bltmp/` |

- The bridge reads `finalFilename` of the last answer; the field holds `@bltmp/<finalFilename>`.
- Chunks and deletions carry the headers of `@blackcube/aurelia-api` (`encodeHeaders()`) and `X-CSRF-Token` from the `_csrf` input of the form; previews carry none.
- `400`, `404`, `415`, `422`, `500`, `501` on a chunk are permanent errors for Resumable.js; any other error stops the upload too (no retry).
