<?php
declare(strict_types=1);

/**
 * HOMEFIX - Ngarkimi i skedarëve (foto profili, portofol, konfirmime).
 * Validime: gabimi i upload-it, madhësia, shtesa (extension), MIME (finfo), përmbajtja (getimagesize), emri i skedarit.
 */
final class Upload
{
    /* ---------------- Imazhet ---------------- */

    /** Ngarkon një imazh dhe kthen rrugën relative, ose null nëse nuk u dërgua skedar. */
    public static function image(string $field, string $folder, string $prefix): ?string
    {
        if (!isset($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES[$field];
        try {
            self::assertNoUploadError((int) $file['error']);

            // Emri, madhësia dhe shtesa
            $originalName = (string) $file['name'];
            self::assertFilename($originalName);

            $size = (int) $file['size'];
            if ($size <= 0 || $size > (int) config('upload.max_bytes')) {
                throw new AppException(t('Skedari është shumë i madh ose bosh. Madhësia maksimale është 2 MB.'));
            }

            $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, config('upload.extensions'), true)) {
                throw new AppException(t('Shtesa e skedarit nuk lejohet. Përdorni JPG, PNG ose WEBP.'));
            }

            // Përmbajtja reale: MIME nga finfo dhe dimensionet nga getimagesize
            if (!is_uploaded_file($file['tmp_name'])) {
                throw new AppException(t('Skedari i ngarkuar nuk është valid.'));
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if (!in_array($mime, config('upload.mimes'), true)) {
                throw new AppException(t('Lloji i skedarit nuk lejohet. Ngarkoni vetëm imazhe JPG, PNG ose WEBP.'));
            }
            if (@getimagesize($file['tmp_name']) === false) {
                throw new AppException(t('Skedari nuk është një imazh i vlefshëm.'));
            }

            // Ruajtja me emër të rastësishëm (emri origjinal nuk përdoret)
            $dir = (string) config('paths.uploads') . '/' . $folder;
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new AppException(t('Dosja e ngarkimit nuk mund të krijohet.'));
            }
            $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                throw new AppException(t('Ruajtja e skedarit dështoi. Provoni përsëri.'));
            }
            Logger::info('Imazh i ngarkuar', ['skedari' => $name, 'madhesia_bajt' => $size, 'mime' => $mime]);
            return 'uploads/' . $folder . '/' . $name;
        } catch (AppException $e) {
            Logger::warning('Ngarkimi i imazhit u refuzua', ['arsyeja' => $e->getMessage()]);
            throw $e;
        }
    }

    /** Kthen kodin e gabimit të PHP-së (UPLOAD_ERR_*) në mesazh për përdoruesin. */
    private static function assertNoUploadError(int $code): void
    {
        $message = match ($code) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Skedari tejkalon madhësinë e lejuar.',
            UPLOAD_ERR_PARTIAL => 'Skedari u ngarkua vetëm pjesërisht. Provoni përsëri.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Serveri nuk mund ta ruajë skedarin. Kontaktoni administratorin.',
            default => 'Ngarkimi i skedarit dështoi.',
        };
        if ($message !== null) {
            throw new AppException(t($message));
        }
    }

    /** Emri i skedarit: vetëm shkronja, numra, hapësira, - _ . ( ) dhe pa ".." */
    public static function assertFilename(string $name): void
    {
        if ($name === '' || mb_strlen($name) > 150 || str_contains($name, '..') || !preg_match('/^[\pL\pN _\-.()]+$/u', $name)) {
            throw new AppException(t('Emri i skedarit përmban karaktere të palejuara.'));
        }
    }

    /* ---------------- Skedarët e tekstit dhe shkarkimi ---------------- */

    /** Shkruan një skedar teksti me fopen('w') + fwrite (p.sh. konfirmimi i rezervimit). */
    public static function writeTextFile(string $relativePath, string $content): string
    {
        $full = ROOT_PATH . '/' . $relativePath;
        $dir = dirname($full);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $handle = fopen($full, 'w');
        if ($handle === false) {
            throw new AppException(t('Skedari i konfirmimit nuk mund të krijohet.'));
        }
        try {
            fwrite($handle, $content);
        } finally {
            fclose($handle);
        }
        return $relativePath;
    }

    /**
     * Dërgon një skedar për shkarkim duke e lexuar me fopen() / fread() në pjesë (chunk).
     * Ndalon ekzekutimin dhe e mbyll dërgimin me exit.
     */
    public static function streamDownload(string $relativePath, string $downloadName): void
    {
        $full = ROOT_PATH . '/' . ltrim($relativePath, '/');
        // Lejohen vetëm skedarët brenda storage/
        $base = realpath(ROOT_PATH . '/storage');
        $real = realpath($full);
        if ($real === false || $base === false || !str_starts_with($real, $base) || !is_file($real)) {
            abortWith(404, t('Skedari nuk u gjet.'));
        }
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) ?: 'skedari.txt';
        $handle = fopen($real, 'rb');
        if ($handle === false) {
            throw new AppException(t('Skedari nuk mund të lexohet.'));
        }
        $mime = str_ends_with(strtolower($safeName), '.csv') ? 'text/csv; charset=utf-8' : 'text/plain; charset=utf-8';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . (string) filesize($real));
        header('X-Content-Type-Options: nosniff');
        while (!feof($handle)) {
            echo fread($handle, 8192);
        }
        fclose($handle);
        Logger::info('Skedar u shkarkua', ['skedari' => basename($real)]);
        exit;
    }

    /* ---------------- Fshirja ---------------- */

    /** Fshin një skedar ngarkimi vetëm nëse ndodhet brenda dosjes uploads/ (siguri). */
    public static function deleteUpload(?string $relativePath): void
    {
        if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
            return;
        }
        $full = realpath(PUBLIC_PATH . '/' . $relativePath);
        $base = realpath((string) config('paths.uploads'));
        if ($full !== false && $base !== false && str_starts_with($full, $base) && is_file($full)) {
            unlink($full);
        }
    }
}
