package com.example.practicafinal_contactos

import android.app.Activity
import android.app.ProgressDialog
import android.content.Intent
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import android.os.Bundle
import android.provider.MediaStore
import android.view.View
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

class ModificarContactoActivity : AppCompatActivity() {

    private lateinit var etNombre: EditText
    private lateinit var etDireccion: EditText
    private lateinit var etTelefono: EditText
    private lateinit var etCorreo: EditText
    private lateinit var ivFoto: CircleImageView
    private lateinit var btnSeleccionarFoto: Button
    private lateinit var btnGuardar: Button
    private lateinit var btnEliminar: Button
    private lateinit var tvTitulo: TextView
    private lateinit var btnQuitarFoto: Button
    private lateinit var tvImagenCambiada: TextView

    private lateinit var progressDialog: ProgressDialog
    private lateinit var usuario: String
    private lateinit var contacto: Contacto

    private val PICK_IMAGE_REQUEST = 1
    private var imagenUrl: String = ""
    private var bitmapImagen: Bitmap? = null
    private var imagenCambiada: Boolean = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_modificar_contacto)

        // Obtener datos del contacto
        contacto = intent.getSerializableExtra("CONTACTO") as Contacto
        usuario = contacto.usuario

        inicializarVistas()
        cargarDatosContacto()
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
        btnEliminar = findViewById(R.id.btnEliminar)
        tvTitulo = findViewById(R.id.tvTitulo)
        btnQuitarFoto = findViewById(R.id.btnQuitarFoto)
        tvImagenCambiada = findViewById(R.id.tvImagenCambiada)

        progressDialog = ProgressDialog(this)
        progressDialog.setMessage("Por favor espere...")
        progressDialog.setCancelable(false)
    }

    private fun cargarDatosContacto() {
        tvTitulo.text = "Modificar Contacto: ${contacto.nombre}"

        etNombre.setText(contacto.nombre)
        etDireccion.setText(contacto.direccion)
        etTelefono.setText(contacto.telefono)
        etCorreo.setText(contacto.correo)

        // Guardar la URL original de la imagen
        imagenUrl = contacto.imagen

        // Cargar imagen actual si existe
        if (contacto.imagen.isNotEmpty() && contacto.imagen.startsWith("http")) {
            Picasso.get()
                .load(contacto.imagen)
                .placeholder(R.drawable.ic_default_contact)
                .error(R.drawable.ic_default_contact)
                .into(ivFoto)
        } else {
            ivFoto.setImageResource(R.drawable.ic_default_contact)
        }

        // Inicializar estado del indicador de imagen cambiada
        tvImagenCambiada.visibility = View.GONE
    }

    private fun configurarEventos() {
        btnSeleccionarFoto.setOnClickListener {
            seleccionarImagen()
        }

        btnQuitarFoto.setOnClickListener {
            // Quitar la imagen
            ivFoto.setImageResource(R.drawable.ic_default_contact)
            bitmapImagen = null
            imagenCambiada = true
            tvImagenCambiada.visibility = View.VISIBLE
            Toast.makeText(this, "Imagen eliminada (se guardará sin imagen)", Toast.LENGTH_SHORT).show()
        }

        btnGuardar.setOnClickListener {
            if (validarCampos()) {
                if (imagenCambiada) {
                    // Si la imagen cambió, subir nueva imagen primero
                    if (bitmapImagen != null) {
                        // Si hay una imagen nueva, subirla
                        subirImagenAImgBB()
                    } else {
                        // Si el usuario quitó la imagen (dejarla vacía)
                        actualizarContacto("")
                    }
                } else {
                    // Si la imagen no cambió, usar la URL original
                    actualizarContacto(imagenUrl)
                }
            }
        }

        btnEliminar.setOnClickListener {
            eliminarContacto()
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
                // Reducir el tamaño de la imagen para evitar problemas de memoria
                bitmapImagen = redimensionarImagenDesdeUri(uri, 800, 800)
                ivFoto.setImageBitmap(bitmapImagen)
                imagenCambiada = true
                tvImagenCambiada.visibility = View.VISIBLE
                Toast.makeText(this, "Imagen seleccionada para cambiar", Toast.LENGTH_SHORT).show()
            } catch (e: IOException) {
                e.printStackTrace()
                Toast.makeText(this, "Error al cargar la imagen", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun redimensionarImagenDesdeUri(uri: Uri, maxWidth: Int, maxHeight: Int): Bitmap {
        val inputStream = contentResolver.openInputStream(uri)
        val options = BitmapFactory.Options()
        options.inJustDecodeBounds = true
        BitmapFactory.decodeStream(inputStream, null, options)
        inputStream?.close()

        // Calcular el tamaño de muestra
        options.inSampleSize = calcularInSampleSize(options, maxWidth, maxHeight)
        options.inJustDecodeBounds = false

        val inputStream2 = contentResolver.openInputStream(uri)
        val bitmap = BitmapFactory.decodeStream(inputStream2, null, options)
        inputStream2?.close()

        return bitmap ?: throw IOException("No se pudo cargar la imagen")
    }

    private fun calcularInSampleSize(options: BitmapFactory.Options, reqWidth: Int, reqHeight: Int): Int {
        val height = options.outHeight
        val width = options.outWidth
        var inSampleSize = 1

        if (height > reqHeight || width > reqWidth) {
            val halfHeight = height / 2
            val halfWidth = width / 2

            while (halfHeight / inSampleSize >= reqHeight && halfWidth / inSampleSize >= reqWidth) {
                inSampleSize *= 2
            }
        }
        return inSampleSize
    }

    private fun bitmapToBase64(bitmap: Bitmap): String? {
        return try {
            val outputStream = ByteArrayOutputStream()
            // Comprimir imagen con calidad del 70% para reducir tamaño
            bitmap.compress(Bitmap.CompressFormat.JPEG, 70, outputStream)
            val byteArray = outputStream.toByteArray()
            android.util.Base64.encodeToString(byteArray, android.util.Base64.NO_WRAP)
        } catch (e: Exception) {
            e.printStackTrace()
            null
        }
    }

    private fun subirImagenAImgBB() {
        if (bitmapImagen == null) {
            Toast.makeText(this, "No hay imagen seleccionada", Toast.LENGTH_SHORT).show()
            return
        }

        val imageBase64 = bitmapToBase64(bitmapImagen!!)
        if (imageBase64 == null) {
            Toast.makeText(this, "Error al procesar la imagen", Toast.LENGTH_SHORT).show()
            return
        }

        progressDialog.setMessage("Subiendo imagen nueva...")
        progressDialog.show()

        val queue = Volley.newRequestQueue(this)

        val request = object : StringRequest(
            Method.POST,
            Config.IMGBB_UPLOAD_URL,
            { response ->
                try {
                    val jsonResponse = JSONObject(response)
                    if (jsonResponse.getBoolean("success")) {
                        val data = jsonResponse.getJSONObject("data")
                        // Guardar la nueva URL de la imagen
                        imagenUrl = data.getString("url")

                        progressDialog.dismiss()
                        Toast.makeText(this, "Nueva imagen subida exitosamente", Toast.LENGTH_SHORT).show()
                        // Actualizar contacto con la nueva URL
                        actualizarContacto(imagenUrl)
                    } else {
                        progressDialog.dismiss()
                        val errorMsg = jsonResponse.optString("error", "Error desconocido")
                        Toast.makeText(this, "Error al subir imagen: $errorMsg", Toast.LENGTH_SHORT).show()
                    }
                } catch (e: Exception) {
                    progressDialog.dismiss()
                    Toast.makeText(this, "Error al procesar respuesta: ${e.message}", Toast.LENGTH_SHORT).show()
                }
            },
            { error ->
                progressDialog.dismiss()
                val errorMsg = if (error.networkResponse != null) {
                    "Error ${error.networkResponse.statusCode}"
                } else {
                    error.message ?: "Error de conexión"
                }
                Toast.makeText(this, "Error de conexión: $errorMsg", Toast.LENGTH_SHORT).show()
            }
        ) {
            override fun getParams(): MutableMap<String, String> {
                val params = HashMap<String, String>()
                params["key"] = Config.IMGBB_API_KEY
                params["image"] = imageBase64!!
                return params
            }

            override fun getHeaders(): MutableMap<String, String> {
                val headers = HashMap<String, String>()
                headers["Content-Type"] = "application/x-www-form-urlencoded"
                return headers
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

    private fun actualizarContacto(urlImagen: String) {
        progressDialog.setMessage("Actualizando contacto...")
        progressDialog.show()

        val queue = Volley.newRequestQueue(this)
        val jsonObject = JSONObject().apply {
            put("codigo", contacto.codigo)
            put("nombre", etNombre.text.toString().trim())
            put("direccion", etDireccion.text.toString().trim())
            put("telefono", etTelefono.text.toString().trim())
            put("correo", etCorreo.text.toString().trim())
            put("imagen", urlImagen)
            put("usuario", usuario)
        }

        val request = JsonObjectRequest(
            Request.Method.POST,
            "${Config.URL}actualizar_contacto.php",
            jsonObject,
            { response ->
                progressDialog.dismiss()
                if (response.getBoolean("success")) {
                    Toast.makeText(this, "Contacto actualizado exitosamente", Toast.LENGTH_SHORT).show()
                    finish()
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

    private fun eliminarContacto() {
        progressDialog.setMessage("Eliminando contacto...")
        progressDialog.show()

        val queue = Volley.newRequestQueue(this)
        val jsonObject = JSONObject().apply {
            put("codigo", contacto.codigo)
            put("usuario", usuario)
        }

        val request = JsonObjectRequest(
            Request.Method.POST,
            "${Config.URL}eliminar_contacto.php",
            jsonObject,
            { response ->
                progressDialog.dismiss()
                if (response.getBoolean("success")) {
                    Toast.makeText(this, "Contacto eliminado exitosamente", Toast.LENGTH_SHORT).show()
                    finish()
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
}