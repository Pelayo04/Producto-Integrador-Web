// Variable global para saber quién está logueado
let usuarioActualId = null;
// Variable para almacenar el ID del contacto en edición/eliminación
let contactoSeleccionadoId = null;

// ==== LOGIN con BD ====
document.getElementById('loginBtn').addEventListener('click', async () => {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    const error = document.getElementById('loginError');

    try {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo: email, password: password })
        });

        const result = await response.json();

        if (response.ok && result.success) {
            // Guardamos el ID
            usuarioActualId = result.user.id; 
            
            const nombreUser = result.user.nombre;
            const correoUser = result.user.correo;
            // Usamos la foto que viene de la BD o una por defecto si viene null/vacía
            const fotoUser = result.user.foto || 'default-user.jpg'; 

            // === ACTUALIZAR TODAS LAS IMÁGENES DE LA INTERFAZ ===
            const imgNav = document.getElementById('navUserPhoto');
            const imgPerfil = document.getElementById('perfilUserPhoto');
            const imgConfig = document.getElementById('configImgPreview');

            if (imgNav) imgNav.src = fotoUser;
            if (imgPerfil) imgPerfil.src = fotoUser;
            if (imgConfig) imgConfig.src = fotoUser;

            // Actualizar textos
            const spanUser = document.getElementById('userName');
            if(spanUser) spanUser.textContent = nombreUser.split(' ')[0];
            
            document.getElementById('perfilNombre').textContent = nombreUser;
            document.getElementById('perfilCorreo').textContent = correoUser;

            // Pre-llenar inputs de configuración
            document.getElementById('configNombre').value = nombreUser;
            document.getElementById('configCorreo').value = correoUser;
            document.getElementById('configPass').value = ''; 

            error.textContent = "";
            mostrarContactos();
            showInterface('principal');
        } else {
            // Si es incorrecto, muestra un error
            error.textContent = result.message || "Error de inicio de sesión.";
        }
    } catch (e) {
        error.textContent = "Error de conexión con el servidor.";
        console.error("Error en login:", e);
    }
});

// ==== INTERFAZ ====
function showInterface(id) {
    document.querySelectorAll('section').forEach(sec => sec.classList.add('d-none'));
    document.getElementById(id).classList.remove('d-none');
    closeMenu();
}

// ==== MENÚ ====
const menu = document.getElementById('sideMenu');

document.getElementById('menuToggle').addEventListener('click', () => {
    menu.classList.toggle('open');
    document.getElementById('principal').classList.toggle('menu-abierto');
});

function closeMenu() {
    menu.classList.remove('open');
    document.getElementById('principal').classList.remove('menu-abierto');
}


// ==== CONTACTOS - LECTURA (R) de CRUD ====
const contactList = document.getElementById('contactList');

async function mostrarContactos(filtro = "") {
    contactList.innerHTML = "";

    try {
        // Llama al script PHP con el filtro de búsqueda
        const url = filtro ? `api/contactos.php?filtro=${filtro}` : 'api/contactos.php';
        const response = await fetch(url);
        
        if (!response.ok) {
             throw new Error("No se pudieron cargar los contactos.");
        }
        
        const contactos = await response.json();

        if (contactos.length === 0 && filtro) {
            contactList.innerHTML = `<div class="col-12"><p class="text-center mt-4">No se encontraron contactos que coincidan con la búsqueda.</p></div>`;
            return;
        } else if (contactos.length === 0) {
            contactList.innerHTML = `<div class="col-12"><p class="text-center mt-4">Aún no tienes contactos en tu agenda.</p></div>`;
            return;
        }


        contactos.forEach((c) => {
            const card = document.createElement("div");
            card.className = "col-md-3 position-relative";
            
            // Generamos el nombre corto (nombre + primer apellido) y el nombre completo
            const nombreCorto = `${c.nombre} ${c.apellido.split(' ')[0]}`;
            const nombreCompleto = `${c.nombre} ${c.apellido}`;

            card.innerHTML = `
                <input type="checkbox" class="card-select form-check-input" id="sel${c.id}">
                <div class="card">
                    <div class="contact-main mb-2">
                        <img src="${c.imagen}" class="contact-img">
                        <h6 class="fw-bold m-0">${nombreCorto}</h6>
                    </div>
                    <div class="contact-info mt-2">
                        <p class="contact-fullname">${nombreCompleto}</p>
                        <p>${c.telefono}</p>
                        <p class="small">${c.correo}</p>
                        <p class="small text-muted">${c.direccion || 'Sin dirección'}</p>
                    </div>
                    <div class="contact-actions">
                        <img src="icono_Editar.png" width="20" style="cursor:pointer;" 
                            data-bs-toggle="modal" data-bs-target="#modalEditar" data-id="${c.id}"
                            onclick="cargarContactoParaEditar(${c.id}, '${c.nombre}', '${c.apellido}', '${c.telefono}', '${c.correo}', '${c.direccion}', '${c.imagen}')">
                        <img src="icono_eliminar.png" width="20" style="cursor:pointer;" 
                            data-bs-toggle="modal" data-bs-target="#modalEliminar" 
                            onclick="prepararEliminar(${c.id})">
                    </div>
                </div>`;
            contactList.appendChild(card);
        });
    } catch (error) {
        contactList.innerHTML = `<div class="col-12"><p class="text-danger text-center mt-4">Error al obtener los contactos: ${error.message}</p></div>`;
        console.error("Error al cargar contactos:", error);
    }
}


// ==== BUSCADOR ====
document.getElementById('searchInput').addEventListener('input', e => {
    mostrarContactos(e.target.value);
});


// ==== SELECCIÓN (Sin cambios, sigue siendo sólo frontend) ====
let seleccionActiva = false;

function toggleSeleccion() {
    seleccionActiva = !seleccionActiva;
    if (seleccionActiva) contactList.classList.add('seleccion-activa');
    else contactList.classList.remove('seleccion-activa');
    closeMenu();
}


// ==== NUEVO CONTACTO - CREACIÓN (C) de CRUD ====
document.querySelector('#modalAgregar .btn-guardar').addEventListener('click', guardarContacto);

// ==== FUNCIÓN PARA PREVIEW DE IMAGEN ====
function previewImage(input, imgId) {
    // Verifica si hay un archivo seleccionado
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        // Cuando termine de leer el archivo, actualiza la fuente (src) de la imagen
        reader.onload = function(e) {
            document.getElementById(imgId).src = e.target.result;
        }
        
        // Lee el archivo como una URL de datos
        reader.readAsDataURL(input.files[0]);
    }
}

async function guardarContacto() {
    // 1. Obtenemos los valores del HTML
    const nombre = document.getElementById('nombre').value.trim();
    const apellido = document.getElementById('apellido').value.trim();
    const telefono = document.getElementById('telefono').value.trim();
    const correo = document.getElementById('correo').value.trim();
    const direccion = document.getElementById('direccion').value.trim();
    const inputFoto = document.getElementById('inputFotoAgregar'); // Asegúrate de que este ID exista en tu HTML nuevo

    // 2. Validación simple
    if (!nombre || !apellido || !telefono || !correo) {
        alert('Por favor completa los campos obligatorios.');
        return;
    }

    // 3. Creamos el FormData (¡Esto es clave!)
    const formData = new FormData();
    formData.append('accion', 'crear');
    formData.append('nombre', nombre);
    formData.append('apellido', apellido);
    formData.append('telefono', telefono);
    formData.append('correo', correo);
    formData.append('direccion', direccion);
    
    // Si hay foto, la agregamos
    if (inputFoto && inputFoto.files[0]) {
        formData.append('imagen', inputFoto.files[0]);
    }

    try {
        // 4. Enviamos sin headers específicos (el navegador se encarga)
        const response = await fetch('api/contactos.php', {
            method: 'POST', // Siempre POST
            body: formData
        });

        const result = await response.json();

        if (response.ok) {
            mostrarContactos();
            // Limpiamos el formulario
            document.getElementById('nombre').value = '';
            document.getElementById('apellido').value = '';
            document.getElementById('telefono').value = '';
            document.getElementById('correo').value = '';
            document.getElementById('direccion').value = '';
            // Limpiamos la foto y preview
            if(inputFoto) inputFoto.value = '';
            const preview = document.getElementById('imgPreviewAgregar');
            if(preview) preview.src = 'default-user.jpg';

            // Cerramos modal
            const modalAgregar = bootstrap.Modal.getInstance(document.getElementById('modalAgregar'));
            modalAgregar.hide();
        } else {
            console.error('Error del servidor:', result); // Ver en consola
            alert(`Error al guardar: ${result.message}`);
        }
    } catch (e) {
        console.error(e);
        alert("Error de conexión o de código JS.");
    }
}


// ==== EDITAR CONTACTO - ACTUALIZACIÓN (U) de CRUD ====
// Asigna los valores del contacto a los inputs del modal de edición
function cargarContactoParaEditar(id, nombre, apellido, telefono, correo, direccion, imagenActual) {
    contactoSeleccionadoId = id;
    
    // Asignar valores a los inputs (usando los nuevos IDs que sugerí en el HTML)
    document.getElementById('editNombre').value = nombre;
    document.getElementById('editApellido').value = apellido;
    document.getElementById('editTelefono').value = telefono;
    document.getElementById('editCorreo').value = correo;
    document.getElementById('editDireccion').value = direccion === 'null' ? '' : direccion;
    
    // Mostrar la imagen actual del contacto
    const imgPrev = document.getElementById('imgPreviewEditar');
    if (imgPrev) imgPrev.src = imagenActual;
    
    document.getElementById('inputFotoEditar').value = ''; // Limpiar selección previa
}

// Listener para el botón "Guardar" del modal de edición
document.querySelector('#modalEditar .btn-guardar').addEventListener('click', actualizarContacto);

async function actualizarContacto() {
    if (!contactoSeleccionadoId) return;

    // Obtenemos valores de los inputs del modal EDITAR
    const nombre = document.getElementById('editNombre').value.trim();
    const apellido = document.getElementById('editApellido').value.trim();
    const telefono = document.getElementById('editTelefono').value.trim();
    const correo = document.getElementById('editCorreo').value.trim();
    const direccion = document.getElementById('editDireccion').value.trim();
    const inputFoto = document.getElementById('inputFotoEditar');

    const formData = new FormData();
    formData.append('accion', 'editar'); // Le decimos a PHP que es editar
    formData.append('id', contactoSeleccionadoId);
    formData.append('nombre', nombre);
    formData.append('apellido', apellido);
    formData.append('telefono', telefono);
    formData.append('correo', correo);
    formData.append('direccion', direccion);

    if (inputFoto && inputFoto.files[0]) {
        formData.append('imagen', inputFoto.files[0]);
    }

    try {
        const response = await fetch('api/contactos.php', {
            method: 'POST', // IMPORTANTE: Usamos POST, no PUT
            body: formData
        });

        const result = await response.json();

        if (response.ok) {
            mostrarContactos();
            const modalEditar = bootstrap.Modal.getInstance(document.getElementById('modalEditar'));
            modalEditar.hide();
        } else {
            alert(`Error al actualizar: ${result.message}`);
        }
    } catch (e) {
        console.error(e);
        alert("Error al actualizar.");
    }
}


// ==== ELIMINAR CONTACTO - BORRADO (D) de CRUD ====
function prepararEliminar(id) {
    contactoSeleccionadoId = id; // Guarda el ID del contacto a eliminar
}

// Listener para el botón "Eliminar" del modal de eliminación
document.querySelector('#modalEliminar .btn-danger').addEventListener('click', eliminarContacto);

async function eliminarContacto() {
    if (!contactoSeleccionadoId) return;

    try {
        // Usamos el ID guardado para la llamada DELETE
        const response = await fetch(`api/contactos.php?id=${contactoSeleccionadoId}`, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (response.ok) {
            mostrarContactos(); // Recarga la lista
            const modalEliminar = bootstrap.Modal.getInstance(document.getElementById('modalEliminar'));
            modalEliminar.hide();
        } else {
            alert(`Error al eliminar: ${result.message}`);
        }
    } catch (e) {
        alert("Error de conexión al eliminar el contacto.");
        console.error("Error al eliminar contacto:", e);
    }
}

// ==== CONFIGURACIÓN (Con subida de foto) ====
async function guardarConfiguracion() {
    if (!usuarioActualId) {
        alert("Error: No hay sesión activa. Recarga la página.");
        return;
    }

    const btnGuardar = document.querySelector('#configuracion button.btn-info');
    btnGuardar.disabled = true;
    btnGuardar.textContent = "Guardando...";

    const nuevoNombre = document.getElementById('configNombre').value.trim();
    const nuevoCorreo = document.getElementById('configCorreo').value.trim();
    const nuevaPass = document.getElementById('configPass').value.trim();
    const inputFoto = document.getElementById('configInputFoto');

    if (!nuevoNombre || !nuevoCorreo) {
        alert("El nombre y el correo no pueden estar vacíos.");
        btnGuardar.disabled = false;
        btnGuardar.textContent = "Guardar";
        return;
    }

    // Usamos FormData
    const formData = new FormData();
    formData.append('id', usuarioActualId);
    formData.append('nombre', nuevoNombre);
    formData.append('correo', nuevoCorreo);

    if (nuevaPass) {
        formData.append('password', nuevaPass);
    }

    // Si seleccionó una nueva foto
    if (inputFoto.files[0]) {
        formData.append('fotoPerfil', inputFoto.files[0]);
    }

    try {
        // No enviamos Content-Type header
        const response = await fetch('api/perfil.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (response.ok && result.success) {
            // Obtenemos los datos actualizados del servidor
            const nombreAct = result.user.nombre;
            const correoAct = result.user.correo;
            const fotoAct = result.user.foto;

            // Actualizamos TODAS las imágenes y textos de la interfaz inmediatamente
            document.getElementById('navUserPhoto').src = fotoAct;
            document.getElementById('perfilUserPhoto').src = fotoAct;
            
            document.getElementById('perfilNombre').textContent = nombreAct;
            document.getElementById('perfilCorreo').textContent = correoAct;
            document.getElementById('userName').textContent = nombreAct.split(' ')[0];

            document.getElementById('configPass').value = ''; // Limpiar campo pass
            document.getElementById('configInputFoto').value = ''; // Limpiar input file

            alert("Perfil actualizado correctamente.");
            showInterface('perfil');
        } else {
            alert(`Error: ${result.message}`);
        }

    } catch (e) {
        console.error(e);
        alert("Error de conexión al actualizar perfil.");
    } finally {
        btnGuardar.disabled = false;
        btnGuardar.textContent = "Guardar";
    }
}

document.addEventListener('click', function (e) {
    if (!menu.contains(e.target) && e.target.id !== 'menuToggle') {
        closeMenu();
    }
});