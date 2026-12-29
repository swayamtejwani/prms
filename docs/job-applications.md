# Testing job applications

1. On a test WordPress site, open **Jobs → Settings** and set the notification address to a mailbox you control. The default is `swayam.tejwani@gmail.com`. Set WordPress's Privacy Policy page if it is ready so the form can link to it.
2. Open a published job as a signed-out visitor. Verify that **Apply Now** scrolls to the form, the job shows the available fields, and Experience is absent.
3. Submit synthetic contact information, a cover letter, consent, and a PDF under 5 MB. Repeat with DOC and DOCX. Check loading and success feedback and confirm that retrying the same submission does not add another entry. Test missing consent, malformed phone and email, disallowed formats, renamed files, and a file over 5 MB.
4. In **Jobs → Submissions**, verify the new rows, search by applicant name and email, filter by Job ID and Job Title, and change the date sort. Pagination appears after 20 submissions.
5. Check the notification for applicant details, the job title and ID, and an admin link. The notification does not attach the résumé. Open the admin link and download the résumé. Check that signed-out visitors and accounts without `manage_options` cannot view or download it. A rejected mail request should still leave a readable submission in WordPress with a failed notification status.
6. From the test submission, select **Delete**, then **Permanently delete application**. The row and stored résumé should be removed. Restore the intended notification address after testing.

Use PHP Fileinfo and Zip support for content validation. Set the PHP upload and request limits high enough to receive a 5 MB document plus the form's multipart overhead. Résumés are stored in non-autoloaded WordPress options, so the database needs room for the encoded file and its backups. Résumés have no public URL. Treat database backups as containing applicant information. Configure the staging cache so job pages do not serve an expired application nonce.
