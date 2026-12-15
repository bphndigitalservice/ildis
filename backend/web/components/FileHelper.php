<?php

namespace backend\web\components;

use Yii;

class FileHelper
{
    /**
     * Name under which an upload is stored in common/dokumen. Never the name of an existing file,
     * because that would replace the PDF of another document.
     */
    public static function sanitizeFilename($filename, $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'])
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            $extension = 'txt';
        }
        $base = preg_replace('/[^\pL\pN ()_.-]+/u', '-', mb_scrub(pathinfo($filename, PATHINFO_FILENAME)));
        // data_lampiran.dokumen_lampiran holds 255 characters
        $base = trim(mb_substr($base, 0, 200), ' .-') ?: 'dokumen';

        $folder = Yii::getAlias('@common/dokumen/');
        $name = "$base.$extension";
        for ($i = 2; file_exists($folder . $name); $i++) {
            $name = "$base-$i.$extension";
        }

        return $name;
    }
}
