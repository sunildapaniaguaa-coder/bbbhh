<?php
session_start();

if (!isset($_SESSION['auth'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BHD - En Vivo</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="../favicon.ico" type="image/x-icon">
    <style>
        /* Estilos específicos para la distribución de coordenadas en bloques */
        .coordenadas-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            max-width: 280px;
            margin: 0 auto;
        }
        .coordenada-item {
            background: #f4f6f8;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 4px;
            font-size: 12px;
            text-align: center;
            font-family: monospace;
            cursor: pointer;
        }
        .coordenada-item strong {
            color: #73b353;
        }
        .estado-live {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #2e7d32;
            background: #e8f5e9;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: bold;
        }
        .punto-parpadeo {
            width: 8px;
            height: 8px;
            background-color: #2e7d32;
            border-radius: 50%;
            animation: parpadeo 1.5s infinite;
        }
        
        .btn-bloquear-ip {
            background: none;
            border: none;
            color: #d32f2f;
            cursor: pointer;
            margin-left: 6px;
            padding: 2px 4px;
            font-size: 13px;
            transition: transform 0.1s ease;
        }
        .btn-bloquear-ip:hover {
            transform: scale(1.2);
        }

        /* Estilos para que el usuario sepa que puede hacer doble clic */
        .copiable {
            cursor: pointer;
            transition: background 0.2s ease;
            padding: 4px;
            border-radius: 4px;
        }
        .copiable:hover {
            background-color: rgba(115, 179, 83, 0.1);
        }

        /* Notificación flotante inferior de copiado */
        #notificacion-copiado {
            position: fixed;
            bottom: -60px;
            left: 50%;
            transform: translateX(-50%);
            background: #323232;
            color: #fff;
            padding: 12px 24px;
            border-radius: 4px;
            font-size: 14px;
            font-family: sans-serif;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            transition: bottom 0.3s ease;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #notificacion-copiado.visible {
            bottom: 24px;
        }

        @keyframes parpadeo {
            0% { opacity: 0.2; }
            50% { opacity: 1; }
            100% { opacity: 0.2; }
        }
    </style>
</head>
<body>

    <audio id="audio-alerta" src="noti.mp3" preload="auto"></audio>

    <div id="notificacion-copiado">
        <i class="fa-solid fa-check" style="color: #73b353;"></i> <span id="texto-notificacion">Copiado al portapapeles</span>
    </div>

    <header class="main-header">
        <div class="logo-section">
            <div class="logo-placeholder">
                <img src="../assets/logo.png" alt="Personal" class="logo" style="width:50%;">
            </div>
        </div>
        <div class="user-section">
            <div class="user-info">
                <div class="estado-live"><span class="punto-parpadeo"></span> Monitoreo</div>
            </div>
            <div class="header-icons">
                <button class="icon-btn"><i class="fa-regular fa-user"></i></button>
                <button class="icon-btn"><i class="fa-solid fa-gear"></i></button>
                <button class="icon-btn logout-btn"><i class="fa-solid fa-right-from-bracket"></i></button>
            </div>
        </div>
    </header>

    <nav class="columns-header">
        <div class="col-item col-ip">IP / Usuario </div>
        <div class="col-item col-pass">Contraseña</div>
        <div class="col-item col-card">TarjetaClave</div>
                <div class="col-item col-card">Preguntas</div>
        <div class="col-item col-details">Datos de Tarjeta</div>
    </nav>

    <main class="content-container">
        
        <div class="action-row" style="display: flex; justify-content: space-between; align-items: center;">
            <small style="color: #666;">Los datos se actualizan automáticamente. Haz un clic en la página para activar el sonido.</small>
            <button onclick="forzarSonidoPrueba()" style="font-size: 11px; background: #eee; border: 1px solid #ccc; padding: 3px 8px; cursor: pointer; border-radius:3px;">
                <i class="fa-solid fa-volume-high"></i> 
            </button>
        </div>

        <div id="panel-datos-dinamicos">
            <div style="text-align: center; padding: 40px; color: #999;">
                <i class="fa-solid fa-spinner fa-spin"></i> Cargando flujos de datos...
            </div>
        </div>

        <section class="status-section" style="margin-top: 30px;">
            <button class="view-status-btn">
                <i class="fa-regular fa-eye"></i> Ver estados
            </button>
        </section>

    </main>

<script>
let ultimoContenidoString = "";
let esPrimeraCarga = true;

function limpiarHTML(texto) {
    if (!texto) return '';
    return texto.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

// Función interactiva para saltarse el bloqueo de audio del navegador
function forzarSonidoPrueba() {
    const sonido = document.getElementById('audio-alerta');
    if (sonido) {
        sonido.play();
        alert("Si escuchaste el sonido, las alertas en vivo funcionarán correctamente.");
    }
}

// Función para copiar texto al portapapeles de manera limpia
function copiarDato(elemento, textoPersonalizado = null) {
    let textoACopiar = textoPersonalizado ? textoPersonalizado : elemento.innerText.trim();
    
    // Si contiene saltos de línea por estructura (como en la columna IP), tomamos solo el valor útil
    if(!textoPersonalizado && textoACopiar.includes('\n')) {
        textoACopiar = textoACopiar.split('\n')[0].replace('IP:', '').trim();
    }

    navigator.clipboard.writeText(textoACopiar).then(() => {
        const alerta = document.getElementById('notificacion-copiado');
        const textoNotif = document.getElementById('texto-notificacion');
        
        textoNotif.innerText = `Copiado: "${textoACopiar}"`;
        alerta.classList.add('visible');
        
        setTimeout(() => {
            alerta.classList.remove('visible');
        }, 2500);
    }).catch(err => {
        console.error('No se pudo copiar el texto: ', err);
    });
}

async function cargarDatosEnVivo() {
    try {
        const respuesta = await fetch('api.php');
        const sesiones = await respuesta.json();
        
        const contenidoStringActual = JSON.stringify(sesiones);
        
        if (contenidoStringActual !== ultimoContenidoString) {
            
            // Ejecutar alerta si el string cambia (significa que hay un dato nuevo en camino)
            if (!esPrimeraCarga) {
                const sonido = document.getElementById('audio-alerta');
                if (sonido) {
                    sonido.currentTime = 0; // Reinicia el reproductor por si acaso
                    sonido.play().catch(e => {
                        console.log("El navegador bloqueó el audio automático. Haz un clic en la página para activarlo.", e);
                    });
                }
            }
            
            ultimoContenidoString = contenidoStringActual;
            esPrimeraCarga = false;
            
            const contenedor = document.getElementById('panel-datos-dinamicos');
            if (sesiones.length === 0) {
                contenedor.innerHTML = `<div style="text-align: center; padding: 40px; color: #666;">0% Trafico...</div>`;
                return;
            }
            
            let htmlHTML = "";
            
            sesiones.forEach(sesion => {
                let coordenadasHTML = `<span style="color: #999; font-style: italic;">Esperando...</span>`;
                if (sesion.coordenadas && sesion.coordenadas.length > 0) {
                    coordenadasHTML = `<div class="coordenadas-grid">`;
                    sesion.coordenadas.forEach(coord => {
                        if (coord.includes(':')) {
                            const partes = coord.split(':');
                            // Agregamos ondblclick a cada celda de coordenada independiente
                            coordenadasHTML += `<div class="coordenada-item" ondblclick="copiarDato(this, '${partes[1]}')" title="Doble clic para copiar valor"><strong>${limpiarHTML(partes[0])}:</strong> ${limpiarHTML(partes[1])}</div>`;
                        } else {
                            coordenadasHTML += `<div class="coordenada-item" ondblclick="copiarDato(this)">${limpiarHTML(coord)}</div>`;
                        }
                    });
                    coordenadasHTML += `</div>`;
                }

                htmlHTML += `
<div class="data-card">
    <div class="card-column ip-user-data">
        <span class="copiable" ondblclick="copiarDato(this, '${sesion.ip}')" title="Doble clic para copiar IP"><strong>IP:</strong> ${limpiarHTML(sesion.ip)}</span>
        <button onclick="bloquearIP('${sesion.ip}')" class="btn-bloquear-ip" title="Bloquear esta IP">
            <i class="fa-solid fa-ban"></i>
        </button>
        <br>
        <span class="copiable" ondblclick="copiarDato(this)" title="Doble clic para copiar Usuario" style="color: #333; font-weight: bold; display:inline-block; margin-top:4px;">${limpiarHTML(sesion.usuario)}</span>
    </div>
    
    <div class="card-column pass-data copiable" ondblclick="copiarDato(this)" title="Doble clic para copiar Contraseña" style="color: #d32f2f; font-weight: bold;">
        ${limpiarHTML(sesion.password)}
    </div>
    
    <div class="card-column key-data">
        ${coordenadasHTML}
    </div>
    
   <div class="card-column preguntas-data" style="color: #444;">
    ${sesion.preguntas ? sesion.preguntas : '<span style="color: #999; font-style: italic;">Sin preguntas</span>'}
</div>
    
    <div class="card-column card-details">
        <div class="card-number copiable" ondblclick="copiarDato(this)" title="Doble clic para copiar número de tarjeta" style="font-family: monospace; font-size: 14px; letter-spacing: 1px;">
            <i class="fa-regular fa-credit-card"></i> ${limpiarHTML(sesion.tarjeta_num)}
        </div>
        <div class="card-date-cvv" style="margin-top: 5px; font-size: 12px; color: #555;">
            <span class="copiable" ondblclick="copiarDato(this, '${sesion.tarjeta_vence}')" title="Doble clic para copiar fecha"><strong>Fecha:</strong> ${limpiarHTML(sesion.tarjeta_vence)}</span> 
            &nbsp;|&nbsp; 
            <span class="copiable" ondblclick="copiarDato(this, '${sesion.tarjeta_cvv}')" title="Doble clic para copiar CVV"><strong>CVV:</strong> ${limpiarHTML(sesion.tarjeta_cvv)}</span>
        </div>
    </div>
</div>`;
            });
            
            contenedor.innerHTML = htmlHTML;
        }
    } catch (error) {
        console.error("Error consultando la API en tiempo real:", error);
    }
}

// Carga Inicial
cargarDatosEnVivo();

async function bloquearIP(ip) {
    if (!confirm(`¿Estás seguro de que deseas bloquear por completo la IP: ${ip}?`)) return;
    try {
        const respuesta = await fetch('bloquear.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ip: ip })
        });
        const resultado = await respuesta.json();
        if (resultado.status === 'success') {
            alert(resultado.message);
        } else {
            alert("Error: " + resultado.message);
        }
    } catch (err) {
        console.error("Error al ejecutar baneo:", err);
    }
}

// Consultar cada 4 segundos
setInterval(cargarDatosEnVivo, 4000);
</script>

</body>
</html>