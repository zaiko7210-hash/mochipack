// Carrito de compras mejorado
let carrito = [];

// Cargar carrito del localStorage al iniciar
document.addEventListener('DOMContentLoaded', function() {
    cargarCarritoDesdeStorage();
    actualizarCarrito();

    // Cerrar el modal al hacer clic fuera de él
    const modal = document.getElementById('modalCarrito');
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            alternarCarrito();
        }
    });
});

// Guardar carrito en localStorage
function guardarCarritoEnStorage() {
    localStorage.setItem('carrito_mochipack', JSON.stringify(carrito));
}

// Cargar carrito desde localStorage
function cargarCarritoDesdeStorage() {
    const carritoGuardado = localStorage.getItem('carrito_mochipack');
    if (carritoGuardado) {
        carrito = JSON.parse(carritoGuardado);
    }
}

// Agregar producto al carrito
function agregarAlCarrito(idProducto) {
    const producto = productos.find(p => p.id == idProducto);

    if (!producto) {
        alert('Producto no encontrado');
        return;
    }

    // Verificar si el producto ya está en el carrito
    const itemExistente = carrito.find(item => item.id == idProducto);

    if (itemExistente) {
        // Verificar stock disponible
        if (itemExistente.cantidad >= producto.stock) {
            alert('No hay más stock disponible de este producto');
            return;
        }
        itemExistente.cantidad++;
    } else {
        // Agregar nuevo producto al carrito con cantidad 1
        carrito.push({
            id: producto.id,
            nombre: producto.nombre,
            precio: parseFloat(producto.precio),
            icono: producto.icono,
            stock: parseInt(producto.stock),
            cantidad: 1
        });
    }

    guardarCarritoEnStorage();
    actualizarCarrito();
    mostrarNotificacion();
}

// Aumentar cantidad de un producto
function aumentarCantidad(idProducto) {
    const item = carrito.find(item => item.id == idProducto);

    if (item) {
        if (item.cantidad >= item.stock) {
            alert('No hay más stock disponible');
            return;
        }
        item.cantidad++;
        guardarCarritoEnStorage();
        actualizarCarrito();
    }
}

// Disminuir cantidad de un producto
function disminuirCantidad(idProducto) {
    const item = carrito.find(item => item.id == idProducto);

    if (item) {
        if (item.cantidad > 1) {
            item.cantidad--;
            guardarCarritoEnStorage();
            actualizarCarrito();
        } else {
            // Si la cantidad es 1, eliminar el producto
            eliminarDelCarrito(idProducto);
        }
    }
}

// Eliminar producto del carrito
function eliminarDelCarrito(idProducto) {
    carrito = carrito.filter(item => item.id != idProducto);
    guardarCarritoEnStorage();
    actualizarCarrito();
}

// Actualizar vista del carrito
function actualizarCarrito() {
    const contadorCarrito = document.getElementById('contadorCarrito');
    const itemsCarrito = document.getElementById('itemsCarrito');
    const totalCarrito = document.getElementById('totalCarrito');

    // Calcular cantidad total de items (suma de todas las cantidades)
    const cantidadTotal = carrito.reduce((total, item) => total + item.cantidad, 0);
    contadorCarrito.textContent = cantidadTotal;

    // Si el carrito está vacío
    if (carrito.length === 0) {
        itemsCarrito.innerHTML = `
            <div class="carrito-vacio" style="text-align: center; padding: 40px 20px; color: #999;">
                <div style="font-size: 60px; margin-bottom: 15px;">🛒</div>
                <p style="font-size: 18px; margin-bottom: 5px;">Tu carrito está vacío</p>
                <p style="font-size: 14px; color: #666;">¡Agrega productos para comenzar!</p>
            </div>
        `;
        totalCarrito.textContent = '0.00';
        return;
    }

    // Mostrar items del carrito con controles de cantidad
    itemsCarrito.innerHTML = carrito.map(item => {
        const subtotal = item.precio * item.cantidad;

        // Determinar cómo mostrar el icono
        let iconoHTML;
        if (item.icono && (item.icono.startsWith('http') || item.icono.startsWith('uploads/'))) {
            iconoHTML = `<img src="${item.icono}" alt="${item.nombre}" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">`;
        } else if (item.icono) {
            iconoHTML = `<span style="font-size: 30px;">${item.icono}</span>`;
        } else {
            iconoHTML = `<span style="font-size: 30px;">📦</span>`;
        }

        return `
            <div class="item-carrito-mejorado">
                <div class="info-item-completa">
                    <div class="icono-item-carrito">
                        ${iconoHTML}
                    </div>
                    <div class="detalles-item-carrito">
                        <div class="nombre-item-carrito">${item.nombre}</div>
                        <div class="precio-item-carrito">Q${item.precio.toFixed(2)}</div>
                        <div class="stock-disponible-carrito">Stock: ${item.stock}</div>
                    </div>
                </div>
                <div class="controles-cantidad-carrito">
                    <button class="boton-cantidad-carrito" onclick="disminuirCantidad(${item.id})" title="${item.cantidad === 1 ? 'Eliminar' : 'Disminuir'}">
                        ${item.cantidad === 1 ? '🗑️' : '−'}
                    </button>
                    <span class="numero-cantidad-carrito">${item.cantidad}</span>
                    <button class="boton-cantidad-carrito" onclick="aumentarCantidad(${item.id})" title="Aumentar">+</button>
                </div>
                <div class="subtotal-item-carrito">
                    <div class="label-subtotal-carrito">Subtotal:</div>
                    <div class="valor-subtotal-carrito">Q${subtotal.toFixed(2)}</div>
                </div>
                <button class="boton-eliminar-item" onclick="eliminarDelCarrito(${item.id})" title="Eliminar">×</button>
            </div>
        `;
    }).join('');

    // Calcular y mostrar total con IVA
    const total = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);
    const subtotal = total / 1.12;
    const iva = total - subtotal;

    totalCarrito.textContent = total.toFixed(2);

    // Actualizar el texto del total para incluir desglose
    const totalElement = document.querySelector('.total-carrito h2');
    if (totalElement && carrito.length > 0) {
        totalElement.innerHTML = `
            <div style="width: 100%; text-align: left; font-size: 14px; color: #666; font-weight: normal; margin-bottom: 10px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                    <span>Subtotal (sin IVA):</span>
                    <span style="font-weight: 600;">Q${subtotal.toFixed(2)}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 10px; border-bottom: 2px solid #ddd;">
                    <span>IVA (12%):</span>
                    <span style="font-weight: 600;">Q${iva.toFixed(2)}</span>
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 20px; color: #004aad;">
                <span>Total:</span>
                <span>Q${total.toFixed(2)}</span>
            </div>
        `;
    }
}

// Alternar visibilidad del carrito
function alternarCarrito() {
    const modal = document.getElementById('modalCarrito');
    modal.classList.toggle('activo');
}

// Mostrar notificación
function mostrarNotificacion() {
    const notificacion = document.getElementById('notificacion');
    notificacion.classList.add('mostrar');

    setTimeout(() => {
        notificacion.classList.remove('mostrar');
    }, 2000);
}

// Finalizar compra
function finalizarCompra() {
    if (carrito.length === 0) {
        alert('Tu carrito está vacío');
        return;
    }

    const total = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);

    // Guardar carrito en la sesión mediante fetch
    fetch('guardar_carrito_temporal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                carrito: carrito,
                total: total
            })
        })
        .then(respuesta => respuesta.json())
        .then(datos => {
            if (datos.exito) {
                // Limpiar carrito del localStorage
                localStorage.removeItem('carrito_mochipack');
                // Redirigir al checkout
                window.location.href = 'checkout.php';
            } else {
                alert('Error al procesar. Intenta nuevamente.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar. Intenta nuevamente.');
        });
}

// Inicializar el carrito al cargar
actualizarCarrito();