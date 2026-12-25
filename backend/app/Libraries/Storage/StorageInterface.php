<?php

namespace App\Libraries\Storage;

/**
 * What Iris needs from "somewhere to keep files". Today that is a folder on
 * disk. To move to Amazon S3 later, write an S3Storage class with these three
 * methods and return it from Config\Services::storage(). Nothing else changes.
 */
interface StorageInterface
{
    /** Copies a local file into storage under the given relative path. */
    public function save(string $path, string $localFile): void;

    /** @return resource a stream to read the file from */
    public function read(string $path);

    public function delete(string $path): void;
}
