<?php
/**
 * Concurrency-Safe Atomic JSON & File Helpers for Joule Machine Hub.
 * Prevents lost updates, JSON corruption, and ID collisions when multiple users register or upload concurrently.
 */

if (!function_exists('jmhUniqueId')) {
    function jmhUniqueId(string $prefix = 'id'): string {
        try {
            $rand = bin2hex(random_bytes(4));
        } catch (Throwable $e) {
            $rand = str_replace('.', '', uniqid((string)mt_rand(1000, 9999), true));
        }
        return $prefix . '-' . time() . '-' . $rand;
    }
}

if (!function_exists('jmhAtomicWriteFile')) {
    function jmhAtomicWriteFile(string $filePath, string $content): bool {
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $lockPath = $filePath . '.lock';
        $lockFp = @fopen($lockPath, 'c+');
        if ($lockFp) {
            @flock($lockFp, LOCK_EX);
        }

        $ok = false;
        try {
            $rand = bin2hex(random_bytes(4));
            $tmpFile = $filePath . '.tmp.' . getmypid() . '.' . $rand;
            if (@file_put_contents($tmpFile, $content, LOCK_EX) !== false) {
                if (@rename($tmpFile, $filePath)) {
                    $ok = true;
                } else {
                    @unlink($tmpFile);
                    $ok = (@file_put_contents($filePath, $content, LOCK_EX) !== false);
                }
            } else {
                $ok = (@file_put_contents($filePath, $content, LOCK_EX) !== false);
            }
        } catch (Throwable $e) {
            $ok = (@file_put_contents($filePath, $content, LOCK_EX) !== false);
        }

        if ($lockFp) {
            @fflush($lockFp);
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
        return $ok;
    }
}

if (!function_exists('jmhReadJsonFile')) {
    function jmhReadJsonFile(string $filePath, $defaultValue = []) {
        if (!file_exists($filePath)) {
            return $defaultValue;
        }
        $lockPath = $filePath . '.lock';
        $lockFp = @fopen($lockPath, 'c+');
        if ($lockFp) {
            @flock($lockFp, LOCK_SH);
        }
        $raw = @file_get_contents($filePath);
        if ($lockFp) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
        if ($raw === false || $raw === '') {
            return $defaultValue;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $defaultValue;
    }
}

if (!function_exists('jmhMutateJsonFile')) {
    /**
     * Atomically read, mutate, and write a JSON file under an exclusive advisory file lock.
     * Mutator may return an abort sentinel: ['__jmh_abort' => true, 'result' => $val].
     */
    function jmhMutateJsonFile(
        string $filePath,
        callable $mutator,
        $defaultValue = [],
        int $jsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) {
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $lockPath = $filePath . '.lock';
        $lockFp = @fopen($lockPath, 'c+');
        if ($lockFp) {
            @flock($lockFp, LOCK_EX);
        }

        $returnVal = null;
        try {
            $current = $defaultValue;
            if (file_exists($filePath)) {
                $raw = @file_get_contents($filePath);
                if ($raw !== false && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $current = $decoded;
                    }
                }
            }

            $meta = [];
            $next = $mutator($current, $meta);

            if (is_array($next) && !empty($next['__jmh_abort'])) {
                $returnVal = $next['result'] ?? false;
            } else {
                $encoded = json_encode($next, $jsonFlags);
                if ($encoded === false) {
                    $returnVal = false;
                } else {
                    $rand = bin2hex(random_bytes(4));
                    $tmpFile = $filePath . '.tmp.' . getmypid() . '.' . $rand;
                    $written = false;
                    if (@file_put_contents($tmpFile, $encoded, LOCK_EX) !== false) {
                        if (@rename($tmpFile, $filePath)) {
                            $written = true;
                        } else {
                            @unlink($tmpFile);
                            $written = (@file_put_contents($filePath, $encoded, LOCK_EX) !== false);
                        }
                    } else {
                        $written = (@file_put_contents($filePath, $encoded, LOCK_EX) !== false);
                    }
                    $returnVal = $meta['return'] ?? $written;
                }
            }
        } finally {
            if ($lockFp) {
                @fflush($lockFp);
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }

        return $returnVal;
    }
}
