<?php

namespace App\Services\System\Backup;

use App\Services\Media\MediaStorage;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

/**
 * Every file of the media library in one ZIP archive: database dumps do not
 * include them. The archive is streamed while it is built, so it needs no disk
 * space and works with remote media disks too.
 */
class MediaArchive
{
    public function __construct(private readonly MediaStorage $storage) {}

    /**
     * Originals, thumbnails and size variants, with their paths on the disk.
     *
     * @return list<string>
     */
    public function files(): array
    {
        return $this->storage->disk()->allFiles('media');
    }

    /**
     * Writes the archive to the output. Unpacked into the root of the media
     * disk, it restores the files at the paths the database refers to.
     *
     * @param  list<string>  $files
     */
    public function stream(array $files): void
    {
        set_time_limit(0);

        $disk = $this->storage->disk();

        $zip = new ZipStream(
            sendHttpHeaders: false,
            // Images, video and PDF are already compressed.
            defaultCompressionMethod: CompressionMethod::STORE,
            // Sizes are written after the data: each file is read once.
            defaultEnableZeroHeader: true,
        );

        foreach ($files as $path) {
            $stream = $disk->readStream($path);

            // Deleted after the list was taken.
            if ($stream === null) {
                continue;
            }

            try {
                $zip->addFileFromStream(fileName: $path, stream: $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        $zip->finish();
    }
}
