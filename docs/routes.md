# The routes

The routes are the application's; each one runs one handler of the package. These are the requests they receive,
what the handler does and what it answers.

## Test a chunk — `GET`, `ResumableUploadHandler`

Resumable.js asks, before each chunk, whether the server already has it: resuming an upload skips what arrived.

| | |
|---|---|
| Receives | the query: `resumableIdentifier`, `resumableFilename`, `resumableChunkNumber` (strings) |
| Calls | `chunkExists($identifier, cleanFilename($filename), $chunkNumber)`: `true` when `@bltmp/<identifier>/<clean name>.part<n>` exists |
| Answers | `200` when `true`, `204` when `false`, `400` when a field is missing — any status but 200 and 201 makes Resumable send the chunk |

## Upload a chunk — `POST`, `ResumableUploadHandler`

| | |
|---|---|
| Receives | a multipart body: the `resumable*` fields, the chunk as `file` |
| Does | saves the chunk when it is missing (a chunk received twice keeps its first copy); when all `resumableTotalChunks` chunks are there, assembles them in numeric order into `@bltmp/<clean name>` and deletes the `<identifier>` folder |
| Answers | JSON `{"complete": bool, "finalFilename": string\|null}`: `false` and `null` until the last chunk, then `true` and the clean name; `400` when a field or the file is missing |

The client reads `finalFilename` of the last answer: the file is `@bltmp/<finalFilename>`.

A file of the same clean name assembled again lands on the same path.

## Preview a file — `GET`, `ResumablePreviewHandler`

| | |
|---|---|
| Receives | the query: `name`, the full name (`@bltmp/<name>` or any alias of the provider, `@blfs/…`); `original=1` for the full image |
| Answers, SVG | the file itself, `Content-Type: image/svg+xml` |
| Answers, image (`png`, `jpg`, `jpeg`, `gif`, `webp`, `avif`) | the thumbnail (`thumbnailWidth` × `thumbnailHeight`, `cover`), or the image with `original=1`; the `Content-Type` of the source |
| Answers, other file | the icon `<extension>.png` of `filetypeIconAlias`, else its `file.png`; `404` when neither exists |
| Refuses | no `name`: `400`; a file that does not exist, an alias the provider does not handle: `404` |

## Delete a temporary file — `DELETE`, `ResumableDeleteHandler`

| | |
|---|---|
| Receives | the query: `name`, the full name, `@bltmp/<name>` |
| Calls | `deleteTmpFile($name)` |
| Does | deletes the file; a file already gone is no error |
| Refuses | another alias, no alias: `InvalidArgumentException`, `Can only delete temporary files`; a climb out of the temporary storage (`@bltmp/../x`): `PathTraversalDetected` of Flysystem — the handler logs a warning and answers `403` |
| Answers | `204`; `400` without `name` |

The logger is the `LoggerInterface` of the container (a `NullLogger` without one).

## The names

`ResumableConfig::cleanFilename($name)` — the directory climbs (`../`, `..\`, `..`) removed, every run of characters
other than letters, digits, `_`, `-` and `.` replaced by one `_`. `résumé final.pdf` becomes `r_sum_final.pdf`. The
identifier sent by Resumable is cleaned the same way for the name of the chunks folder.

## The steps

For a file received another way (a single `POST`, an import), the methods of `ResumableService` are public:

| Method | |
|---|---|
| `chunkExists($identifier, $filename, $chunkNumber)` | |
| `saveChunk($identifier, $filename, $chunkNumber, $stream)` | creates the `<identifier>` folder when needed; the stream stays the caller's |
| `isComplete($identifier, $filename, $totalChunks)` | every chunk from 1 to `$totalChunks`; never with 0 |
| `assemble($identifier, $filename)` | the chunks of that file, in numeric order, as one stream; the folder deleted; returns the clean name |
| `deleteTmpFile($name)` | the deletion of the `DELETE` route |
| `fileExists($name)` | `false` for an alias the provider does not handle |
| `getPreview($name, $original = false)` | `['stream' => …, 'mimeType' => …, 'filename' => …]`, or `null` when the file does not exist |
| `isImage($name)`, `isSvg($name)` | by extension |
| `getTmpPrefix()` | the temporary alias of the provider |

`$filename` is clean: `saveChunk('import-1', ResumableConfig::cleanFilename($name), 1, $stream)`, then
`assemble('import-1', $cleanName)`.
