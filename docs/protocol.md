# Protocol

## What Resumable.js sends

Every request carries these fields — in the query of the `GET`, in the multipart body of the `POST`:

| Field | The handler reads it |
|---|---|
| `resumableIdentifier` | yes: the folder of the chunks |
| `resumableFilename` | yes: the name, cleaned |
| `resumableChunkNumber` | yes: from 1 |
| `resumableTotalChunks` | yes (`POST`): the file is complete when they are all there |
| `resumableChunkSize`, `resumableCurrentChunkSize`, `resumableTotalSize`, `resumableType`, `resumableRelativePath` | no |

The `POST` carries the chunk as `file`. The identifier is built by Resumable from the size and the name of the file.

## What Resumable.js reads

| Answer | Effect on the client |
|---|---|
| `GET` `200` or `201` | the chunk is skipped |
| `GET` another status | the chunk is sent |
| `POST` `200` or `201` | the next chunk; the answer of the last one is the result of the file |
| `POST` another status | the upload fails (with `@blackcube/aurelia-bridge-resumablejs`: no retry, an error toast) |

## With `@blackcube/aurelia-bridge-resumablejs`

`Bleet::upload()` gives the options of `blak-upload`:

| Option of `blak-upload` | Route |
|---|---|
| `endpoint: /upload` | `GET` and `POST` |
| `preview-endpoint: /upload/preview?name=__name__` | `GET`: `__name__` replaced by the URL-encoded full name, `%40bltmp%2Fcv.pdf`; the link of an image adds `&original=1` |
| `delete-endpoint: /upload/delete?name=__name__` | `DELETE`, the same replacement |

- The bridge reads `finalFilename` in the answer of the last chunk: without it, an error toast and nothing joins the
  field.
- The bridge deletes only a file still in `@bltmp`: a file already stored elsewhere leaves the field without a request.
- The chunks and the deletions carry the headers of `@blackcube/aurelia-api` (its codecs: `Authorization`…) and
  `X-CSRF-Token`: the middlewares of the application read them as on any route. The previews carry none.
