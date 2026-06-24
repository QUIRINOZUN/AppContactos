package com.example.practicafinal_contactos

import android.app.Activity
import android.app.ProgressDialog
import android.content.Intent
import android.graphics.Bitmap
import android.net.Uri
import android.os.Bundle
import android.provider.MediaStore
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import com.android.volley.Request
import com.android.volley.toolbox.JsonObjectRequest
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.squareup.picasso.Picasso
import de.hdodenhof.circleimageview.CircleImageView
import org.json.JSONObject
import java.io.ByteArrayOutputStream
import java.io.IOException

class RegistroContactoActivity : AppCompatActivity() {

    private lateinit var etNombre: EditText
    private lateinit var etDireccion: EditText
    private lateinit var etTelefono: EditText
    private lateinit var etCorreo: EditText
    private lateinit var ivFoto: CircleImageView
    private lateinit var btnSeleccionarFoto: Button
    private lateinit var btnGuardar: Button

    private lateinit var usuario: String
    private lateinit var progressDialog: ProgressDialog

    private val PICK_IMAGE_REQUEST = 1
    private var imagenUrl: String = ""
    private var bitmapImagen: Bitmap? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_registro_contacto)

        usuario = intent.getStringExtra("usuario") ?: ""

        inicializarVistas()
        configurarEventos()
    }

    private fun inicializarVistas() {
        etNombre = findViewById(R.id.etNombre)
        etDireccion = findViewById(R.id.etDireccion)
        etTelefono = findViewById(R.id.etTelefono)
        etCorreo = findViewById(R.id.etCorreo)
        ivFoto = findViewById(R.id.ivFoto)
        btnSeleccionarFoto = findViewById(R.id.btnSeleccionarFoto)
        btnGuardar = findViewById(R.id.btnGuardar)

        progressDialog = ProgressDialog(this)
        progressDialog.setMessage("Por favor espere...")
        progressDialog.setCancelable(false)
    }

    private fun configurarEventos() {
        btnSeleccionarFoto.setOnClickListener {
            seleccionarImagen()
        }

        btnGuardar.setOnClickListener {
            if (validarCampos()) {
                if (bitmapImagen != null) {
                    subirImagenAImgBB()
                } else {
                    guardarContacto("")
                }
            }
        }
    }

    private fun seleccionarImagen() {
        val intent = Intent()
        intent.type = "image/*"
        intent.action = Intent.ACTION_GET_CONTENT
        startActivityForResult(Intent.createChooser(intent, "Seleccionar imagen"), PICK_IMAGE_REQUEST)
    }

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)

        if (requestCode == PICK_IMAGE_REQUEST && resultCode == Activity.RESULT_OK && data != null && data.data != null) {
            val uri: Uri = data.data!!
            try {
                bitmapImagen = MediaStore.Images.Media.getBitmap(contentResolver, uri)
                ivFoto.setImageBitmap(bitmapImagen)
                imagenUrl = ""
                Toast.makeText(this, "Imagen seleccionada", Toast.LENGTH_SHORT).show()
            } catch (e: IOException) {
                e.printStackTrace()
                Toast.makeText(this, "Error al cargar la imagen", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun bitmapToBase64(bitmap: Bitmap): String {
        val outputStream = ByteArrayOutputStream()
        bitmap.compress(Bitmap.CompressFormat.JPEG, 85, outputStream)
        val byteArray = outputStream.toByteArray()
        return android.util.Base64.encodeToString(byteArray, android.util.Base64.NO_WRAP)
    }

    private fun subirImagenAImgBB() {
        if (bitmapImagen == null) {
            Toast.makeText(this, "No hay imagen seleccionada", Toast.LENGTH_SHORT).show()
            return
        }

        progressDialog.setMessage("Subiendo imagen...")
        progressDialog.show()

        val queue = Volley.newRequestQueue(this)
        val imageBase64 = bitmapToBase64(bitmapImagen!!)

        val request = object : StringRequest(
            Method.POST,
            Config.IMGBB_UPLOAD_URL,
            { response ->
                try {
                    val jsonResponse = JSONObject(response)
                    if (jsonResponse.getBoolean("success")) {
                        val data = jsonResponse.getJSONObject("data")
                        imagenUrl = data.getString("url")

                        progressDialog.dismiss()
                        Toast.makeText(this, "Imagen subida exitosamente", Toast.LENGTH_SHORT).show()
                        guardarContacto(imagenUrl)
                    } else {
                        progressDialog.dismiss()
                        Toast.makeText(this, "Error al subir imagen", Toast.LENGTH_SHORT).show()
                    }
                } catch (e: Exception) {
                    progressDialog.dismiss()
                    Toast.makeText(this, "Error al procesar respuesta: ${e.message}", Toast.LENGTH_SHORT).show()
                }
            },
            { error ->
                progressDialog.dismiss()
                Toast.makeText(this, "Error de conexión: ${error.message}", Toast.LENGTH_SHORT).show()
            }
        ) {
            override fun getParams(): MutableMap<String, String> {
                val params = HashMap<String, String>()
                params["key"] = Config.IMGBB_API_KEY
                params["image"] = imageBase64
                return params
            }
        }

        queue.add(request)
    }

    private fun validarCampos(): Boolean {
        val nombre = etNombre.text.toString().trim()
        val telefono = etTelefono.text.toString().trim()

        if (nombre.isEmpty()) {
            etNombre.error = "El nombre es requerido"
            etNombre.requestFocus()
            Toast.makeText(this, "El nombre es requerido", Toast.LENGTH_SHORT).show()
            return false
        }

        if (telefono.isEmpty()) {
            etTelefono.error = "El teléfono es requerido"
            etTelefono.requestFocus()
            Toast.makeText(this, "El teléfono es requerido", Toast.LENGTH_SHORT).show()
            return false
        }

        return true
    }

    private fun guardarContacto(urlImagen: String) {
        progressDialog.setMessage("Guardando contacto...")
        progressDialog.show()

        val queue = Volley.newRequestQueue(this)
        val jsonObject = JSONObject().apply {
            put("nombre", etNombre.text.toString().trim())
            put("direccion", etDireccion.text.toString().trim())
            put("telefono", etTelefono.text.toString().trim())
            put("correo", etCorreo.text.toString().trim())
            put("imagen", urlImagen)
            put("usuario", usuario)
        }

        val request = JsonObjectRequest(
            Request.Method.POST,
            "${Config.URL}guardar_contacto.php",
            jsonObject,
            { response ->
                progressDialog.dismiss()
                if (response.getBoolean("success")) {
                    Toast.makeText(this, "Contacto guardado exitosamente", Toast.LENGTH_SHORT).show()
                    limpiarCampos()
                } else {
                    Toast.makeText(this, response.getString("message"), Toast.LENGTH_SHORT).show()
                }
            },
            { error ->
                progressDialog.dismiss()
                Toast.makeText(this, "Error: ${error.message}", Toast.LENGTH_SHORT).show()
            }
        )

        queue.add(request)
    }

    private fun limpiarCampos() {
        etNombre.text.clear()
        etDireccion.text.clear()
        etTelefono.text.clear()
        etCorreo.text.clear()
        ivFoto.setImageResource(R.drawable.ic_user)
        imagenUrl = ""
        bitmapImagen = null
    }
}