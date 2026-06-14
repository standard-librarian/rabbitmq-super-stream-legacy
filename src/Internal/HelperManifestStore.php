<?php

namespace StreamLib\RabbitMqSuperStream\Internal;

use StreamLib\RabbitMqSuperStream\Exception\HelperStartupException;

final class HelperManifestStore
{
    public function read($path)
    {
        if (!is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false || $contents === '') {
            return null;
        }

        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            return null;
        }

        return $decoded;
    }

    public function write($path, array $manifest)
    {
        $temporary = $path . '.tmp';
        $encoded = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new HelperStartupException(sprintf('Unable to encode helper manifest at "%s".', $path));
        }

        $written = file_put_contents($temporary, $encoded);
        if ($written === false) {
            throw new HelperStartupException(sprintf('Unable to write helper manifest at "%s".', $path));
        }

        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new HelperStartupException(sprintf('Unable to atomically replace helper manifest at "%s".', $path));
        }
    }
}
