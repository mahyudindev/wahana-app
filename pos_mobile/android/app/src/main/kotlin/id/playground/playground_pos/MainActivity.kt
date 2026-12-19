package id.playground.playground_pos

import android.Manifest
import android.annotation.SuppressLint
import android.bluetooth.BluetoothAdapter
import android.bluetooth.BluetoothManager
import android.bluetooth.BluetoothSocket
import android.content.Context
import android.content.pm.PackageManager
import android.nfc.NfcAdapter
import android.nfc.Tag
import android.os.Build
import android.os.Bundle
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.util.UUID
import java.util.concurrent.Executors

class MainActivity : FlutterActivity() {
    private val nfcChannelName = "id.playground.pos/nfc"
    private val printerChannelName = "id.playground.pos/printer"
    private val sppUuid: UUID = UUID.fromString("00001101-0000-1000-8000-00805F9B34FB")
    private val btRequestCode = 9031

    private var nfcChannel: MethodChannel? = null
    private var nfcAdapter: NfcAdapter? = null
    private var pendingPermResult: MethodChannel.Result? = null
    private val ioExecutor = Executors.newSingleThreadExecutor()

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        nfcAdapter = NfcAdapter.getDefaultAdapter(this)

        nfcChannel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, nfcChannelName).apply {
            setMethodCallHandler { call, result ->
                when (call.method) {
                    "getStatus" -> {
                        result.success(
                            mapOf(
                                "available" to (nfcAdapter != null),
                                "enabled" to (nfcAdapter?.isEnabled == true)
                            )
                        )
                    }
                    "startReader" -> {
                        enableNfcReader()
                        result.success(true)
                    }
                    "stopReader" -> {
                        nfcAdapter?.disableReaderMode(this@MainActivity)
                        result.success(true)
                    }
                    else -> result.notImplemented()
                }
            }
        }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, printerChannelName).setMethodCallHandler { call, result ->
            when (call.method) {
                "getStatus" -> {
                    val adapter = bluetoothAdapter()
                    result.success(
                        mapOf(
                            "bluetoothAvailable" to (adapter != null),
                            "bluetoothEnabled" to (adapter?.isEnabled == true),
                            "permissionGranted" to hasBluetoothPermission(),
                            "connected" to (adapter?.isEnabled == true && hasBluetoothPermission())
                        )
                    )
                }
                "requestBluetoothPermission" -> requestBtPermission(result)
                "getBondedDevices" -> handleGetBondedDevices(result)
                "testBluetoothConnection" -> {
                    val address = call.argument<String>("address")
                    if (address.isNullOrBlank()) {
                        result.success(mapOf("ok" to false, "message" to "Alamat MAC Bluetooth belum dipilih."))
                    } else {
                        testBluetoothSocket(address, result)
                    }
                }
                "printEscPosBytes" -> {
                    val mode = call.argument<String>("mode") ?: "bluetooth"
                    val address = call.argument<String>("address")
                    val bytes = call.argument<ByteArray>("bytes")
                    handlePrint(mode, address, bytes, result)
                }
                else -> result.notImplemented()
            }
        }
    }

    private fun bluetoothAdapter(): BluetoothAdapter? {
        val manager = getSystemService(Context.BLUETOOTH_SERVICE) as? BluetoothManager
        return manager?.adapter
    }

    private fun hasBluetoothPermission(): Boolean {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            return ContextCompat.checkSelfPermission(this, Manifest.permission.BLUETOOTH_CONNECT) ==
                PackageManager.PERMISSION_GRANTED
        }
        return true
    }

    private fun requestBtPermission(result: MethodChannel.Result) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S || hasBluetoothPermission()) {
            result.success(true)
            return
        }
        pendingPermResult = result
        ActivityCompat.requestPermissions(
            this,
            arrayOf(Manifest.permission.BLUETOOTH_CONNECT, Manifest.permission.BLUETOOTH_SCAN),
            btRequestCode
        )
    }

    override fun onRequestPermissionsResult(
        requestCode: Int,
        permissions: Array<out String>,
        grantResults: IntArray
    ) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == btRequestCode) {
            val granted = grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED
            pendingPermResult?.success(granted)
            pendingPermResult = null
        }
    }

    @SuppressLint("MissingPermission")
    private fun handleGetBondedDevices(result: MethodChannel.Result) {
        val adapter = bluetoothAdapter()
        if (adapter == null) {
            result.success(emptyList<Map<String, String>>())
            return
        }
        if (!hasBluetoothPermission()) {
            result.error("PERMISSION_DENIED", "Izin Bluetooth Connect belum diberikan.", null)
            return
        }
        val list = adapter.bondedDevices.map { dev ->
            mapOf(
                "name" to (dev.name ?: "Bluetooth Printer"),
                "address" to dev.address
            )
        }.sortedBy { it["name"] }
        result.success(list)
    }

    @SuppressLint("MissingPermission")
    private fun testBluetoothSocket(address: String, result: MethodChannel.Result) {
        val adapter = bluetoothAdapter()
        if (adapter == null || !adapter.isEnabled) {
            result.success(mapOf("ok" to false, "message" to "Bluetooth perangkat sedang mati."))
            return
        }
        if (!hasBluetoothPermission()) {
            result.success(mapOf("ok" to false, "message" to "Izin Bluetooth Connect belum diberikan."))
            return
        }
        ioExecutor.execute {
            var socket: BluetoothSocket? = null
            try {
                val device = adapter.getRemoteDevice(address)
                socket = device.createRfcommSocketToServiceRecord(sppUuid)
                adapter.cancelDiscovery()
                socket.connect()
                runOnUiThread {
                    result.success(mapOf("ok" to true, "message" to "Terhubung ke printer ${device.name ?: address}."))
                }
            } catch (e: Exception) {
                runOnUiThread {
                    result.success(mapOf("ok" to false, "message" to "Gagal koneksi Bluetooth: ${e.message}"))
                }
            } finally {
                try {
                    socket?.close()
                } catch (_: Exception) {
                }
            }
        }
    }

    @SuppressLint("MissingPermission")
    private fun handlePrint(
        mode: String,
        address: String?,
        bytes: ByteArray?,
        result: MethodChannel.Result
    ) {
        if (mode == "none") {
            result.success(mapOf("printed" to false, "reason" to "PREVIEW_ONLY"))
            return
        }
        if (mode == "mpos332") {
            result.success(mapOf("printed" to false, "reason" to "MPOS332_SDK_NOT_BOUND"))
            return
        }
        if (address.isNullOrBlank() || bytes == null || bytes.isEmpty()) {
            result.success(mapOf("printed" to false, "reason" to "PRINTER_NOT_CONFIGURED"))
            return
        }
        val adapter = bluetoothAdapter()
        if (adapter == null || !adapter.isEnabled) {
            result.success(mapOf("printed" to false, "reason" to "BLUETOOTH_DISABLED"))
            return
        }
        if (!hasBluetoothPermission()) {
            result.success(mapOf("printed" to false, "reason" to "BLUETOOTH_PERMISSION_DENIED"))
            return
        }

        ioExecutor.execute {
            var socket: BluetoothSocket? = null
            try {
                val device = adapter.getRemoteDevice(address)
                socket = device.createRfcommSocketToServiceRecord(sppUuid)
                adapter.cancelDiscovery()
                socket.connect()
                val out = socket.outputStream
                out.write(bytes)
                out.flush()
                Thread.sleep(300)
                runOnUiThread {
                    result.success(mapOf("printed" to true, "reason" to "OK"))
                }
            } catch (e: Exception) {
                runOnUiThread {
                    result.success(mapOf("printed" to false, "reason" to "BT_ERROR: ${e.message}"))
                }
            } finally {
                try {
                    socket?.close()
                } catch (_: Exception) {
                }
            }
        }
    }

    private fun enableNfcReader() {
        val adapter = nfcAdapter ?: return
        val flags = NfcAdapter.FLAG_READER_NFC_A or
            NfcAdapter.FLAG_READER_NFC_B or
            NfcAdapter.FLAG_READER_SKIP_NDEF_CHECK
        adapter.enableReaderMode(this, { tag: Tag ->
            val uidHex = tag.id.joinToString("") { "%02X".format(it) }
            runOnUiThread {
                nfcChannel?.invokeMethod("onTagDiscovered", mapOf("uid" to uidHex))
            }
        }, flags, Bundle())
    }

    override fun onPause() {
        super.onPause()
        nfcAdapter?.disableReaderMode(this)
    }

    override fun onDestroy() {
        ioExecutor.shutdownNow()
        super.onDestroy()
    }
}
