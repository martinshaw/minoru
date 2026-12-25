# File uploads

File fields accept multipart uploads on create and update.

Minoru validates the file, stores it on the configured disk, and saves metadata in the response JSON:

```json
{
  "disk": "local",
  "path": "minoru/forms/project-brief/…",
  "original_name": "brief.pdf",
  "mime": "application/pdf",
  "size": 20480
}
```

The raw file contents are not stored in the database. Updating a file replaces the previous stored file. Deleting a response removes its files.

Downloads go through `/minoru/forms/{form}/responses/{response}/files/{field}` and are limited to the response owner or a panel user.

Files under `minoru.forms.max_attachment_bytes` are attached to the forwarded email. The default template shows the filename and a download link.

Generated frontend hooks send `FormData` when the schema contains a file field.
