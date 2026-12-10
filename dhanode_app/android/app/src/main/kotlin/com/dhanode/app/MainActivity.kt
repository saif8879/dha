package com.dhanode.app

import android.app.DownloadManager
import android.content.Context
import android.graphics.Bitmap
import android.media.MediaMetadataRetriever
import android.net.Uri
import android.provider.MediaStore
import android.util.Base64
import android.os.Environment
import io.flutter.embedding.android.FlutterFragmentActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.ByteArrayOutputStream

class MainActivity : FlutterFragmentActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "com.dhanode.ai/downloads")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "saveImage" -> saveImage(
                        call.argument("base64"),
                        call.argument<String>("fileName") ?: "whatsapp-image.jpg",
                        call.argument<String>("mimeType") ?: "image/jpeg",
                        result
                    )
                    "downloadImage" -> downloadFile(
                        call.argument("url"),
                        call.argument<String>("fileName") ?: "dhanode-image.png",
                        call.argument<String>("mimeType") ?: "image/png",
                        Environment.DIRECTORY_PICTURES,
                        "Downloading generated image",
                        result
                    )
                    "downloadVideo" -> downloadVideo(
                        call.argument("url"),
                        call.argument<String>("fileName") ?: "dhanode-video.mp4",
                        result
                    )
                    "videoThumbnail" -> videoThumbnail(call.argument("url"), result)
                    else -> result.notImplemented()
                }
            }
    }

    private fun saveImage(base64: String?, fileName: String, mimeType: String, result: MethodChannel.Result) {
        if (base64.isNullOrBlank()) {
            result.error("INVALID_IMAGE", "Image data is missing.", null)
            return
        }
        try {
            val clean = base64.substringAfter(",")
            val bytes = Base64.decode(clean, Base64.DEFAULT)
            val values = android.content.ContentValues().apply {
                put(MediaStore.Images.Media.DISPLAY_NAME, fileName)
                put(MediaStore.Images.Media.MIME_TYPE, mimeType)
                put(MediaStore.Images.Media.RELATIVE_PATH, Environment.DIRECTORY_PICTURES + "/Dhanode")
                put(MediaStore.Images.Media.IS_PENDING, 1)
            }
            val uri = contentResolver.insert(MediaStore.Images.Media.EXTERNAL_CONTENT_URI, values)
                ?: throw IllegalStateException("Unable to create image file.")
            contentResolver.openOutputStream(uri)?.use { it.write(bytes) }
                ?: throw IllegalStateException("Unable to write image file.")
            values.clear()
            values.put(MediaStore.Images.Media.IS_PENDING, 0)
            contentResolver.update(uri, values, null, null)
            result.success(uri.toString())
        } catch (error: Exception) {
            result.error("SAVE_FAILED", error.message, null)
        }
    }
    private fun downloadFile(
        url: String?,
        fileName: String,
        mimeType: String,
        directory: String,
        description: String,
        result: MethodChannel.Result
    ) {
        if (url.isNullOrBlank()) {
            result.error("INVALID_URL", "Download URL is missing.", null)
            return
        }
        try {
            val request = DownloadManager.Request(Uri.parse(url))
                .setTitle(fileName)
                .setDescription(description)
                .setMimeType(mimeType)
                .setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                .setDestinationInExternalPublicDir(directory, fileName)
                .setAllowedOverMetered(true)
                .setAllowedOverRoaming(true)
            val manager = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
            result.success(manager.enqueue(request))
        } catch (error: Exception) {
            result.error("DOWNLOAD_FAILED", error.message, null)
        }
    }
    private fun downloadVideo(url: String?, fileName: String, result: MethodChannel.Result) {
        if (url.isNullOrBlank()) {
            result.error("INVALID_URL", "Video URL is missing.", null)
            return
        }
        try {
            val request = DownloadManager.Request(Uri.parse(url))
                .setTitle(fileName)
                .setDescription("Downloading generated Dhanode video")
                .setMimeType("video/mp4")
                .setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                .setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                .setAllowedOverMetered(true)
                .setAllowedOverRoaming(true)
            val manager = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
            result.success(manager.enqueue(request))
        } catch (error: Exception) {
            result.error("DOWNLOAD_FAILED", error.message, null)
        }
    }

    private fun videoThumbnail(url: String?, result: MethodChannel.Result) {
        if (url.isNullOrBlank()) {
            result.error("INVALID_URL", "Video URL is missing.", null)
            return
        }
        Thread {
            val retriever = MediaMetadataRetriever()
            try {
                retriever.setDataSource(url, HashMap())
                val frame = retriever.getFrameAtTime(
                    150_000,
                    MediaMetadataRetriever.OPTION_CLOSEST_SYNC
                ) ?: throw IllegalStateException("Video frame is unavailable.")
                val scaled = if (frame.width > 600) {
                    val height = (frame.height * (600f / frame.width)).toInt()
                    Bitmap.createScaledBitmap(frame, 600, height, true)
                } else frame
                val output = ByteArrayOutputStream()
                scaled.compress(Bitmap.CompressFormat.JPEG, 75, output)
                if (scaled !== frame) scaled.recycle()
                frame.recycle()
                runOnUiThread { result.success(output.toByteArray()) }
            } catch (error: Exception) {
                runOnUiThread { result.error("THUMBNAIL_FAILED", error.message, null) }
            } finally {
                retriever.release()
            }
        }.start()
    }
}