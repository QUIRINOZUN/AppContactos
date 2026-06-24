package com.example.practicafinal_contactos

import android.app.Activity
import android.content.Intent
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.ImageView
import android.widget.PopupMenu
import android.widget.TextView
import android.widget.Toast
import androidx.recyclerview.widget.RecyclerView
import com.squareup.picasso.Picasso
import de.hdodenhof.circleimageview.CircleImageView

class ContactoAdapter(private val contactos: List<Contacto>, private val activity: Activity) :
    RecyclerView.Adapter<ContactoAdapter.ContactoViewHolder>() {

    class ContactoViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val cardContacto: com.google.android.material.card.MaterialCardView = itemView.findViewById(R.id.cardContacto)
        val ivFoto: CircleImageView = itemView.findViewById(R.id.ivFotoContacto)
        val tvNombre: TextView = itemView.findViewById(R.id.tvNombreContacto)
        val tvTelefono: TextView = itemView.findViewById(R.id.tvTelefonoContacto)
        val tvCorreo: TextView = itemView.findViewById(R.id.tvCorreoContacto)
        val ivOpciones: ImageView = itemView.findViewById(R.id.ivOpciones)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ContactoViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_contacto, parent, false)
        return ContactoViewHolder(view)
    }

    override fun onBindViewHolder(holder: ContactoViewHolder, position: Int) {
        val contacto = contactos[position]

        holder.tvNombre.text = contacto.nombre
        holder.tvTelefono.text = contacto.telefono
        holder.tvCorreo.text = if (contacto.correo.isNotEmpty()) contacto.correo else "Sin correo"

        // Cargar imagen desde URL usando Picasso
        if (contacto.imagen.isNotEmpty()) {
            Picasso.get()
                .load(contacto.imagen)
                .placeholder(R.drawable.ic_default_contact)
                .error(R.drawable.ic_default_contact)
                .into(holder.ivFoto)
        } else {
            holder.ivFoto.setImageResource(R.drawable.ic_default_contact)
        }

        // Configurar click en la card principal (si necesitas mantener funcionalidad)
        holder.cardContacto.setOnClickListener {
            Toast.makeText(activity, "Contacto: ${contacto.nombre}", Toast.LENGTH_SHORT).show()
        }

        // Configurar menú de opciones
        holder.ivOpciones.setOnClickListener { view ->
            mostrarMenuOpciones(view, contacto)
        }
    }

    private fun mostrarMenuOpciones(view: View, contacto: Contacto) {
        val popupMenu = PopupMenu(activity, view)
        popupMenu.menuInflater.inflate(R.menu.menu_contacto_opciones, popupMenu.menu)

        popupMenu.setOnMenuItemClickListener { menuItem ->
            when (menuItem.itemId) {
                R.id.menu_modificar -> {
                    // Abrir actividad de modificación
                    val intent = Intent(activity, ModificarContactoActivity::class.java)
                    intent.putExtra("CONTACTO", contacto)
                    activity.startActivity(intent)
                    true
                }
                else -> false
            }
        }

        popupMenu.show()
    }

    override fun getItemCount(): Int = contactos.size
}