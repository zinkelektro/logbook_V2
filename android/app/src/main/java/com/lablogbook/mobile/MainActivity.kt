package com.lablogbook.mobile

import android.app.Activity
import android.app.DownloadManager
import android.content.Context
import android.net.Uri
import android.os.Bundle
import android.os.Message
import android.view.View
import android.webkit.CookieManager
import android.webkit.DownloadListener
import android.webkit.SslErrorHandler
import android.net.http.SslError
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Button
import android.widget.Toast
import android.app.AlertDialog
import android.content.Intent
import android.provider.Settings
import com.google.zxing.integration.android.IntentIntegrator
import org.json.JSONObject
import android.print.PrintManager

class MainActivity : Activity() {
    private lateinit var web: WebView
    private var scanPage: String? = null
    private val prefs by lazy { getSharedPreferences("lab-logbook", Context.MODE_PRIVATE) }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        web = WebView(this)
        setContentView(web)
        web.settings.javaScriptEnabled = true
        web.settings.userAgentString = web.settings.userAgentString + " LabLogbookNativeQR/2"
        web.settings.domStorageEnabled = true
        web.settings.databaseEnabled = true
        web.settings.loadsImagesAutomatically = true
        web.settings.javaScriptCanOpenWindowsAutomatically = true
        web.settings.setSupportMultipleWindows(true)
        web.settings.allowFileAccess = false
        web.settings.allowContentAccess = true
        CookieManager.getInstance().setAcceptCookie(true)
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, false)

        web.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView?, request: WebResourceRequest?): Boolean {
                val uri = request?.url ?: return false
                if (uri.scheme == "lablogbook") {
                    if (request.isForMainFrame && request.hasGesture()) {
                        if (uri.host == "scan" && trustedPage("logbook.php")) {
                            scanPage = web.url
                            IntentIntegrator(this@MainActivity)
                                .setDesiredBarcodeFormats(IntentIntegrator.QR_CODE, IntentIntegrator.CODE_128, IntentIntegrator.CODE_39)
                                .setPrompt("Arahkan kamera ke kode alat")
                                .setBeepEnabled(true)
                                .setOrientationLocked(false)
                                .initiateScan()
                        } else if (uri.host == "print" && trustedPage("qr_alat.php")) {
                            val manager = getSystemService(Context.PRINT_SERVICE) as PrintManager
                            manager.print("Label QR Alat", web.createPrintDocumentAdapter("Label QR Alat"), null)
                        }
                    }
                    return true
                }
                return if (uri.scheme == "http" || uri.scheme == "https") false else {
                    try { startActivity(Intent(Intent.ACTION_VIEW, uri)) } catch (_: Exception) {}
                    true
                }
            }
            override fun onReceivedSslError(view: WebView?, handler: SslErrorHandler?, error: SslError?) {
                handler?.cancel() // Never bypass certificate validation.
            }
        }
        web.webChromeClient = object : WebChromeClient() {
            override fun onCreateWindow(view: WebView?, isDialog: Boolean, isUserGesture: Boolean, resultMsg: Message?): Boolean {
                val transport = resultMsg?.obj as? WebView.WebViewTransport ?: return false
                transport.webView = web
                resultMsg.sendToTarget()
                return true
            }
        }
        web.setDownloadListener(DownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            try {
                val request = DownloadManager.Request(Uri.parse(url))
                    .addRequestHeader("Cookie", CookieManager.getInstance().getCookie(url) ?: "")
                    .addRequestHeader("User-Agent", userAgent)
                    .setMimeType(mimeType)
                    .setTitle("Lab_Logbook - unduhan")
                    .setDescription("Mengunduh laporan atau file")
                    .setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    .setDestinationInExternalPublicDir(android.os.Environment.DIRECTORY_DOWNLOADS, URLUtilName.fileName(contentDisposition, url))
                (getSystemService(DOWNLOAD_SERVICE) as DownloadManager).enqueue(request)
                Toast.makeText(this, "Unduhan dimulai. Periksa folder Download.", Toast.LENGTH_LONG).show()
            } catch (e: Exception) {
                Toast.makeText(this, "Unduhan gagal: ${e.message}", Toast.LENGTH_LONG).show()
            }
        })
        web.setOnLongClickListener {
            val hit = web.hitTestResult
            if (hit.type == WebView.HitTestResult.SRC_ANCHOR_TYPE || hit.type == WebView.HitTestResult.SRC_IMAGE_ANCHOR_TYPE) {
                val url = hit.extra
                if (!url.isNullOrBlank()) {
                    AlertDialog.Builder(this).setItems(arrayOf("Buka tautan", "Salin alamat")) { _, which ->
                        if (which == 0) web.loadUrl(url)
                        else { val clip = getSystemService(CLIPBOARD_SERVICE) as android.content.ClipboardManager; clip.setPrimaryClip(android.content.ClipData.newPlainText("URL", url)) }
                    }.show()
                    true
                } else false
            } else false
        }
        val configured = prefs.getString("server_url", null)
        if (configured.isNullOrBlank()) showServerDialog() else web.loadUrl(configured)
    }

    // Restrict native commands/results to the configured HTTPS origin and app path.
    private fun trustedPage(file: String): Boolean {
        val base = Uri.parse(prefs.getString("server_url", "") ?: "")
        val page = Uri.parse(web.url ?: "")
        val basePath = (base.path ?: "").trimEnd('/')
        return base.scheme == "https" && page.scheme == "https" &&
            !base.host.isNullOrBlank() && base.host.equals(page.host, ignoreCase = true) &&
            (if (base.port == -1) 443 else base.port) == (if (page.port == -1) 443 else page.port) &&
            page.path == "$basePath/$file"
    }

    @Deprecated("Activity result API retained for compatibility with the existing Activity and ZXing IntentIntegrator")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        val result = IntentIntegrator.parseActivityResult(requestCode, resultCode, data)
        if (result == null) {
            super.onActivityResult(requestCode, resultCode, data)
            return
        }
        val originalPage = scanPage
        scanPage = null
        if (originalPage == null || web.url != originalPage || !trustedPage("logbook.php")) return
        val code = result.contents
        if (code.isNullOrBlank()) {
            Toast.makeText(this, "Scan dibatalkan atau kamera tidak tersedia.", Toast.LENGTH_SHORT).show()
            return
        }
        if (code.length > 160) {
            Toast.makeText(this, "Kode tidak sesuai format inventaris.", Toast.LENGTH_SHORT).show()
            return
        }
        val quoted = JSONObject.quote(code).replace("\u2028", "\\u2028").replace("\u2029", "\\u2029")
        web.evaluateJavascript("window.labApplyScannedCode && window.labApplyScannedCode($quoted)", null)
    }

    private fun showServerDialog() {
        val input = EditText(this)
        input.hint = "https://domain-lab-anda.example"
        input.setText(prefs.getString("server_url", "https://logbook.balaibijak.my.id"))
        AlertDialog.Builder(this)
            .setTitle("Alamat server Lab_Logbook")
            .setMessage("Masukkan URL dashboard PHP yang sudah berjalan di server. Gunakan HTTPS.")
            .setView(input)
            .setCancelable(false)
            .setPositiveButton("Simpan") { _, _ ->
                var url = input.text.toString().trim().trimEnd('/')
                if (!url.startsWith("https://")) {
                    Toast.makeText(this, "Gunakan alamat HTTPS yang valid.", Toast.LENGTH_LONG).show()
                    showServerDialog()
                } else {
                    prefs.edit().putString("server_url", url).apply()
                    web.loadUrl(url)
                }
            }
            .setNeutralButton("Bantuan") { _, _ ->
                Toast.makeText(this, "URL adalah alamat website Lab_Logbook di Cloudflare/server Anda.", Toast.LENGTH_LONG).show()
                showServerDialog()
            }.show()
    }

    override fun onBackPressed() {
        if (::web.isInitialized && web.canGoBack()) web.goBack() else super.onBackPressed()
    }
}

private object URLUtilName {
    fun fileName(contentDisposition: String?, url: String): String {
        val fromHeader = android.webkit.URLUtil.guessFileName(url, contentDisposition, null)
        return fromHeader.ifBlank { "lab-logbook-download" }
    }
}
