<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Settings that belong to Iris itself, gathered in one place.
 */
class Iris extends BaseConfig
{
    /** How long invitation and password-reset links stay valid. */
    public int $linkLifetimeHours = 48;

    /** iris:purge erases what was deleted more than this many days ago. */
    public int $purgeAfterDays = 90;

    /** Scans: maximum size in bytes (5 MB) and how many fit on one visit. */
    public int $maxScanBytes     = 5 * 1024 * 1024;
    public int $maxScansPerVisit = 10;

    /** Where scans live. In Docker this folder is the "uploads_data" volume. */
    public string $uploadPath = WRITEPATH . 'uploads';

    /** Accepted file types and the extension we save each one under. */
    public array $scanTypes = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/pdf' => 'pdf',
    ];

    /**
     * Password rules. The upper limit is 72 bytes because bcrypt, the
     * algorithm behind password_hash(), silently ignores anything after that.
     */
    public int $minPasswordLength = 10;
    public int $maxPasswordBytes  = 72;
}
