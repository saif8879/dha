# Checking generated videos

Every AI marketing video is measured before it is saved: length, size and quality against what the person asked for.
With **Audio OFF** the sound track is taken out, and the video stream is not changed.
A video that does not match is not saved, and no credits are charged.

## Which program does the check

1. **ffprobe and ffmpeg**, when they run on the server. Dhanode looks for them in this order:
   - `FFPROBE_BINARY` and `FFMPEG_BINARY`;
   - the `PATH`;
   - the usual install folders: `/usr/local/bin`, `/usr/bin`, `/bin`, `/opt/homebrew/bin`, `/opt/local/bin`, `/snap/bin` and `/opt/ffmpeg/bin`.

   PHP-FPM, cron and queue workers often get a shorter `PATH` than a login shell, which is why the folders are searched.
2. **The built-in MP4 reader** (`app/Services/AI/Video/Mp4Inspector.php`), when they don't run or can't read the file.
   - It reads MP4 and MOV files directly: length, video size and which tracks there are.
   - For Audio OFF it takes the sound track out of the file and overwrites the sound samples with zeros.
   - It checks that every video byte is unchanged before it returns the file.
   - It does not handle fragmented MP4 or other formats. Such a video fails with "could not be checked", and no credits are charged.

Before this change, a server without a working ffprobe stopped every video with
"Video output verification is unavailable. Please contact support." That message no longer exists.

ffmpeg is still worth installing. It reads more formats, and with Audio OFF it writes a smaller file
(the built-in reader leaves the silenced bytes in place).

## Settings

| Setting | Default | Meaning |
|---|---|---|
| `FFPROBE_BINARY`, `FFMPEG_BINARY` | `ffprobe`, `ffmpeg` | A name or a full path. If it does not run, the PATH and the folders above are searched. |
| `VIDEO_POST_PROCESSING_ENABLED` | `true` | `false` never runs ffmpeg; the built-in reader does every check. |
| `VIDEO_POST_PROCESSING_TIMEOUT` | `180` | Seconds for one ffprobe or ffmpeg run. |

## On the server

```
sudo -u www-data php artisan video:check-tools
```

Use the user that runs the website and the queue worker. It prints the ffprobe and ffmpeg it found, or says that the built-in reader is used.

To install ffmpeg on Ubuntu or Debian, run `sudo apt-get install ffmpeg`. Then restart the queue workers with `php artisan queue:restart`. A worker that is already running remembers what it found when it started.

When the tools are missing or can't read a video, the log has a line starting with "Video check:", giving the reason.
