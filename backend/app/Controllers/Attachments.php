<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use finfo;

/** Prescription scans: upload, view and delete. */
class Attachments extends BaseController
{
    public function create(string $recordId)
    {
        $record = $this->records()->find((int) $recordId);

        if ($record === null) {
            return $this->notFound();
        }

        $config = config('Iris');
        $file   = $this->request->getFile('file');

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->fail('Choose a file to upload.', 422);
        }

        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > $config->maxScanBytes) {
            return $this->fail('That file is too big. The limit is 5 MB.', 422);
        }

        if (! $file->isValid()) {
            return $this->fail('The upload did not finish. Try again.', 422);
        }

        if (count($record['attachments']) >= $config->maxScansPerVisit) {
            return $this->fail("A visit can hold at most {$config->maxScansPerVisit} scans.", 422);
        }

        // Look at the content of the file. Its name and the type the browser
        // claims are chosen by the sender, so they prove nothing.
        $temp      = $file->getTempName();
        $mime      = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
        $extension = $config->scanTypes[$mime] ?? null;

        if ($extension === null || ($extension !== 'pdf' && @getimagesize($temp) === false)) {
            return $this->fail('Only JPG, PNG and PDF files are accepted.', 422);
        }

        // A random name: nothing about you in it, and nobody can guess it.
        $path = service('auth')->id() . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        service('storage')->save($path, $temp);

        $attachment = $this->records()->addAttachment((int) $recordId, [
            'original_name' => $this->cleanName($file->getClientName(), $extension),
            'stored_path'   => $path,
            'mime_type'     => $mime,
            'size'          => filesize($temp),
        ]);

        return $this->json(['attachment' => $attachment], 201);
    }

    /** Sends the file to its owner. Add ?download=1 to save it instead of viewing it. */
    public function show(string $id)
    {
        $attachment = $this->records()->findAttachment((int) $id);

        if ($attachment === null) {
            return $this->notFound();
        }

        $disposition = $this->request->getGet('download') ? 'attachment' : 'inline';
        // At most 5 MB, so reading it into memory is fine.
        $body = stream_get_contents(service('storage')->read($attachment['stored_path']));

        return $this->response
            ->setHeader('Content-Type', $attachment['mime_type'])
            ->setHeader('Content-Disposition', $disposition . "; filename*=UTF-8''" . rawurlencode($attachment['original_name']))
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }

    public function delete(string $id): ResponseInterface
    {
        return $this->records()->deleteAttachment((int) $id) ? $this->json(['message' => 'Deleted.']) : $this->notFound();
    }

    /** Keeps the name for display only, without control characters or folders. */
    private function cleanName(string $name, string $extension): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name))) ?? '');

        return $name === '' ? "scan.{$extension}" : mb_substr($name, -200);
    }
}
