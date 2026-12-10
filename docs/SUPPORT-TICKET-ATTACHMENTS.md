# Support ticket submission

The Android ticket form now sends a real multipart request to POST /api/v1/support-tickets. Category includes Other, subject starts empty with Add a subject, description starts empty with black text, and the mock header counter is removed.

Limits: up to five JPG/PNG/WebP screenshots (10 MiB each) and one MP4/MOV/WebM video (50 MiB). Selection can be removed or replaced before submission. Validation failures keep the draft. Successful submission displays the real ticket number.

Uploads use the existing support_tickets, support_ticket_messages and support_ticket_attachments tables. Files are private. The attachment download endpoint requires the ticket owner or super administrator. Internal staff notes and their attachments are hidden from ticket owners. Multipart retries use a content hash and Idempotency-Key so a retry does not duplicate the ticket. Database failures clean up newly stored files.

No database migration is required. Before deployment, the web-server request body limit and PHP post_max_size must allow at least 100 MiB plus multipart overhead (128 MiB recommended). upload_max_filesize must allow 50 MiB; max_file_uploads must allow at least six files. These host settings were not changed in this task.

The unrelated legacy ticket-detail/help demonstration screens have not been redesigned. New submissions show their server-confirmed summary on the creation screen instead of redirecting to the old static ticket detail.
