function verDetallesOrden(idOrden) {
    fetch(`obtener_detalles_orden.php?id_orden=${idOrden}`)
        .then(respuesta => respuesta.json())
        .then(datos => {
            if (datos.exito) {
                mostrarDetallesOrden(datos.orden, datos.items);
            } else {
                alert('Error al cargar los detalles de la orden');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los detalles');
        });
}

function mostrarDetallesOrden(orden, items) {
    const htmlDetalles = `
        <div class="detalle-orden">
            <h3>Orden #${orden.id_orden}</h3>
            <p class="fecha-detalle-orden">Fecha: ${new Date(orden.fecha_creacion).toLocaleString('es')}</p>
            <p class="estado-detalle-orden">Estado: <span class="estado-${orden.estado}">${orden.estado}</span></p>
            
            <h4>Productos:</h4>
            <div class="lista-items-orden">
                ${items.map(item => `
                    <div class="item-detalle-orden">
                        <span>${item.nombre_producto}</span>
                        <span>$${parseFloat(item.precio).toFixed(2)}</span>
                    </div>
                `).join('')}
            </div>
            
            <div class="total-detalle-orden">
                <strong>Total: $${parseFloat(orden.total).toFixed(2)}</strong>
            </div>
        </div>
    `;
    
    document.getElementById('detallesOrden').innerHTML = htmlDetalles;
    document.getElementById('modalOrden').classList.add('active');
}

function cerrarModalOrden() {
    document.getElementById('modalOrden').classList.remove('active');
}