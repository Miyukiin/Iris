<?php

namespace Config;

use App\Libraries\Auth;
use App\Libraries\Storage\DiskStorage;
use App\Libraries\Storage\StorageInterface;
use CodeIgniter\Config\BaseService;

/**
 * Services are shared objects you fetch by name, for example service('auth').
 * To store scans somewhere else, change the one line in storage().
 */
class Services extends BaseService
{
    public static function auth(bool $getShared = true): Auth
    {
        return $getShared ? static::getSharedInstance('auth') : new Auth();
    }

    public static function storage(bool $getShared = true): StorageInterface
    {
        return $getShared ? static::getSharedInstance('storage') : new DiskStorage(config('Iris')->uploadPath);
    }
}
